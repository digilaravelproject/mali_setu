@php
    $listingRoute = $listingRoute ?? route('admin.volunteers.index');
    $resetRoute = $resetRoute ?? $listingRoute;
    $showHeading = $showHeading ?? true;
    $volunteersOnly = $volunteersOnly ?? false;
@endphp

@if($showHeading)
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h3 class="fw-bold mb-1">Manage Volunteers</h3><div class="text-muted small">Manage all members, volunteer referrals, commission and allocated areas.</div></div>
    <a href="{{ route('admin.volunteers.create') }}" class="btn btn-success"><i class="fas fa-plus me-1"></i>Add Volunteer</a>
</div>
@endif

<div class="card mb-3">
    <div class="vol-tabs">
        @if($volunteersOnly)
            <a class="active" href="{{ $listingRoute }}">Volunteers ({{ $counts['volunteer'] }})</a>
        @else
            @foreach([''=>'All Users','general'=>'General','matrimony'=>'Matrimony','business'=>'Business','volunteer'=>'Volunteers'] as $type=>$label)
                <a class="{{ request('user_type','')===$type?'active':'' }}" href="{{ $listingRoute }}?{{ http_build_query(array_filter(['user_type'=>$type])) }}">{{ $label }} ({{ $counts[$type?:'all'] }})</a>
            @endforeach
        @endif
    </div>
    <div class="card-body filter-card">
        <form class="row g-2 align-items-end" action="{{ $listingRoute }}" method="GET">
            <div class="col-6 col-lg-2"><label>State</label><select name="state_id" id="volFilterState" class="form-select"><option value="">All</option>@foreach($states as $state)<option value="{{ $state->id }}" @selected(request('state_id')==$state->id)>{{ $state->name }}</option>@endforeach</select></div>
            <div class="col-6 col-lg-2"><label>District</label><select name="district_id" id="volFilterDistrict" class="form-select"><option value="">All</option>@foreach($districts as $d)<option value="{{ $d->id }}" data-state="{{ $d->state_id }}" @selected(request('district_id')==$d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div class="col-6 col-lg-2"><label>Taluka</label><select name="taluka_id" id="volFilterTaluka" class="form-select"><option value="">All</option>@foreach($talukas as $t)<option value="{{ $t->id }}" data-district="{{ $t->district_id }}" @selected(request('taluka_id')==$t->id)>{{ $t->name }}</option>@endforeach</select></div>
            <div class="col-6 col-lg-2"><label>City / Village</label><select name="locality_id" id="volFilterLocality" class="form-select"><option value="">All</option>@foreach($localities as $l)<option value="{{ $l->id }}" data-taluka="{{ $l->taluka_id }}" @selected(request('locality_id')==$l->id)>{{ $l->name }}</option>@endforeach</select></div>
            @unless($volunteersOnly)
            <div class="col-6 col-lg-2"><label>User Type</label><select name="user_type" class="form-select"><option value="">All Types</option>@foreach(['general','matrimony','business','volunteer'] as $type)<option value="{{ $type }}" @selected(request('user_type')===$type)>{{ ucfirst($type) }}</option>@endforeach</select></div>
            @endunless
            <div class="col-6 col-lg-2"><label>Status</label><select name="status" class="form-select"><option value="">All</option><option value="active" @selected(request('status')==='active')>Active</option><option value="inactive" @selected(request('status')==='inactive')>Inactive</option></select></div>
            <div class="col-6 col-lg-2"><label>Registered Users</label><select name="registered_sort" class="form-select"><option value="">Default</option><option value="high_low" @selected(request('registered_sort')==='high_low')>High to Low</option><option value="low_high" @selected(request('registered_sort')==='low_high')>Low to High</option></select></div>
            <div class="col-lg-10"><input name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by name, email, mobile or unique referral code..."></div>
            <div class="col-6 col-lg-1"><button class="btn btn-primary w-100" title="Search"><i class="fas fa-search"></i></button></div>
            <div class="col-6 col-lg-1"><a href="{{ $resetRoute }}" class="btn btn-light border w-100" title="Reset filters"><i class="fas fa-times"></i></a></div>
        </form>
    </div>
</div>

<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>#</th><th>User Code</th><th>Name</th><th>Referred By</th><th>User Type</th><th>Location</th><th>Registered Users</th><th>Commission</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse($volunteers as $user)
        @php($rp=$user->volunteerReferralProfile)
        @php($location=collect([$rp?->state?->name,$rp?->district?->name,$rp?->taluka?->name,$rp?->locality?->name])->filter()->implode(', '))
        @php($effectiveStatus=$user->volunteer?->status ?? $user->status)
        <tr>
            <td>{{ $volunteers->firstItem()+$loop->index }}</td>
            <td><strong>{{ $user->reffral_code }}</strong></td>
            <td><div class="d-flex align-items-center gap-2">@if($user->photo)<img src="{{ asset('storage/'.$user->photo) }}" class="user-avatar" alt="">@else<div class="user-avatar d-grid" style="place-items:center"><i class="fas fa-user text-muted"></i></div>@endif<div><strong>{{ $user->name }}</strong><div class="small text-muted">{{ $user->phone }}</div></div></div></td>
            <td>{{ $user->referrer?->name ?? 'Direct registration' }}</td>
            <td><span class="badge text-bg-light border">{{ ucfirst($user->user_type) }}</span></td>
            <td>{{ $location ?: 'Not allocated' }}</td>
            <td><a href="{{ route('admin.volunteers.registered-users',$user) }}" class="fw-bold">{{ $user->referrals_made_count }}</a></td>
            <td><div class="commission-summary">@if(($rp?->commission_mode ?? 'default') === 'role_wise')@foreach(['general'=>'General','matrimony'=>'Matrimony','business'=>'Business','volunteer'=>'Volunteer'] as $role=>$label)<span class="badge text-bg-light border">{{ $label }}: {{ number_format((int) data_get($rp?->role_commission_points, $role, $rp?->commission_points ?? 0)) }}</span>@endforeach @else<span class="badge text-bg-light border">Default: {{ number_format($rp?->commission_points ?? 0) }}</span>@endif</div></td>
            <td><span class="badge {{ $effectiveStatus==='active'?'text-bg-success':'text-bg-secondary' }}">{{ ucfirst($effectiveStatus ?? 'inactive') }}</span></td>
            <td><div class="action-group">
                <button class="btn btn-sm btn-outline-primary" title="Assign commission" data-bs-toggle="modal" data-bs-target="#commissionModal" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}" data-mode="{{ $rp?->commission_mode ?? 'default' }}" data-default="{{ $rp?->commission_points ?? 0 }}" data-general="{{ data_get($rp?->role_commission_points, 'general', $rp?->commission_points ?? 0) }}" data-matrimony="{{ data_get($rp?->role_commission_points, 'matrimony', $rp?->commission_points ?? 0) }}" data-business="{{ data_get($rp?->role_commission_points, 'business', $rp?->commission_points ?? 0) }}" data-volunteer="{{ data_get($rp?->role_commission_points, 'volunteer', $rp?->commission_points ?? 0) }}"><i class="fas fa-coins"></i></button>
                <form method="POST" action="{{ route('admin.volunteers.toggle',$user) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $effectiveStatus==='active'?'btn-outline-success':'btn-outline-secondary' }}" title="Active / inactive"><i class="fas fa-toggle-{{ $effectiveStatus==='active'?'on':'off' }}"></i></button></form>
                <button class="btn btn-sm btn-outline-danger" title="Allocate location" data-bs-toggle="modal" data-bs-target="#locationModal" data-user-id="{{ $user->id }}" data-state="{{ $rp?->state_id ?? $rp?->district?->state_id }}" data-district="{{ $rp?->district_id }}" data-taluka="{{ $rp?->taluka_id }}" data-locality="{{ $rp?->locality_id }}"><i class="fas fa-location-dot"></i></button>
                <a href="{{ route('admin.users.show',$user) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="fas fa-eye"></i></a>
                <a href="{{ route('admin.users.edit',$user) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-pen"></i></a>
                <form method="POST" action="{{ route('admin.volunteers.users.destroy',$user) }}" onsubmit="return confirm('Delete this user permanently?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button></form>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="10" class="text-center text-muted py-5">{{ $volunteersOnly ? 'No volunteers found.' : 'No users found.' }}</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $volunteers->links() }}</div>

