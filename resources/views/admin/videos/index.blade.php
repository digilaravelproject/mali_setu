@extends('admin.layouts.app')
@section('title', 'Help videos')
@section('page-title', 'Help videos')
@section('content')
@php($manage = auth()->user()->hasAdminPermission('settings.videos.manage'))
<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="text-muted">{{ $videos->total() }} videos · Active videos appear in Help and the app.</span>
    @if($manage)
        <a class="btn btn-primary" href="{{ route('admin.videos.create') }}"><i class="fas fa-plus"></i> Add video</a>
    @endif
</div>
<div class="card table-responsive">
    <table class="table align-middle mb-0">
        <thead><tr><th>Video</th><th>Category</th><th>Duration</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($videos as $video)
            <tr>
                <td><a target="_blank" rel="noopener" href="{{ $video->mediaUrl($video->source) }}">{{ $video->title }} <i class="fas fa-arrow-up-right-from-square small"></i></a></td>
                <td>{{ $video->category }}</td>
                <td>{{ $video->duration }}</td>
                <td>
                    <form action="{{ route('admin.videos.toggle', $video) }}" method="post" class="d-flex align-items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <button type="submit" role="switch" aria-checked="{{ $video->is_active ? 'true' : 'false' }}"
                                aria-label="Publish {{ $video->title }}" class="btn p-0 border-0" @disabled(!$manage)>
                            <i class="fs-3 fas {{ $video->is_active ? 'fa-toggle-on text-primary' : 'fa-toggle-off text-secondary' }}"></i>
                        </button>
                        {{ $video->is_active ? 'Active' : 'Inactive' }}
                    </form>
                </td>
                <td class="text-nowrap">
                    @if($manage)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.videos.edit', $video) }}">Edit</a>
                        <form class="d-inline" method="post" action="{{ route('admin.videos.destroy', $video) }}" onsubmit="return confirm('Delete this video permanently?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    @else
                        View only
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center py-5 text-muted">No help videos yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $videos->links() }}</div>
@endsection
