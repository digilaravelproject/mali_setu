<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Locality;
use App\Models\State;
use App\Models\Taluka;
use App\Services\VolunteerHierarchy;
use Illuminate\Http\Request;

class VolunteerDirectoryController extends Controller
{
    public function __construct(private readonly VolunteerHierarchy $hierarchy) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'state_id' => 'nullable|integer|exists:states,id',
            'district_id' => 'nullable|integer|exists:districts,id',
            'taluka_id' => 'nullable|integer|exists:talukas,id',
            'locality_id' => 'nullable|integer|exists:localities,id',
        ]);
        $query = $this->hierarchy->people();
        foreach (array_filter($filters) as $field => $value) {
            $query->whereHas('volunteerReferralProfile', fn ($q) => $q->where($field, $value));
        }

        $options = [
            'state_id' => State::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'district_id' => $this->options(District::class, 'state_id', $filters),
            'taluka_id' => $this->options(Taluka::class, 'district_id', $filters),
            'locality_id' => $this->options(Locality::class, 'taluka_id', $filters),
        ];
        $volunteers = $query->paginate(18)->withQueryString()
            ->through(fn ($user) => $this->hierarchy->person($user));

        return view('volunteer.directory', compact('volunteers', 'options'));
    }

    private function options(string $model, string $parent, array $filters)
    {
        return empty($filters[$parent]) ? collect() : $model::where($parent, $filters[$parent])
            ->where('is_active', true)->orderBy('name')->get();
    }

    public function show(int $id)
    {
        $user = $this->hierarchy->people()->findOrFail($id);

        return view('volunteer.details', [
            'person' => $this->hierarchy->person($user), 'profile' => $user->volunteer,
        ]);
    }

    public function tree(Request $request, int $id)
    {
        $admin = $request->routeIs('admin.*');
        if ($admin) {
            abort_unless($request->user()->canViewAreaTree(), 403);
        }

        return view('volunteer.tree', ['tree' => $this->hierarchy->tree($id, $admin), 'admin' => $admin]);
    }

    public function api(int $id)
    {
        $tree = $this->hierarchy->tree($id);

        return response()->json(['success' => true, 'total' => $tree['total'], 'data' => $tree]);
    }
}