<div class="modal fade" id="locationModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="POST" id="locationForm" class="modal-content">@csrf @method('PATCH')
    <div class="modal-header"><h5 class="modal-title">Allocate Location</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label">State <span class="text-muted">(optional)</span></label><select name="state_id" id="allocState" class="form-select"><option value="">All states</option>@foreach($states as $state)<option value="{{ $state->id }}">{{ $state->name }}</option>@endforeach</select></div>
        <div class="mb-3"><label class="form-label">District <span class="text-muted">(optional)</span></label><select name="district_id" id="allocDistrict" class="form-select"><option value="">All districts</option>@foreach($districts as $d)<option value="{{ $d->id }}" data-state="{{ $d->state_id }}">{{ $d->name }}</option>@endforeach</select></div>
        <div class="mb-3"><label class="form-label">Taluka <span class="text-muted">(optional)</span></label><select name="taluka_id" id="allocTaluka" class="form-select"><option value="">All talukas</option>@foreach($talukas as $t)<option value="{{ $t->id }}" data-district="{{ $t->district_id }}">{{ $t->name }}</option>@endforeach</select></div>
        <div><label class="form-label">City / Village <span class="text-muted">(optional)</span></label><select name="locality_id" id="allocLocality" class="form-select"><option value="">All cities / villages</option>@foreach($localities as $l)<option value="{{ $l->id }}" data-taluka="{{ $l->taluka_id }}">{{ $l->name }} ({{ ucfirst($l->type) }})</option>@endforeach</select></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Allocate</button></div>
</form></div></div>

<div class="modal fade" id="commissionModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="POST" id="commissionForm" class="modal-content">@csrf @method('PATCH')
    <div class="modal-header"><div><h5 class="modal-title mb-0">Assign Commission</h5><small id="commissionUserName" class="text-muted"></small></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="d-flex gap-4 mb-3"><div class="form-check"><input class="form-check-input commission-mode" type="radio" name="commission_mode" id="defaultCommissionMode" value="default"><label class="form-check-label fw-semibold" for="defaultCommissionMode">Default commission</label></div><div class="form-check"><input class="form-check-input commission-mode" type="radio" name="commission_mode" id="roleCommissionMode" value="role_wise"><label class="form-check-label fw-semibold" for="roleCommissionMode">Role-wise commission</label></div></div><div id="defaultCommissionFields"><label class="form-label">Commission points *</label><input type="number" id="defaultCommissionPoints" name="commission_points" min="0" step="1" class="form-control"><div class="form-text">This value applies to referrals of every user role.</div></div><div id="roleCommissionFields" class="d-none"><div class="row g-3">@foreach(['general'=>'General user','matrimony'=>'Matrimony user','business'=>'Business user','volunteer'=>'Volunteer user'] as $role=>$label)<div class="col-sm-6"><label class="form-label">{{ $label }} *</label><input type="number" id="roleCommission{{ ucfirst($role) }}" name="role_commission_points[{{ $role }}]" min="0" step="1" class="form-control"></div>@endforeach</div></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fas fa-save me-1"></i>Save commission</button></div>
</form></div></div>
