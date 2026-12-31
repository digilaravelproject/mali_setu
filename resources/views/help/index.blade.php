@extends('layouts.app')
@section('title', 'Help videos — Mali Setu')
@section('content')
<div class="container py-4">
    <header class="bg-primary text-white rounded-4 p-4 mb-4 d-flex gap-3 align-items-center">
        <i class="fa-solid fa-circle-play fs-1"></i>
        <div>
            <h1 class="h3 text-white fw-bold">Help videos</h1>
            <p class="mb-0">Watch short, step-by-step guides to Mali Setu.</p>
        </div>
    </header>
    <nav aria-label="Video categories" class="d-flex overflow-auto gap-2 pb-3 mb-2">
        @foreach($categories->prepend(null) as $name)
            <a class="btn rounded-pill text-nowrap {{ $name === $category ? 'btn-primary' : 'btn-light border' }}"
               href="{{ route('help.index', ['category' => $name]) }}">{{ $name ?? 'All' }}</a>
        @endforeach
    </nav>
    <div class="row g-4">
        @forelse($videos as $video)
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 overflow-hidden text-decoration-none text-dark shadow-sm rounded-4" href="{{ route('help.show', $video['id']) }}">
                    <div class="ratio ratio-16x9 bg-dark">
                        @if($video['thumbnail_url'])
                            <img class="object-fit-cover opacity-75" loading="lazy" src="{{ $video['thumbnail_url'] }}" alt="">
                        @endif
                        <div class="d-flex p-3">
                            <span class="badge bg-dark rounded-pill align-self-start">{{ $video['category'] }}</span>
                            <i class="fa-solid fa-play position-absolute top-50 start-50 translate-middle rounded-circle p-3 bg-white text-primary fs-4"></i>
                            <span class="badge bg-dark ms-auto align-self-end">{{ $video['duration'] }}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <h2 class="h5 fw-bold">{{ $video['title'] }}</h2>
                        <p class="mb-0 text-muted">{{ Str::limit($video['description'], 120) }}</p>
                    </div>
                </a>
            </div>
        @empty
            <p class="text-center text-muted py-5">No videos are available yet.</p>
        @endforelse
    </div>
</div>
@endsection
