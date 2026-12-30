@if(auth()->user()->hasAdminPermission('whatsapp.manage'))
@php
    $fieldId = 'whatsapp_message_'.$messageType;
    $editing = old('message_type') === $messageType;
@endphp
<details class="mb-3" @if($editing && $errors->has('whatsapp_message')) open @endif>
    <summary class="btn btn-outline-success"><i class="fab fa-whatsapp me-1"></i> Update Message</summary>
    <form class="card p-3 mt-2" method="POST" action="{{ route('admin.whatsapp-message.update') }}">
        @csrf
        <input type="hidden" name="message_type" value="{{ $messageType }}">
        <label for="{{ $fieldId }}" class="form-label fw-bold">{{ \App\Support\ListingWhatsApp::LABELS[$messageType] }} WhatsApp message</label>
        <textarea id="{{ $fieldId }}" class="form-control" name="whatsapp_message" maxlength="1500" rows="5" required>{{ $editing ? old('whatsapp_message') : $whatsAppTemplate }}</textarea>
        @if($editing)
            @error('whatsapp_message')<div class="text-danger">{{ $message }}</div>@enderror
        @endif
        <div class="form-text mb-2">
            This message applies only to this listing. Use {name} for the recipient.
            @if($messageType === 'birthday')
                Put {donation_link} where you want the donation link to appear. Otherwise it is added at the end.
                <div>{{ \App\Support\ListingWhatsApp::donationUrl() }}</div>
            @elseif($messageType === 'expiry')
                Use {type}, {listing} and {date} for the subscription type, listing name and expiry date.
            @endif
        </div>
        <div><button type="submit" class="btn btn-primary">Save Message</button></div>
    </form>
</details>
@endif
