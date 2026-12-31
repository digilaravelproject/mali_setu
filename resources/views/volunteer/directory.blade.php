@extends('layouts.app')
@section('title', 'Volunteer directory')
@section('content')
<section class="container py-4">
    <header class="bg-primary p-4 rounded-4 mb-4">
        <h1 class="h3 fw-bold"><i class="fas fa-people-group me-2"></i>Volunteers</h1>
        <p class="mb-0">Find volunteers by their assigned area. Open a tree to explore smaller areas.</p>
    </header>
    <form class="card p-3 mb-4" action="{{ route('volunteers.directory') }}" method="get" id="area-filters">
        <div class="row g-3 align-items-end">
            @foreach(['state_id'=>'State', 'district_id'=>'District', 'taluka_id'=>'Taluka', 'locality_id'=>'City / village'] as $field => $label)
                <label class="col-6 col-lg fw-bold">{{ $label }}
                    <select class="form-select mt-2" name="{{ $field }}" @disabled(!$loop->first && $options[$field]->isEmpty())>
                        <option value="">All</option>
                        @foreach($options[$field] as $area)
                            <option value="{{ $area->id }}" @selected(request()->integer($field) === $area->id)>{{ $area->name }}{{ $field === 'locality_id' ? ' ('.ucfirst($area->type).')' : '' }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <div class="col-lg-auto"><button class="btn btn-primary">Filter</button>
                <a class="btn btn-link text-primary" href="{{ route('volunteers.directory') }}">Reset</a>
            </div>
        </div>
    </form>
    <p class="text-muted">{{ $volunteers->total() }} {{ Str::plural('volunteer', $volunteers->total()) }}</p>
    <div class="row g-3 mb-4">
        @forelse($volunteers as $person)
            <div class="col-md-6 col-xl-4">
                <article class="card p-3 h-100">
                    @include('volunteer._person')
                    <div class="mt-auto pt-3 d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('volunteers.details', $person['id']) }}"><i class="fas fa-eye me-1"></i> Details</a>
                        <a class="btn btn-sm btn-primary" href="{{ route('volunteers.tree', $person['id']) }}"><i class="fas fa-sitemap me-1"></i> Tree</a>
                    </div>
                </article>
            </div>
        @empty
            <p class="text-center py-4">No active volunteers found in this area.</p>
        @endforelse
    </div>
    {{ $volunteers->links() }}
</section>
<script>
document.getElementById('area-filters').addEventListener('change', function (event) {
    const fields = Array.from(this.querySelectorAll('select'));
    fields.slice(fields.indexOf(event.target) + 1).forEach(field => field.disabled = true);
    this.requestSubmit();
});
</script>
@endsection
