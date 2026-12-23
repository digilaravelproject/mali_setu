<?php

namespace App\Services;

use App\Models\District;
use App\Models\Locality;
use App\Models\State;
use App\Models\Taluka;
use App\Models\User;
use Illuminate\Http\Request;

class AdminVolunteerListingService
{
    public function data(Request $request, string $pageName = 'page', bool $onlyVolunteersWithReferrals = false): array
    {
        $query = User::query()
            ->whereIn('user_type', ['general', 'matrimony', 'business', 'volunteer'])
            ->with([
                'volunteer',
                'referrer:id,name',
                'volunteerReferralProfile.state',
                'volunteerReferralProfile.district',
                'volunteerReferralProfile.taluka',
                'volunteerReferralProfile.locality',
            ])
            ->withCount('referralsMade');

        if ($onlyVolunteersWithReferrals) {
            $query->where(fn ($q) => $q->whereHas('volunteer')->orWhere('user_type', 'volunteer'))
                ->has('referralsMade');
        } elseif ($request->get('user_type') === 'volunteer') {
            $query->whereHas('volunteer');
        } elseif ($request->filled('user_type')) {
            $query->where('user_type', $request->user_type);
        }

        if ($request->filled('status')) {
            $status = $request->status;
            $query->where(fn ($q) => $q
                ->whereHas('volunteer', fn ($volunteer) => $volunteer->where('status', $status))
                ->orWhere(fn ($withoutVolunteer) => $withoutVolunteer->whereDoesntHave('volunteer')->where('status', $status)));
        }

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('reffral_code', 'like', "%{$term}%"));
        }

        foreach (['state_id', 'district_id', 'taluka_id', 'locality_id'] as $field) {
            if ($request->filled($field)) {
                $query->whereHas('volunteerReferralProfile', fn ($q) => $q->where($field, $request->integer($field)));
            }
        }

        match ($request->get('registered_sort')) {
            'low_high' => $query->orderBy('referrals_made_count'),
            'high_low' => $query->orderByDesc('referrals_made_count'),
            default => $query->latest(),
        };

        if ($onlyVolunteersWithReferrals) {
            $volunteerCount = User::query()
                ->whereIn('user_type', ['general', 'matrimony', 'business', 'volunteer'])
                ->where(fn ($q) => $q->whereHas('volunteer')->orWhere('user_type', 'volunteer'))
                ->has('referralsMade')
                ->count();
            $counts = ['all' => $volunteerCount, 'volunteer' => $volunteerCount];
        } else {
            $counts = ['all' => User::whereIn('user_type', ['general', 'matrimony', 'business', 'volunteer'])->count()];
            foreach (['general', 'matrimony', 'business'] as $type) {
                $counts[$type] = User::where('user_type', $type)->count();
            }
            $counts['volunteer'] = User::whereHas('volunteer')->count();
        }

        return [
            'volunteers' => $query->paginate(25, ['*'], $pageName)->withQueryString(),
            'counts' => $counts,
            'volunteersOnly' => $onlyVolunteersWithReferrals,
            'states' => State::where('is_active', true)->orderBy('name')->get(),
            'districts' => District::where('is_active', true)->orderBy('name')->get(),
            'talukas' => Taluka::where('is_active', true)->orderBy('name')->get(),
            'localities' => Locality::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
