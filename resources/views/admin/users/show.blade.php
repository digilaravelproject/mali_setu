@extends('admin.layouts.app')

@section('title', 'User Details')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">User Details - {{ $user->name }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Back to Users
                        </a>
                        <a href="{{ route('admin.users.edit', $user->id) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> Edit User
                        </a>
                    </div>
                </div>
                
                <div class="card-body">
                    <div class="d-flex flex-column flex-sm-row align-items-center align-items-sm-start gap-3 p-3 mb-4 bg-light rounded border">
                        @if($user->photo)
                            <img src="{{ asset('storage/'.$user->photo) }}" alt="{{ $user->name }} profile photo" class="rounded-circle shadow-sm border bg-white" style="width:120px;height:120px;object-fit:cover;flex:0 0 120px;">
                        @else
                            <img src="{{ asset('default-avatar.png') }}" alt="Default profile photo" class="rounded-circle shadow-sm border bg-white" style="width:120px;height:120px;object-fit:cover;flex:0 0 120px;">
                        @endif
                        <div class="text-center text-sm-start pt-sm-2">
                            <h4 class="mb-1">{{ $user->name }}</h4> @include('admin._tree_action', ['treeUser' => $user])
                            <div class="text-muted mb-2">{{ $user->email }}</div>
                            <span class="badge bg-info me-1">{{ ucfirst($user->user_type) }}</span>
                            <span class="badge {{ $user->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($user->status) }}</span>
                        </div>
                    </div>
                    <div class="row">
                        <!-- User Basic Information -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Basic Information</h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>Name:</strong></td>
                                            <td>{{ $user->name }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Email:</strong></td>
                                            <td>{{ $user->email }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Phone:</strong></td>
                                            <td>{{ $user->phone ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>User Type:</strong></td>
                                            <td>
                                                <span class="badge bg-info">{{ ucfirst($user->user_type) }}</span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Verification Status:</strong></td>
                                            <td>
                                                @if($user->caste_verification_status == 'approved')
                                                    <span class="badge bg-success">Approved</span>
                                                @elseif($user->caste_verification_status == 'pending')
                                                    <span class="badge bg-warning">Pending</span>
                                                @else
                                                    <span class="badge bg-danger">Rejected</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Email Verified:</strong></td>
                                            <td>
                                                @if($user->email_verified_at)
                                                    <span class="badge bg-success">Yes</span>
                                                    <small class="text-muted d-block">{{ $user->email_verified_at->format('M d, Y H:i') }}</small>
                                                @else
                                                    <span class="badge bg-danger">No</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Joined:</strong></td>
                                            <td>{{ $user->created_at->format('M d, Y H:i') }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Last Updated:</strong></td>
                                            <td>{{ $user->updated_at->format('M d, Y H:i') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Respected Person + Referred By stacked in the right column -->
                        <div class="col-md-6 d-flex flex-column gap-3">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Respected Person</h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-borderless mb-0">
                                        <tr>
                                            <td><strong>Name:</strong></td>
                                            <td>{{ $user->respected_person_name ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Mobile Number:</strong></td>
                                            <td>{{ $user->respected_person_mobile_number ?? 'N/A' }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Referred By</h5>
                                </div>
                                <div class="card-body">
                                    @if($user->referrer)
                                        @php
                                            $referrerProfile = $user->referrer->volunteerReferralProfile;
                                            $referrerLocation = collect([
                                                $referrerProfile?->state?->name ?? $user->referrer->state,
                                                $referrerProfile?->district?->name ?? $user->referrer->district,
                                                $referrerProfile?->taluka?->name ?? $user->referrer->taluka,
                                                $referrerProfile?->locality?->name ?? ($user->referrer->city ?? $user->referrer->village),
                                            ])->filter()->implode(', ');
                                        @endphp
                                        <table class="table table-borderless mb-0">
                                            <tr><td><strong>Name:</strong></td><td>{{ $user->referrer->name }} @include('admin._tree_action', ['treeUser' => $user->referrer])</td></tr>
                                            <tr><td><strong>Referral Code:</strong></td><td>{{ $user->referrer->reffral_code ?? 'N/A' }}</td></tr>
                                            <tr><td><strong>Mobile Number:</strong></td><td>{{ $user->referrer->phone ?? 'N/A' }}</td></tr>
                                            <tr>
                                                <td><strong>Location:</strong></td>
                                                <td>{{ $referrerLocation ?: 'N/A' }}</td>
                                            </tr>
                                        </table>
                                    @else
                                        <p class="text-muted mb-0">This user was not referred by another member.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Profile & Location Details -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card shadow-sm">
                                <div class="card-header bg-light">
                                    <h5 class="card-title mb-0"><i class="fas fa-address-card text-primary me-2"></i>Profile & Location Details</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6 class="font-weight-bold border-bottom pb-2 mb-3 text-secondary">Personal & Professional Info</h6>
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td style="width: 35%;"><strong>Age:</strong></td>
                                                    <td>{{ $user->age ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Date of Birth:</strong></td>
                                                    <td>{{ $user->dob ? \Carbon\Carbon::parse($user->dob)->format('M d, Y') : 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Occupation:</strong></td>
                                                    <td>{{ $user->occupation ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Designation:</strong></td>
                                                    <td>{{ $user->designation ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Company Name:</strong></td>
                                                    <td>{{ $user->company_name ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Department Name:</strong></td>
                                                    <td>{{ $user->dept_name ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Referral Code:</strong></td>
                                                    <td>{{ $user->reffral_code ?? 'N/A' }}</td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <h6 class="font-weight-bold border-bottom pb-2 mb-3 text-secondary">Location & Address Info</h6>
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td style="width: 35%;"><strong>Road / Street:</strong></td>
                                                    <td>{{ $user->road_number ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Landmark:</strong></td>
                                                    <td>{{ $user->nearby_location ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Sector / Area:</strong></td>
                                                    <td>{{ $user->sector ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Village / City:</strong></td>
                                                    <td>{{ $user->village ?? 'N/A' }}{{ $user->village && $user->city ? ', ' : '' }}{{ $user->city ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>District / State:</strong></td>
                                                    <td>{{ $user->district ?? 'N/A' }}{{ $user->district && $user->state ? ', ' : '' }}{{ $user->state ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Country:</strong></td>
                                                    <td>{{ $user->country ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Pincode:</strong></td>
                                                    <td>{{ $user->pincode ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Coordinates (Lat, Lng):</strong></td>
                                                    <td>
                                                        @if($user->latitude || $user->longitude)
                                                            {{ $user->latitude ?? '0' }}, {{ $user->longitude ?? '0' }}
                                                        @else
                                                            N/A
                                                        @endif
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Address:</strong></td>
                                                    <td>{{ $user->address ?? 'N/A' }}</td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Information based on user type -->
                    <div class="row mt-4">
                        @if($user->business)
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Business Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Business Name:</strong></td>
                                                    <td>{{ $user->business->business_name }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Business Type:</strong></td>
                                                    <td>{{ ucfirst($user->business->business_type) }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Category:</strong></td>
                                                    <td>{{ $user->business->category->name ?? 'N/A' }}</td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Verification Status:</strong></td>
                                                    <td>
                                                        @if($user->business->verification_status == 'approved')
                                                            <span class="badge bg-success">Approved</span>
                                                        @elseif($user->business->verification_status == 'pending')
                                                            <span class="badge bg-warning">Pending</span>
                                                        @else
                                                            <span class="badge bg-danger">Rejected</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Subscription:</strong></td>
                                                    <td>
                                                        <span class="badge bg-info">{{ ucfirst($user->business->subscription_status) }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Created:</strong></td>
                                                    <td>{{ $user->business->created_at->format('M d, Y') }}</td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <a href="{{ route('admin.businesses.show', $user->business->id) }}" class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye"></i> View Business Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                        
                        @if($user->matrimonyProfile)
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Matrimony Profile</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Age:</strong></td>
                                                    <td>{{ $user->matrimonyProfile->age ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Height:</strong></td>
                                                    <td>{{ $user->matrimonyProfile->height ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Education:</strong></td>
                                                    <td>
                                                        @if($user->matrimonyProfile->education_details && is_array($user->matrimonyProfile->education_details))
                                                            {{ $user->matrimonyProfile->education_details['highest_qualification'] ?? 'N/A' }}
                                                        @else
                                                            N/A
                                                        @endif
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Approval Status:</strong></td>
                                                    <td>
                                                        @if($user->matrimonyProfile->approval_status == 'approved')
                                                            <span class="badge bg-success">Approved</span>
                                                        @elseif($user->matrimonyProfile->approval_status == 'pending')
                                                            <span class="badge bg-warning">Pending</span>
                                                        @else
                                                            <span class="badge bg-danger">Rejected</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Profile Expires:</strong></td>
                                                    <td>{{ $user->matrimonyProfile->profile_expires_at ? $user->matrimonyProfile->profile_expires_at->format('M d, Y') : 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Created:</strong></td>
                                                    <td>{{ $user->matrimonyProfile->created_at->format('M d, Y') }}</td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <a href="{{ route('admin.matrimony.show', $user->matrimonyProfile->id) }}" class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye"></i> View Profile Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('admin.users.edit', $user->id) }}" class="btn btn-primary">
                                            <i class="fas fa-edit"></i> Edit User
                                        </a>
                                        @if($user->caste_verification_status == 'pending')
                                            <button type="button" class="btn btn-success" onclick="verifyUser({{ $user->id }})">
                                                <i class="fas fa-check"></i> Verify User
                                            </button>
                                            <button type="button" class="btn btn-danger" onclick="rejectUser({{ $user->id }})">
                                                <i class="fas fa-times"></i> Reject User
                                            </button>
                                        @endif
                                        <button type="button" class="btn btn-warning" onclick="suspendUser({{ $user->id }})">
                                            <i class="fas fa-ban"></i> Suspend User
                                        </button>
                                        <button type="button" class="btn btn-danger" onclick="deleteUser({{ $user->id }})">
                                            <i class="fas fa-trash"></i> Delete User
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Verification Modal -->
<div class="modal fade" id="verifyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Verify User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to verify this user?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="verifyForm" method="POST" style="display: inline;">
                    @csrf
                    <button type="submit" class="btn btn-success">Verify</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function verifyUser(userId) {
    document.getElementById('verifyForm').action = `/admin/users/${userId}/verify`;
    new bootstrap.Modal(document.getElementById('verifyModal')).show();
}

function rejectUser(userId) {
    if(confirm('Are you sure you want to reject this user?')) {
        fetch(`/admin/users/${userId}/reject-certificate`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while rejecting the user.');
        });
    }
}

function suspendUser(userId) {
    if(confirm('Are you sure you want to suspend this user?')) {
        fetch(`/admin/users/${userId}/suspend`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while suspending the user.');
        });
    }
}

function deleteUser(userId) {
    if(confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        fetch(`/admin/users/${userId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                window.location.href = '{{ route("admin.users.index") }}';
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
             console.error('Error:', error);
             alert('An error occurred while deleting the user.');
         });
     }
}

function verifyCertificate(userId) {
    if(confirm('Are you sure you want to approve this certificate?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/admin/users/${userId}/approve-certificate`;
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        form.appendChild(csrfToken);
        
        document.body.appendChild(form);
        form.submit();
    }
}

function rejectCertificate(userId) {
    const reason = prompt('Please enter rejection reason:');
    if(reason) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/admin/users/${userId}/reject-certificate`;
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        form.appendChild(csrfToken);
        
        const reasonField = document.createElement('input');
        reasonField.type = 'hidden';
        reasonField.name = 'admin_notes';
        reasonField.value = reason;
        form.appendChild(reasonField);
        
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
@endsection
