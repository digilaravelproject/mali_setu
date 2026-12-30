@php $whatsAppTemplate = \App\Support\ListingWhatsApp::template('expiry'); @endphp
<div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white">
    <h6 class="m-0 font-weight-bold text-danger d-flex align-items-center"><i class="fas fa-bell me-2"></i> Subscription Expiry Reminders</h6>
    <div class="d-flex align-items-center gap-2">
        <label for="expiryPeriod" class="small fw-bold mb-0">Show expiring within</label>
        <select id="expiryPeriod" class="form-select form-select-sm" style="width:auto">
            <option value="1" @selected(($days ?? 1) === 1)>1 day</option>
            <option value="7" @selected(($days ?? 1) === 7)>7 days</option>
            <option value="30" @selected(($days ?? 1) === 30)>One month</option>
        </select>
        <span class="badge bg-danger text-white rounded-pill">{{ count($expiryReminders) }}</span>
    </div>
</div>
<div class="card-body">
    @include('admin._whatsapp_editor', ['messageType' => 'expiry'])
    @if(count($expiryReminders))
        <div class="table-responsive"><table class="table table-bordered table-striped table-hover mb-0" style="font-size:.9rem"><thead class="table-light"><tr><th>Type</th><th>User Name</th><th>Contact (Phone)</th><th>Business/Profile Name</th><th>Expiry Date</th><th>Period</th><th class="text-center">Action</th></tr></thead><tbody>
        @foreach($expiryReminders as $reminder)
            <tr><td><span class="badge {{ $reminder['type']==='Matrimony'?'badge-info':'badge-success' }} text-black">{{ $reminder['type'] }}</span></td><td><strong>{{ $reminder['user_name'] }}</strong></td><td>{{ $reminder['user_phone'] }}</td><td>{{ $reminder['entity_name'] }}</td><td><span class="text-danger font-weight-bold">{{ \Carbon\Carbon::parse($reminder['expiry_date'])->format('M d, Y') }}</span></td><td><span class="badge badge-warning text-black">{{ $reminder['stage_label'] }}</span></td><td class="text-center">@if($reminder['wa_link'] !== '#')@include('admin._whatsapp_action', ['phone' => $reminder['user_phone'], 'recipient' => $reminder['user_name'], 'tokens' => [
                '{type}' => $reminder['type'],
                '{listing}' => $reminder['entity_name'],
                '{date}' => \Carbon\Carbon::parse($reminder['expiry_date'])->format('M d, Y'),
            ], 'actionLabel' => 'Send Reminder'])@else<span class="text-muted small">No Phone</span>@endif</td></tr>
        @endforeach
        </tbody></table></div>
    @else
        <div class="text-center py-3 text-muted"><i class="fas fa-check-circle text-success fa-2x mb-2"></i><p class="mb-0">No subscriptions expire in the selected period.</p></div>
    @endif
</div>
