@if(auth()->user()->hasAdminPermission('whatsapp.manage'))
<details class="mb-3" @if($errors->has('whatsapp_message')) open @endif>
    <summary class="btn btn-outline-success"><i class="fab fa-whatsapp me-1"></i> Update Message</summary>
    <form class="card p-3 mt-2" method="POST" action="{{ route('admin.whatsapp-message.update') }}">
        @csrf
        @if($birthday ?? false)
            <input type="hidden" name="message_type" value="birthday">
        @endif
        <label for="whatsapp_message" class="form-label fw-bold">{{ ($birthday ?? false) ? 'Birthday wish for WhatsApp' : 'WhatsApp message for general listings and expiry reminders' }}</label>
        <textarea id="whatsapp_message" class="form-control" name="whatsapp_message" maxlength="1500" rows="4" required>{{ old('whatsapp_message', $whatsAppTemplate ?? 'Hello {name}, this is Mali Setu support.') }}</textarea>
        @error('whatsapp_message')<div class="text-danger">{{ $message }}</div>@enderror
        <p class="form-text">Use {name} for the recipient and include links such as https://www.example.com. Review and send in WhatsApp.</p>
        <div><button type="submit" class="btn btn-primary">Save Message</button></div>
    </form>
</details>
@endif
