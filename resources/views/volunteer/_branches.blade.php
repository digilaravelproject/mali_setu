<ul class="area-branches">
    @foreach($branches as $branch)
        <li>
            @if($branch['children'])
                <details open>
                <summary class="area-node">
            @else
                <div class="area-node">
            @endif
                <span class="area-label">{{ ucfirst($branch['area']['type'] ?? $branch['level']) }} · {{ $branch['total'] }}</span>
                <strong>{{ $branch['area']['name'] }}</strong>
                @foreach($branch['members'] as $member)
                    <span class="area-member">
                        <i class="fas fa-user me-1"></i>{{ $member['name'] }}
                        @if($admin)<small> · {{ ucfirst($member['role']) }}</small>@endif
                    </span>
                @endforeach
            @if($branch['children'])
                </summary>
                @include('volunteer._branches', ['branches' => $branch['children']])
                </details>
            @else
                </div>
            @endif
        </li>
    @endforeach
</ul>
