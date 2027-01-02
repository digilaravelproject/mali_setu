<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\WebinarRegistrationMail;
use App\Models\Webinar;
use App\Models\WebinarComment;
use App\Models\WebinarRegistration;
use App\Models\Transaction;
use App\Services\AgoraTokenService;
use App\Services\CCAvenue;
use App\Services\CCAvenuePaymentService;
use App\Services\DailyMeetingService;
use App\Services\WebinarParticipants;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class WebinarController extends Controller
{
    public function index(Request $request)
    {
        $query = Webinar::query()->where('status', 'published')->withCount('registrations');
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('speaker_name', 'like', "%{$search}%")
                ->orWhere('host_name', 'like', "%{$search}%"));
        }
        $query->inTimeWindow($request->string('status')->toString());

        $webinars = $query->orderBy('starts_at', $request->status === 'upcoming' ? 'asc' : 'desc')->paginate($request->integer('per_page', 12));
        $this->applyEffectiveRegistrationRequirement($webinars->getCollection(), $request);
        $webinars->getCollection()->loadMissing('creator:id,name');
        $webinars->through(fn (Webinar $webinar) => $webinar->apiData());

        return response()->json(['success' => true, 'data' => $webinars]);
    }

    public function upcoming(Request $request)
    {
        $webinars = Webinar::where('status', 'published')->where('starts_at', '>', now())
            ->withCount('registrations')->orderBy('starts_at')->get();
        $this->applyEffectiveRegistrationRequirement($webinars, $request);
        $webinars = $webinars->loadMissing('creator:id,name')->map->apiData();

        return response()->json(['success' => true, 'data' => $webinars]);
    }

    public function show(Request $request, Webinar $webinar)
    {
        abort_unless($webinar->status === 'published', 404);
        $webinar->loadCount('registrations');
        $user = $this->authenticatedUser($request);
        $webinar->is_registered = $user
            ? $webinar->registrations()->where('user_id', $user->id)->exists() : false;
        $webinar->require_registration = ($webinar->require_registration || $webinar->is_paid)
            && ! $webinar->is_registered
            && $webinar->ends_at->isFuture();

        return response()->json(['success' => true, 'data' => $webinar->apiData()]);
    }

    public function participants(Request $request, Webinar $webinar, WebinarParticipants $participants)
    {
        abort_unless($webinar->status === 'published', 404);
        $user = $request->user();
        if (! $user->hasAdminPermission('webinars.list') && ! $user->hasAdminPermission('webinars.edit')) {
            abort_unless($webinar->userCanAccess($user), 403);
            if ($webinar->require_registration || $webinar->is_paid) {
                abort_unless($webinar->registrations()->where('user_id', $user->id)->exists(), 403, 'Registration required.');
            }
        }

        $data = $participants->roster($webinar);

        return response()->json(['success' => true, 'total' => 1 + $data['members_count'], 'data' => $data])
            ->header('Cache-Control', 'private, no-store');
    }

    public function register(Request $request, Webinar $webinar)
    {
        abort_unless($webinar->status === 'published' && $webinar->starts_at->isFuture(), 422, 'This webinar is not open for registration.');
        abort_unless($webinar->userCanAccess($request->user()), 403, 'You do not have access to this webinar.');
        abort_if($webinar->is_paid, 402, 'Payment is required. Create a webinar payment order first.');
        $registration = WebinarRegistration::firstOrCreate(['webinar_id' => $webinar->id, 'user_id' => $request->user()->id]);
        try {
            Mail::to($request->user()->email)->send(new WebinarRegistrationMail($webinar));
        } catch (\Throwable $e) {
            Log::warning('Webinar registration email failed', ['registration_id' => $registration->id, 'error' => $e->getMessage()]);
        }

        return response()->json(['success' => true, 'message' => 'Webinar registration successful. Details were emailed to you.', 'data' => ['registration' => $registration, 'webinar' => $webinar->apiData()]], 201);
    }

    public function createPaymentOrder(Request $request, Webinar $webinar, CCAvenue $ccavenue, CCAvenuePaymentService $payments)
    {
        abort_unless($webinar->status === 'published' && $webinar->starts_at->isFuture(), 422, 'This webinar is not open for registration.');
        abort_unless($webinar->userCanAccess($request->user()), 403, 'You do not have access to this webinar.');
        abort_unless($webinar->is_paid && (float) $webinar->price > 0, 422, 'This webinar does not require payment.');

        $existingRegistration = $webinar->registrations()->where('user_id', $request->user()->id)->first();
        if ($existingRegistration) {
            return response()->json(['success' => true, 'message' => 'You are already registered for this webinar.', 'data' => ['registration' => $existingRegistration, 'webinar' => $webinar->apiData()]]);
        }

        $orderId = 'WEB-'.$webinar->id.'-'.time().'-'.mt_rand(1000, 9999);
        $transaction = Transaction::create([
            'user_id' => $request->user()->id,
            'amount' => $webinar->price,
            'currency' => 'INR',
            'purpose' => 'webinar_registration',
            'razorpay_order_id' => $orderId,
            'status' => 'pending',
            'metadata' => ['webinar_id' => $webinar->id],
        ]);
        $payments->createPendingPayment($transaction);

        $params = [
            'order_id' => $orderId,
            'amount' => number_format((float) $webinar->price, 2, '.', ''),
            'currency' => 'INR',
            'redirect_url' => route('ccavenue.callback'),
            'cancel_url' => route('ccavenue.callback'),
            'language' => 'EN',
            'billing_name' => $request->user()->name ?? '',
            'billing_email' => $request->user()->email ?? '',
            'billing_tel' => $request->user()->phone ?? '',
        ];

        return response()->json([
            'success' => true,
            'message' => 'Webinar payment order created successfully.',
            'data' => [
                'payment_way' => 'ccavenue',
                'payment_url' => $ccavenue->getPaymentUrl(),
                'encRequest' => $ccavenue->encrypt($params),
                'access_code' => $ccavenue->getAccessCode(),
                'order_id' => $orderId,
                'amount' => (float) $webinar->price,
                'currency' => 'INR',
                'transaction_id' => $transaction->id,
                'webinar_id' => $webinar->id,
            ],
        ], 201);
    }

    public function paymentStatus(Request $request, Webinar $webinar)
    {
        $transaction = Transaction::where('user_id', $request->user()->id)
            ->where('purpose', 'webinar_registration')
            ->where('metadata->webinar_id', $webinar->id)
            ->latest()
            ->first();
        $registration = $webinar->registrations()->where('user_id', $request->user()->id)->first();

        return response()->json([
            'success' => true,
            'data' => [
                'is_registered' => (bool) $registration,
                'payment_status' => $transaction?->status ?? ($webinar->is_paid ? 'not_started' : 'not_required'),
                'transaction' => $transaction,
                'registration' => $registration,
            ],
        ]);
    }

    public function comments(Request $request, Webinar $webinar)
    {
        abort_unless($webinar->allow_qa, 403, 'Q&A is disabled for this webinar.');

        // Optional long polling keeps the existing JSON/paginator response
        // intact. After the first page load, clients pass the newest comment ID
        // and immediately repeat this request whenever it completes.
        $afterId = max(0, $request->integer('after_id', $request->integer('after')));
        $waitSeconds = $afterId > 0
            ? min(25, max(0, $request->integer('wait_seconds', 25)))
            : 0;
        $deadline = microtime(true) + $waitSeconds;

        while ($waitSeconds > 0
            && ! $webinar->comments()->where('id', '>', $afterId)->exists()
            && microtime(true) < $deadline) {
            usleep(250000);
        }

        $comments = $webinar->comments()->with('user:id,name,photo')->latest()->paginate(20);

        return response()->json(['success' => true, 'data' => $comments]);
    }

    public function storeComment(Request $request, Webinar $webinar)
    {
        abort_unless($webinar->allow_qa, 403, 'Q&A is disabled for this webinar.');
        $data = $request->validate(['comment' => 'required|string|max:1000']);
        $comment = WebinarComment::create($data + ['webinar_id' => $webinar->id, 'user_id' => $request->user()->id]);

        return response()->json(['success' => true, 'message' => 'Comment posted.', 'data' => $comment->load('user:id,name,photo')], 201);
    }

    public function myRegistrations(Request $request)
    {
        $items = WebinarRegistration::where('user_id', $request->user()->id)
            ->with(['webinar' => fn ($q) => $q->with('creator:id,name')->withCount('registrations')])->latest()->paginate(12);
        $items->through(fn ($item) => $item->attributesToArray() + ['webinar' => $item->webinar?->apiData()]);

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function joinToken(Request $request, Webinar $webinar, AgoraTokenService $agora, DailyMeetingService $daily)
    {
        abort_unless($webinar->userCanAccess($request->user()), 403, 'You do not have access to this webinar.');
        abort_unless((! $webinar->require_registration && ! $webinar->is_paid) || $webinar->registrations()->where('user_id', $request->user()->id)->exists(), 403, 'Registration is required.');
        abort_unless($webinar->attendeeCanJoin(), 403, 'Attendees can join when the webinar starts.');

        $credentials = $webinar->usesDaily()
            ? $daily->credentials($webinar, $request->user(), false)
            : $agora->credentials($webinar, $request->user(), false);

        return response()->json(['success' => true, 'data' => $webinar->presentation() + $credentials]);
    }

    private function applyEffectiveRegistrationRequirement($webinars, Request $request): void
    {
        $userId = $this->authenticatedUser($request)?->id;
        $registeredWebinarIds = $userId
            ? WebinarRegistration::where('user_id', $userId)
                ->whereIn('webinar_id', $webinars->pluck('id'))
                ->pluck('webinar_id')
                ->all()
            : [];

        foreach ($webinars as $webinar) {
            $isRegistered = in_array($webinar->id, $registeredWebinarIds, true);
            $webinar->setAttribute('is_registered', $isRegistered);
            $webinar->setAttribute(
                'require_registration',
                ($webinar->require_registration || $webinar->is_paid) && ! $isRegistered && $webinar->ends_at->isFuture()
            );
        }
    }

    private function authenticatedUser(Request $request)
    {
        return $request->user('sanctum') ?? $request->user();
    }
}
