@extends($admin ? 'admin.layouts.app' : 'layouts.app')
@section('title', 'Area tree')
@section('page-title', 'Area tree')
@section('content')
<section class="container-fluid py-3">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
        <div class="me-auto">
            <h1 class="h4 mb-1">{{ $tree['root']['name'] }}</h1>
            <span class="text-muted">{{ $tree['total'] }} {{ $admin ? 'people' : 'volunteers' }} in smaller areas</span>
        </div>
        @if($tree['children'])
            <button class="btn btn-outline-primary btn-sm" type="button" data-expand="yes">Expand all</button>
            <button class="btn btn-outline-primary btn-sm" type="button" data-expand="no">Collapse all</button>
        @endif
        <a class="btn btn-light btn-sm" href="{{ route($admin ? (auth()->user()->hasAdminPermission('volunteers.list') ? 'admin.volunteers.index' : 'admin.users.index') : 'volunteers.directory') }}">Directory</a>
    </div>
    <div class="area-tree" tabindex="0" aria-label="Area tree">
        <details class="area-root" open>
            <summary class="area-node">
                <span class="area-label">{{ ucfirst($tree['level'] ?? 'Unassigned') }}</span>
                <strong>{{ $tree['root']['name'] }}</strong>
                <small>{{ implode(' / ', array_column($tree['root']['location'], 'name')) }}</small>
            </summary>
            @if($tree['children'])
                @include('volunteer._branches', ['branches' => $tree['children']])
            @else
                <p class="text-center text-muted mt-4">{{ $tree['level'] ? 'No smaller areas have assigned people.' : 'This person has no assigned area.' }}</p>
            @endif
        </details>
    </div>
</section>
<script>
const areaTree = document.querySelector('.area-tree');
function centerAreaTree() {
    areaTree.scrollLeft = (areaTree.scrollWidth - areaTree.clientWidth) / 2;
}
centerAreaTree();
areaTree.querySelector('.area-root').addEventListener('toggle', centerAreaTree);
document.querySelectorAll('[data-expand]').forEach(button => button.addEventListener('click', () => {
    document.querySelectorAll('.area-tree details').forEach(node => node.open = button.dataset.expand === 'yes');
    centerAreaTree();
}));
</script>
@endsection
