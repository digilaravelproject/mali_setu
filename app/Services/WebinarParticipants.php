<?php

namespace App\Services;

use App\Models\User;
use App\Models\Webinar;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class WebinarParticipants
{
    public function record(Webinar $webinar, int $hostId, array $memberIds, bool $leaving): void
    {
        $key = "webinar:{$webinar->id}:roster";
        if ($leaving) {
            Cache::forget($key);
            return;
        }

        $ids = User::whereIntegerInRaw('id', $memberIds)->where('id', '!=', $hostId)->pluck('id');
        $now = now();
        $rows = $ids->push($hostId)->map(fn ($id) => [
            'webinar_id' => $webinar->id, 'user_id' => $id, 'is_host' => (int) $id === $hostId,
            'first_seen_at' => $now, 'last_seen_at' => $now,
        ]);

        foreach ($rows->chunk(500) as $chunk) {
            DB::table('webinar_attendees')->upsert($chunk->all(), ['webinar_id', 'user_id'], ['last_seen_at', 'is_host']);
        }
        Cache::put($key, $ids->all(), 45);
    }

    public function roster(Webinar $webinar): array
    {
        $seen = DB::table('webinar_attendees')->where('webinar_id', $webinar->id)
            ->orderByDesc('last_seen_at')->get()->keyBy('user_id');
        $registered = $webinar->registrations()->pluck('created_at', 'user_id');
        $hostId = $seen->firstWhere('is_host', true)?->user_id ?? $webinar->created_by;
        $current = $webinar->adminCanGoLive() ? Cache::get("webinar:{$webinar->id}:roster") : null;
        $live = array_flip($current ?? []);
        $ids = $registered->keys()->merge($seen->keys())->push($hostId)->filter()->unique();
        $users = User::whereIntegerInRaw('id', $ids->all())->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'photo'])->keyBy('id');
        $host = $users->pull($hostId);
        $details = $webinar->presentation();
        $photo = fn ($user) => $user?->photo ? asset('storage/'.$user->photo) : null;
        $members = $users->map(function ($user) use ($registered, $seen, $live, $photo) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'photo' => $photo($user),
                'role' => 'participant',
                'is_registered' => $registered->has($user->id),
                'registered_at' => $registered->get($user->id),
                'first_seen_at' => $seen->get($user->id)?->first_seen_at,
                'is_live' => isset($live[$user->id]),
            ];
        })->values();

        return [
            'webinar_id' => $webinar->id,
            'title' => $webinar->title,
            'host' => [
                'id' => $hostId, 'role' => 'host',
                'name' => $webinar->host_name ?: $host?->name ?: $details['host_name'],
                'details' => $details['host_details'],
                'photo' => $photo($host),
                'is_live' => isset($live[$hostId]),
            ],
            'speaker_name' => $details['speaker_name'],
            'agenda' => $details['agenda'],
            'registrations_count' => $registered->count(),
            'live_roster_available' => $current !== null,
            'joined_count' => $members->where('is_live', true)->count(),
            'members_count' => $members->count(),
            'members' => $members,
        ];
    }
}
