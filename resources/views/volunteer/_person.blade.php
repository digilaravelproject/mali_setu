<div class="d-flex gap-3 align-items-center">
    @if($person['photo'])
        <img class="rounded-circle object-fit-cover" width="54" height="54" alt="" src="{{ $person['photo'] }}">
    @else
        <span class="rounded-circle bg-primary p-3"><i class="fas fa-user"></i></span>
    @endif
    <div>
        <h2 class="h5 mb-1 text-break">{{ $person['name'] }}</h2>
        <div class="small text-muted">{{ implode(' / ', array_column($person['location'], 'name')) ?: 'Area not assigned' }}</div>
    </div>
</div>
