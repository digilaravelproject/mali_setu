<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Webinar;
use App\Models\BusinessPlan;
use App\Models\MatrimonyPlan;
use App\Services\AgoraTokenService;
use App\Services\WebinarParticipants;
use App\Services\DailyMeetingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Models\WebinarComment;

class WebinarManagementController extends Controller
{
    public function index(Request $request)
    {
        $query = Webinar::withCount('registrations');
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('speaker_name', 'like', "%{$search}%")
                ->orWhere('host_name', 'like', "%{$search}%"));
        }
        $query->inTimeWindow($request->string('tab')->toString());

        $webinars = $query->latest('starts_at')->paginate(15)->withQueryString();
        $this->addJoinedCounts($webinars->getCollection());
        $counts = [
            'all' => Webinar::count(),
            'upcoming' => Webinar::inTimeWindow('upcoming')->count(),
            'live' => Webinar::inTimeWindow('live')->count(),
            'completed' => Webinar::inTimeWindow('completed')->count(),
        ];
        return view('admin.webinars.index', compact('webinars', 'counts'));
    }

    public function attendance(Request $request, Webinar $webinar, WebinarParticipants $participants)
    {
        abort_unless($webinar->adminCanGoLive(), 403);
        $data = $request->validate([
            'joined' => 'required|integer|min:0|max:100000',
            'member_ids' => 'sometimes|array|max:100000',
            'member_ids.*' => 'integer|min:1',
            'leaving' => 'sometimes|boolean',
        ]);
        if (isset($data['member_ids'])) {
            $participants->record($webinar, $request->user()->id, $data['member_ids'], $request->boolean('leaving'));
        }
        // A dropped host connection must not leave a permanent live count.
        Cache::put("webinar:{$webinar->id}:joined", (int) $data['joined'], 45);

        return response()->noContent();
    }

    public function counts(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:15',
            'ids.*' => 'integer|min:1|distinct',
        ]);
        $webinars = Webinar::whereKey($data['ids'])->select('id', 'status', 'starts_at', 'duration_minutes')
            ->withCount('registrations')->get();
        $this->addJoinedCounts($webinars);

        return response()->json(['data' => $webinars->map->only(['id', 'registrations_count', 'joined_count'])])
            ->header('Cache-Control', 'private, no-store');
    }

    private function addJoinedCounts($webinars): void
    {
        $keys = $webinars->map(fn ($w) => "webinar:{$w->id}:joined")->all();
        $counts = $keys ? Cache::many($keys) : [];
        foreach ($webinars as $webinar) {
            $webinar->joined_count = $webinar->attendeeCanJoin()
                ? (int) ($counts["webinar:{$webinar->id}:joined"] ?? 0) : 0;
        }
    }

    public function create()
    {
        return view('admin.webinars.form', [
            'webinar' => new Webinar,
            'businessPlans' => BusinessPlan::where('active', true)->get(),
            'matrimonyPlans' => MatrimonyPlan::where('active', true)->get(),
            'providerStatuses' => $this->providerStatuses(),
        ]);
    }

    public function edit(Webinar $webinar)
    {
        return view('admin.webinars.form', [
            'webinar' => $webinar,
            'businessPlans' => BusinessPlan::where('active', true)->get(),
            'matrimonyPlans' => MatrimonyPlan::where('active', true)->get(),
            'providerStatuses' => $this->providerStatuses(),
        ]);
    }

    public function registrations(Webinar $webinar)
    {
        $registrations = $webinar->registrations()
            ->with('user')
            ->latest()
            ->paginate(25);

        return view('admin.webinars.registrations', compact('webinar', 'registrations'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['category'] = $data['categories'][0];
        $data['require_registration'] = $request->boolean('require_registration');
        $data['allow_qa'] = $request->boolean('allow_qa');
        $data['allow_recording'] = $request->boolean('allow_recording');
        $data['is_paid'] = $request->boolean('is_paid');
        $data['price'] = $data['is_paid'] ? $data['price'] : null;
        if ($data['is_paid']) $data['require_registration'] = true;
        $data['plan_ids'] = $data['access_type'] === 'specific_plans' ? ($data['plan_ids'] ?? []) : null;
        if ($request->hasFile('banner')) $data['banner_path'] = $request->file('banner')->store('webinars', 'public');
        $data['created_by'] = $request->user()->id;
        $data['agora_channel'] = 'webinar_'.Str::uuid();
        $webinar = Webinar::create($data + ['agora_link' => 'pending']);
        $webinar->update(['agora_link' => route('webinars.join', $webinar)]);
        return redirect()->route('admin.webinars.index')->with('success', 'Webinar created with '.str($webinar->meeting_provider)->headline().' and its secure join link.');
    }

    public function update(Request $request, Webinar $webinar)
    {
        $data = $this->validated($request);
        $data['category'] = $data['categories'][0];
        $data['require_registration'] = $request->boolean('require_registration');
        $data['allow_qa'] = $request->boolean('allow_qa');
        $data['allow_recording'] = $request->boolean('allow_recording');
        $data['is_paid'] = $request->boolean('is_paid');
        $data['price'] = $data['is_paid'] ? $data['price'] : null;
        if ($data['is_paid']) $data['require_registration'] = true;
        $data['plan_ids'] = $data['access_type'] === 'specific_plans' ? ($data['plan_ids'] ?? []) : null;
        if ($request->hasFile('banner')) {
            if ($webinar->banner_path) Storage::disk('public')->delete($webinar->banner_path);
            $data['banner_path'] = $request->file('banner')->store('webinars', 'public');
        }
        $webinar->update($data);
        return redirect()->route('admin.webinars.index')->with('success', 'Webinar updated.');
    }

    public function destroy(Webinar $webinar)
    {
        if ($webinar->banner_path) Storage::disk('public')->delete($webinar->banner_path);
        if ($webinar->recording_path) Storage::disk('public')->delete($webinar->recording_path);
        $webinar->delete();
        return back()->with('success', 'Webinar deleted.');
    }

    public function goLive(Webinar $webinar)
    {
        abort_unless($webinar->adminCanGoLive(), 403, 'You can go live from 10 minutes before the webinar until it ends.');

        return view('webinars.join', [
            'webinar' => $webinar,
            'isHost' => true,
            'tokenUrl' => route('admin.webinars.token', $webinar),
            'commentsUrl' => route('admin.webinars.comments', $webinar),
            'controlsUrl' => null,
            'moderationUrl' => route('admin.webinars.participant-control', $webinar),
            'participantUrl' => route('admin.webinars.participant', [$webinar, '__USER__']),
            'recordingUploadUrl' => route('admin.webinars.recording.upload', $webinar),
        ]);
    }

    public function uploadRecordingChunk(Request $request, Webinar $webinar)
    {
        abort_unless($webinar->allow_recording, 403, 'Recording is disabled for this webinar.');

        $data = $request->validate([
            'recording_id' => ['required', 'uuid'],
            'chunk_index' => ['required', 'integer', 'min:0'],
            'is_final' => ['required', 'boolean'],
            'chunk' => ['required', 'file', 'max:51200'],
        ]);

        $disk = Storage::disk('public');
        $temporaryPath = "webinars/recordings/.chunks/{$webinar->id}-{$data['recording_id']}.webm";
        if ((int) $data['chunk_index'] === 0) {
            $disk->delete($temporaryPath);
        }

        $absolutePath = $disk->path($temporaryPath);
        if (! is_dir(dirname($absolutePath))) {
            mkdir(dirname($absolutePath), 0775, true);
        }
        file_put_contents($absolutePath, file_get_contents($request->file('chunk')->getRealPath()), FILE_APPEND | LOCK_EX);

        if (! $request->boolean('is_final')) {
            return response()->json(['success' => true, 'chunk_index' => (int) $data['chunk_index']]);
        }

        $recordingPath = 'webinars/recordings/webinar-'.$webinar->id.'-'.now()->format('Ymd-His').'.webm';
        if ($webinar->recording_path) {
            $disk->delete($webinar->recording_path);
        }
        $disk->move($temporaryPath, $recordingPath);
        $webinar->update(['recording_path' => $recordingPath, 'recorded_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Webinar recording saved successfully.',
            'recording_url' => $webinar->fresh()->recording_url,
        ]);
    }

    public function recording(Webinar $webinar)
    {
        abort_unless($webinar->recording_path && Storage::disk('public')->exists($webinar->recording_path), 404);

        return view('admin.webinars.recording', compact('webinar'));
    }

    public function token(Request $request, Webinar $webinar, AgoraTokenService $agora, DailyMeetingService $daily)
    {
        abort_unless($webinar->adminCanGoLive(), 403, 'You can go live from 10 minutes before the webinar until it ends.');

        return response()->json($webinar->usesDaily()
            ? $daily->credentials($webinar, $request->user(), true)
            : $agora->credentials($webinar, $request->user(), true));
    }

    public function comments(Request $request, Webinar $webinar)
    {
        abort_unless($webinar->adminCanGoLive(), 403);
        abort_unless($webinar->allow_qa, 403, 'Chat is disabled for this webinar.');

        if ($request->isMethod('post')) {
            $data = $request->validate(['comment' => 'required|string|max:1000']);
            WebinarComment::create($data + ['webinar_id' => $webinar->id, 'user_id' => $request->user()->id]);
        }

        $comments = $webinar->comments()->with('user:id,name')->where('id', '>', $request->integer('after'))
            ->oldest('id')->limit(100)->get()->map(fn ($comment) => [
                'id' => $comment->id,
                'name' => $comment->user?->name ?? 'Member',
                'message' => $comment->comment,
                'time' => $comment->created_at->format('h:i A'),
                'mine' => $comment->user_id === $request->user()->id,
            ]);

        return response()->json($comments);
    }

    public function controlParticipant(Request $request, Webinar $webinar)
    {
        abort_unless($webinar->adminCanGoLive(), 403);
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'action' => 'required|in:mute_audio,disable_video,ask_unmute,ask_video,remove',
        ]);
        $command = ['id' => (string) Str::uuid(), 'action' => $data['action']];
        Cache::put("webinar:{$webinar->id}:user:{$data['user_id']}:control", $command, now()->addMinutes(10));

        return response()->json(['success' => true, 'command' => $command]);
    }

    public function participant(Webinar $webinar, User $user)
    {
        abort_unless($webinar->adminCanGoLive(), 403);

        return response()->json(['id' => $user->id, 'name' => $user->name]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'categories' => 'required|array|min:1',
            'categories.*' => 'distinct|in:business,matrimony,other',
            'description' => 'required|string|max:5000',
            'banner' => 'nullable|image|max:5120', 'speaker_name' => 'nullable|string|max:255',
            'agenda' => 'nullable|string|max:5000',
            'host_name' => 'nullable|string|max:255',
            'host_details' => 'nullable|string|max:5000',
            'webinar_date' => 'required|date_format:Y-m-d',
            'webinar_time' => 'required|date_format:H:i',
            'duration_minutes' => 'required|integer|min:15|max:480',
            'meeting_provider' => 'required|in:agora,daily',
            'audience' => 'required|in:all,subscribers',
            'require_registration' => 'sometimes|boolean',
            'allow_qa' => 'sometimes|boolean',
            'allow_recording' => 'sometimes|boolean',
            'access_type' => 'required|in:free,specific_plans',
            'is_paid' => 'sometimes|boolean',
            'price' => 'nullable|required_if:is_paid,1|numeric|min:1|max:99999999.99',
            'plan_ids' => 'nullable|required_if:access_type,specific_plans|array|min:1',
            'plan_ids.*' => 'string|max:50',
            'status' => 'required|in:scheduled,published,cancelled,draft',
        ]);

        if (! ($this->providerStatuses()[$data['meeting_provider']] ?? false)) {
            throw ValidationException::withMessages([
                'meeting_provider' => str($data['meeting_provider'])->headline().' is not working because its server credentials are missing.',
            ]);
        }

        $data['starts_at'] = Carbon::createFromFormat('!Y-m-d H:i', $data['webinar_date'].' '.$data['webinar_time'], config('app.webinar_timezone'))
            ->setTimezone(config('app.timezone'));
        unset($data['webinar_date'], $data['webinar_time']);
        $data['scheduled_for_later'] = $data['status'] === 'scheduled';
        if ($data['scheduled_for_later']) {
            if (! $data['starts_at']->isFuture()) {
                throw ValidationException::withMessages(['webinar_date' => 'Choose a future date and time to schedule this webinar.']);
            }
            $data['status'] = 'published';
        }

        return $data;
    }

    private function providerStatuses(): array
    {
        return [
            'agora' => filled(config('services.agora.app_id')) && filled(config('services.agora.app_certificate')),
            'daily' => filled(config('services.daily.api_key')),
        ];
    }
}
