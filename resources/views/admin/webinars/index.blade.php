@extends('admin.layouts.app')
@section('title','Manage Webinars')
@section('page-title','Manage Webinars')
@push('styles')
<style>
 .webinar-tabs { display:flex; flex-wrap:nowrap; gap:0; overflow-x:auto; border-bottom:1px solid #e4e8ef; }
 .webinar-tabs .nav-item { margin:0; flex:0 0 auto; }
 .webinar-tabs .nav-link { display:block !important; padding:.85rem 1.25rem; color:#4d5565 !important; background:transparent !important; border:0; border-bottom:3px solid transparent; border-radius:0; transform:none !important; white-space:nowrap; font-weight:600; }
 .webinar-tabs .nav-link:hover { color:#9b0056 !important; background:#fff6fa !important; transform:none !important; }
 .webinar-tabs .nav-link.active { color:#9b0056 !important; background:#fff !important; border-bottom-color:#9b0056; transform:none !important; }
 .registration-count { display:inline-flex; align-items:center; gap:.4rem; font-weight:700; text-decoration:none; color:#832057; }
 .webinar-total { display:inline-block; min-width:2rem; text-align:center; border-radius:1rem; background:#ffe5f0; color:#74174b; padding:.15rem .45rem; font-weight:800; }
 .webinar-total[data-joined] { color:#155c46; background:#dcf7eb; }
</style>
@endpush
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
 <div class="text-muted small">Home <span class="mx-2">›</span>Webinars</div>
 <a class="btn btn-primary" href="{{ route('admin.webinars.create') }}"><i class="fas fa-plus me-2"></i>Create Webinar</a>
</div>
<div class="card border-0 shadow-sm"><div class="card-body">
 <ul class="nav webinar-tabs mb-3">
 @foreach(['all'=>'All','upcoming'=>'Upcoming','live'=>'Live','completed'=>'Completed'] as $key=>$label)
  <li class="nav-item"><a class="nav-link {{ request('tab','all')===$key?'active':'' }}" href="{{ route('admin.webinars.index',['tab'=>$key]) }}">{{ $label }} ({{ $counts[$key] }})</a></li>
 @endforeach
 </ul>
 <form class="d-flex gap-2 mb-3"><input type="hidden" name="tab" value="{{ request('tab','all') }}"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search webinars..."><button class="btn btn-outline-dark"><i class="fas fa-filter me-1"></i>Filter</button></form>
 <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>#</th><th>Title</th><th>Category</th><th>Date & Time</th><th>Status</th><th>Attendance</th><th class="text-end">Action</th></tr></thead><tbody>
 @forelse($webinars as $webinar)<tr><td>{{ $webinars->firstItem()+$loop->index }}</td><td><div class="d-flex align-items-center gap-2">@if($webinar->banner_url)<img src="{{ $webinar->banner_url }}" style="width:64px;height:42px;object-fit:cover;border-radius:7px">@endif<div><strong>{{ $webinar->title }}</strong><div class="small text-muted">{{ $webinar->host_name ?: $webinar->speaker_name }}</div></div></div></td><td>@foreach($webinar->selected_categories as $category)<span class="badge rounded-pill me-1 {{ $category==='business'?'text-bg-danger':($category==='matrimony'?'text-bg-warning':'text-bg-primary') }}">{{ ucfirst($category) }}</span>@endforeach</td><td>{{ $webinar->starts_at->timezone(config('app.webinar_timezone'))->format('d M Y') }}<div class="small text-muted">{{ $webinar->starts_at->timezone(config('app.webinar_timezone'))->format('h:i A') }} IST</div></td><td><span class="badge bg-{{ $webinar->webinar_status==='live'?'success':($webinar->webinar_status==='upcoming'?'primary':'secondary') }}">{{ ucfirst($webinar->webinar_status) }}</span></td><td class="text-nowrap" data-count-id="{{ $webinar->id }}">
    <a class="registration-count" href="{{ route('admin.webinars.registrations',$webinar) }}" title="View registered users">
        <span class="webinar-total" data-registered>{{ $webinar->registrations_count }}</span> Registered
    </a>
    <div class="mt-1 small"><span class="webinar-total" data-joined>{{ $webinar->joined_count }}</span> Joined now</div>
 </td><td class="text-end text-nowrap">@if(auth()->user()->hasAdminPermission('webinars.edit')) @if($webinar->adminCanGoLive())<a class="btn btn-sm btn-success" href="{{ route('admin.webinars.go-live',$webinar) }}" title="Go live as host"><i class="fas fa-broadcast-tower me-1"></i>Go Live</a>@elseif($webinar->status === 'published' && now()->lt($webinar->starts_at->copy()->subMinutes(10)))<button class="btn btn-sm btn-outline-success" disabled title="Available 10 minutes before the scheduled time"><i class="fas fa-clock me-1"></i>Go Live</button>@endif @if($webinar->webinar_status === 'completed' && $webinar->recording_path)<a class="btn btn-sm btn-outline-primary" href="{{ route('admin.webinars.recording.show',$webinar) }}" title="Play recording"><i class="fas fa-play me-1"></i>Play Recording</a>@endif <a class="btn btn-sm btn-info text-white" href="{{ route('admin.webinars.edit',$webinar) }}"><i class="fas fa-edit"></i></a>@endif <form class="d-inline" method="POST" action="{{ route('admin.webinars.destroy',$webinar) }}" onsubmit="return confirm('Delete this webinar?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button></form></td></tr>
 @empty<tr><td colspan="7" class="text-center py-5 text-muted">No webinars found.</td></tr>@endforelse
 </tbody></table></div>{{ $webinars->links() }}
</div></div>
@endsection

@push('scripts')
<script>
(() => {
    const rows = new Map(Array.from(document.querySelectorAll('[data-count-id]'), row => [row.dataset.countId, row]));
    if (!rows.size) return;
    const url = new URL(@js(route('admin.webinars.counts')));
    rows.forEach((row, id) => url.searchParams.append('ids[]', id));
    let pending = false;
    async function refreshCounts() {
        if (document.hidden || pending) return;
        pending = true;
        try {
            const response = await fetch(url, {headers: {Accept:'application/json'}, cache:'no-store'});
            if (!response.ok) return;
            for (const item of (await response.json()).data) {
                const row = rows.get(String(item.id));
                if (!row) continue;
                row.querySelector('[data-registered]').textContent = item.registrations_count;
                row.querySelector('[data-joined]').textContent = item.joined_count;
            }
        } catch (error) {
            console.warn('Webinar counts unavailable', error);
        } finally {
            pending = false;
        }
    }
    setInterval(refreshCounts, 5000);
    document.addEventListener('visibilitychange', refreshCounts);
    window.addEventListener('pageshow', refreshCounts);
})();
</script>
@endpush
