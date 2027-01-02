<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Webinar extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by', 'title', 'category', 'categories', 'description', 'banner_path', 'speaker_name', 'agenda', 'host_name', 'host_details', 'scheduled_for_later',
        'starts_at', 'duration_minutes', 'meeting_provider', 'agora_channel', 'agora_link',
        'daily_room_name', 'daily_room_url', 'audience',
        'require_registration', 'allow_qa', 'allow_recording', 'recording_path', 'recorded_at',
        'access_type', 'is_paid', 'price', 'plan_ids', 'status',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'scheduled_for_later' => 'boolean',
        'require_registration' => 'boolean',
        'allow_qa' => 'boolean',
        'allow_recording' => 'boolean',
        'recorded_at' => 'datetime',
        'is_paid' => 'boolean',
        'price' => 'decimal:2',
        'plan_ids' => 'array',
        'categories' => 'array',
    ];
    protected $appends = ['banner_url', 'ends_at', 'webinar_status'];

    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function registrations() { return $this->hasMany(WebinarRegistration::class); }
    public function registeredUsers() { return $this->belongsToMany(User::class, 'webinar_registrations')->withTimestamps(); }
    public function comments() { return $this->hasMany(WebinarComment::class); }

    /** Resolve display values without overwriting the original admin fields. */
    public function presentation(): array
    {
        $host = $this->host_name ?: ($this->created_by ? $this->creator?->name : null);
        $host = $host ?: $this->speaker_name ?: 'Mali Setu';

        return [
            'host_name' => $host,
            'host_details' => $this->host_details ?? '',
            'speaker_name' => $this->speaker_name ?: $host,
            'agenda' => $this->agenda ?: $this->description ?: '',
            'presentation_defaults' => array_keys(array_filter([
                'host_name' => blank($this->host_name),
                'host_details' => blank($this->host_details),
                'speaker_name' => blank($this->speaker_name),
                'agenda' => blank($this->agenda),
            ])),
        ];
    }

    public function apiData(): array
    {
        return $this->presentation() + $this->withoutRelations()->toArray();
    }

    public function getBannerUrlAttribute(): ?string
    {
        return $this->banner_path ? Storage::disk('public')->url($this->banner_path) : null;
    }

    public function getRecordingUrlAttribute(): ?string
    {
        return $this->recording_path ? Storage::disk('public')->url($this->recording_path) : null;
    }

    public function getEndsAtAttribute()
    {
        return $this->starts_at?->copy()->addMinutes($this->duration_minutes);
    }

    public function scopeInTimeWindow($query, ?string $window)
    {
        $time = now();
        $endsAt = $query->getConnection()->getDriverName() === 'sqlite'
            ? "datetime(starts_at, '+' || duration_minutes || ' minutes')"
            : 'DATE_ADD(starts_at, INTERVAL duration_minutes MINUTE)';

        return match ($window) {
            'upcoming' => $query->where('starts_at', '>', $time),
            'live' => $query->where('starts_at', '<=', $time)->whereRaw("$endsAt >= ?", [$time]),
            'completed' => $query->whereRaw("$endsAt < ?", [$time]),
            default => $query,
        };
    }

    public function getWebinarStatusAttribute(): string
    {
        if ($this->status === 'cancelled') return 'cancelled';
        if (now()->lt($this->starts_at)) return 'upcoming';
        if (now()->lte($this->ends_at)) return 'live';
        return 'completed';
    }

    public function getSelectedCategoriesAttribute(): array
    {
        return $this->categories ?: array_filter([$this->category]);
    }

    public function adminCanGoLive(): bool
    {
        return $this->status === 'published'
            && now()->between($this->starts_at->copy()->subMinutes(10), $this->ends_at);
    }

    public function attendeeCanJoin(): bool
    {
        return $this->status === 'published'
            && now()->between($this->starts_at, $this->ends_at);
    }

    public function usesDaily(): bool
    {
        return $this->meeting_provider === 'daily';
    }

    public function userCanAccess(User $user): bool
    {
        if ($user->user_type === 'admin') return true;
        if ($user->caste_verification_status !== 'approved') return false;

        $hasBusinessSubscription = $user->business
            && $user->business->subscription_status === 'active'
            && (! $user->business->subscription_expires_at || now()->lt($user->business->subscription_expires_at));
        $hasMatrimonySubscription = $user->matrimonyProfile?->profile_expires_at
            && now()->lt($user->matrimonyProfile->profile_expires_at);

        if ($this->audience === 'subscribers' && ! $hasBusinessSubscription && ! $hasMatrimonySubscription) {
            return false;
        }
        if ($this->access_type !== 'specific_plans') return true;

        $selectedPlans = collect($this->plan_ids ?? []);
        return Transaction::where('user_id', $user->id)->where('status', 'completed')
            ->whereIn('purpose', ['business_registration', 'matrimony_profile'])->get()
            ->contains(function ($transaction) use ($selectedPlans, $hasBusinessSubscription, $hasMatrimonySubscription) {
                $prefix = $transaction->purpose === 'business_registration' ? 'business:' : 'matrimony:';
                $active = $transaction->purpose === 'business_registration' ? $hasBusinessSubscription : $hasMatrimonySubscription;
                return $active && $selectedPlans->contains($prefix.($transaction->metadata['plan_id'] ?? ''));
            });
    }
}
