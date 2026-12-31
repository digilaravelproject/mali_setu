@extends('layouts.app')
@section('title', 'Volunteer details')
@section('content')
<div class="container py-4" style="max-width:760px">
    <a class="text-primary" href="{{ route('volunteers.directory') }}">← Volunteer directory</a>
    <article class="card p-4 mt-3">
        @include('volunteer._person')
        <dl class="mt-4">
            @foreach(['skills'=>'Skills', 'availability'=>'Availability', 'bio'=>'About'] as $field => $label)
                <dt>{{ $label }}</dt>
                <dd class="text-break">{{ $profile->$field ?: 'Not provided' }}</dd>
            @endforeach
        </dl>
        <a class="btn btn-primary align-self-start" href="{{ route('volunteers.tree', $person['id']) }}"><i class="fas fa-sitemap me-1"></i> View volunteer tree</a>
    </article>
</div>
@endsection
