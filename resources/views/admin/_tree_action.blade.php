@if($treeUser && auth()->user()?->canViewAreaTree())
    <a href="{{ route('admin.users.tree', $treeUser->id) }}" class="btn btn-sm btn-outline-primary area-action"
       title="View area tree" aria-label="View area tree for {{ $treeUser->name }}"><i class="fas fa-sitemap"></i></a>
@endif
