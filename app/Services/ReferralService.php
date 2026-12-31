<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Referral;
use App\Models\User;
use App\Models\VolunteerReferralProfile;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferralService
{
    public function __construct(private readonly ReferralCodeService $codes) {}

    public function ensureCode(User $user): string
    {
        if (! $user->reffral_code) {
            return $this->codes->refresh($user);
        }

        return $user->reffral_code;
    }

    public function refreshCode(User $user, ?string $talukaOverride = null): string
    {
        return $this->codes->refresh($user, $talukaOverride);
    }

    public function record(?string $submittedCode, User $referredUser): ?Referral
    {
        $submittedCode = trim((string) $submittedCode);
        if ($submittedCode === '') {
            return null;
        }

        $referrer = User::whereRaw('LOWER(reffral_code) = ?', [Str::lower($submittedCode)])->first();
        if (! $referrer || $referrer->is($referredUser)) {
            return null;
        }

        $referredUser->forceFill(['referred_by_user_id' => $referrer->id])->saveQuietly();
        $profile = $referrer->volunteerReferralProfile;

        $referral = Referral::updateOrCreate(
            ['referred_user_id' => $referredUser->id],
            [
                'referrer_user_id' => $referrer->id,
                'referral_code_used' => $submittedCode,
                'commission_points' => $profile?->commissionForRole($referredUser->user_type) ?? 0,
                'status' => $profile && ! $profile->is_active ? 'inactive' : 'active',
            ]
        );

        if ($referral->status === 'active' && $referral->commission_points > 0) {
            DB::afterCommit(fn () => $this->notifyMilestones($referrer));
        }

        return $referral;
    }

    private function notifyMilestones(User $referrer): void
    {
        // Serialize claims per volunteer, keeping network calls outside the lock.
        [$next, $total] = DB::transaction(function () use ($referrer) {
            $profile = $referrer->volunteerReferralProfile()->lockForUpdate()->firstOrFail();
            $next = (intdiv((int) $profile->milestone_points, 500) + 1) * 500;
            $total = (int) $referrer->referralsMade()->where('status', 'active')->sum('commission_points');
            if ($total >= $next) {
                $profile->milestone_points = intdiv($total, 500) * 500;
                $profile->save();
            }

            return [$next, $total];
        });

        for ($points = $next; $points <= $total; $points += 500) {
            app(NotificationService::class)->createNotification(
                $referrer->id,
                Notification::TYPE_REFERRAL_MILESTONE,
                '🎁 Referral points milestone',
                'Tap to see your points summary.',
                [
                    'milestone' => $points,
                    'total_earned_points' => $total,
                    'referral_code' => $referrer->reffral_code,
                ],
                '/dashboard/referrals'
            );
        }
    }

    public function activateVolunteer(User $user): VolunteerReferralProfile
    {
        return VolunteerReferralProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['commission_points' => 2, 'is_active' => true]
        );
    }

    public function findUserByCode(string $code): User
    {
        $user = User::query()
            ->with(['volunteer', 'volunteerReferralProfile.district', 'volunteerReferralProfile.taluka', 'volunteerReferralProfile.locality'])
            ->whereRaw('LOWER(reffral_code) = ?', [Str::lower(trim($code))])
            ->first();

        if (! $user) {
            throw (new ModelNotFoundException)->setModel(User::class, [$code]);
        }

        return $user;
    }

    public function shareLink(User $user): string
    {
        return route('register', ['referral_code' => $this->ensureCode($user)]);
    }

    public function volunteerSummary(User $user): array
    {
        $profile = $user->volunteerReferralProfile;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'referral_code' => $this->ensureCode($user),
            'referral_link' => $this->shareLink($user),
            'photo_url' => $user->photo ? asset('storage/'.$user->photo) : asset('default-avatar.png'),
            'user_type' => $user->user_type,
            'is_volunteer' => (bool) $user->volunteer,
            'volunteer_status' => $user->volunteer?->status,
            'commission_points' => $profile?->commission_points ?? 0,
            'total_referrals' => $user->referralsMade()->count(),
            'total_earned_points' => (int) $user->referralsMade()->where('status', 'active')->sum('commission_points'),
            'location' => [
                'district' => $profile?->district?->name,
                'taluka' => $profile?->taluka?->name,
                'city_village' => $profile?->locality?->name,
                'city_village_type' => $profile?->locality?->type,
            ],
        ];
    }

    public function network(User $root, int $depth, array $filters = []): array
    {
        $build = function (User $user, int $remaining, int $level) use (&$build, $filters): array {
            $query = $user->referralsMade()->with(['referredUser.volunteerReferralProfile.district', 'referredUser.volunteerReferralProfile.taluka', 'referredUser.volunteerReferralProfile.locality']);

            $children = $query->get()->map(function (Referral $referral) use (&$build, $remaining, $level, $filters) {
                $member = $referral->referredUser;
                if (! $member) {
                    return null;
                }
                $location = $member->volunteerReferralProfile;
                $matches = (! isset($filters['district']) || strcasecmp((string) $location?->district?->name, $filters['district']) === 0)
                    && (! isset($filters['taluka']) || strcasecmp((string) $location?->taluka?->name, $filters['taluka']) === 0)
                    && (! isset($filters['city_village']) || strcasecmp((string) $location?->locality?->name, $filters['city_village']) === 0);

                $node = [
                    'user_id' => $member->id,
                    'name' => $member->name,
                    'referral_code' => $member->reffral_code,
                    'user_type' => $member->user_type,
                    'level' => $level,
                    'commission_points' => $referral->commission_points,
                    'location' => [
                        'district' => $location?->district?->name,
                        'taluka' => $location?->taluka?->name,
                        'city_village' => $location?->locality?->name,
                    ],
                    'children' => $remaining > 1 ? $build($member, $remaining - 1, $level + 1)['children'] : [],
                ];

                return $matches || $node['children'] !== [] ? $node : null;
            })->filter()->values()->all();

            return [
                'user_id' => $user->id,
                'name' => $user->name,
                'referral_code' => $user->reffral_code,
                'level' => $level - 1,
                'children' => $children,
            ];
        };

        return $build($root, $depth, 1);
    }
}
