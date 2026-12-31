<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class VolunteerHierarchy
{
    private const LEVELS = ['state', 'district', 'taluka', 'locality'];

    public function people(bool $admin = false): Builder
    {
        $query = User::query()->select(['id', 'name', 'user_type', 'photo', 'status'])
            ->with(['volunteer:id,user_id,status,skills,availability,bio',
                'volunteerReferralProfile.state:id,name',
                'volunteerReferralProfile.district:id,name',
                'volunteerReferralProfile.taluka:id,name',
                'volunteerReferralProfile.locality:id,name,type',
            ])->orderBy('name')->orderBy('id');

        if (! $admin) {
            $query->where('status', 'active')
                ->whereHas('volunteer', fn ($profile) => $profile->where('status', 'active'));
        }

        return $query;
    }

    public function person(User $user): array
    {
        $assignment = $user->volunteerReferralProfile;
        $location = [];
        foreach (self::LEVELS as $level) {
            if ($area = $assignment?->$level) {
                $location[$level] = $area->only(['id', 'name']);
                if ($level === 'locality') {
                    $location[$level]['type'] = $area->type;
                }
            }
        }

        return [
            'id' => $user->id, 'name' => $user->name,
            'role' => $user->volunteer ? 'volunteer' : $user->user_type,
            'photo' => $user->photo ? asset('storage/'.$user->photo) : null,
            'location' => $location,
        ];
    }

    public function tree(int $id, bool $admin = false): array
    {
        $root = $this->people($admin)->findOrFail($id);
        $person = $this->person($root);
        $level = array_key_last($person['location']);
        $result = ['root' => $person, 'level' => $level, 'total' => 0, 'children' => []];
        if (! $level || $level === 'locality') {
            return $result;
        }

        // Only deeper assignments belong to this branch. Peers are not descendants.
        $depth = array_search($level, self::LEVELS, true) + 1;
        $people = $this->people($admin)->whereKeyNot($id)
            ->whereHas('volunteerReferralProfile', function ($query) use ($person, $depth) {
                foreach ($person['location'] as $key => $area) {
                    $query->where($key.'_id', $area['id']);
                }
                $query->whereNotNull(self::LEVELS[$depth].'_id');
            })->get()->map(fn ($user) => $this->person($user));

        $result['children'] = $this->branches($people, $depth);
        $result['total'] = array_sum(array_column($result['children'], 'total'));

        return $result;
    }

    private function branches(Collection $people, int $depth): array
    {
        $level = self::LEVELS[$depth];
        $next = self::LEVELS[$depth + 1] ?? null;

        return $people->groupBy("location.$level.id")->filter(fn ($group, $key) => (bool) $key)
            ->map(function ($group) use ($level, $depth, $next) {
                $area = $group->first()['location'][$level];
                [$members, $below] = $group->partition(fn ($p) => ! $next || ! isset($p['location'][$next]));
                $children = $below->isEmpty() ? [] : $this->branches($below, $depth + 1);

                return [
                    'level' => $level, 'area' => $area,
                    'total' => $members->count() + array_sum(array_column($children, 'total')),
                    'members' => $members->values()->all(), 'children' => $children,
                ];
            })->sortBy('area.name', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }
}
