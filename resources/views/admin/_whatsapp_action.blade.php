@php
    $number = preg_replace('/\D+/', '', (string) $phone);
    if (strlen($number) === 11 && str_starts_with($number, '0')) {
        $number = substr($number, 1);
    }
    if (strlen($number) === 10) {
        $number = '91'.$number;
    }
    $text = str_replace('{name}', (string) $recipient, $whatsAppTemplate ?? 'Hello {name}, this is Mali Setu support.');
    $link = !isset($whatsAppTemplate) && isset($fallback) ? $fallback : 'https://wa.me/'.$number.'?text='.rawurlencode($text);
@endphp
@if(preg_match('/^\d{11,15}$/', $number))
    <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm"
       style="background:#128c4a!important;color:white!important;border-color:#128c4a!important"
       title="WhatsApp" aria-label="Chat with {{ $recipient }} on WhatsApp">
        <i class="fab fa-whatsapp" style="color:white!important"></i> {{ $actionLabel ?? '' }}
    </a>
@else
    <span class="text-muted" title="WhatsApp number unavailable">&mdash;</span>
@endif
