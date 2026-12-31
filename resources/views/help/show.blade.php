@extends('layouts.app')
@section('title', $video['title'].' — Mali Setu')
@section('content')
<article class="container py-4" style="max-width:960px">
    <a class="text-primary text-decoration-none" href="{{ route('help.index') }}"><i class="fas fa-arrow-left"></i> All help videos</a>
    <div class="ratio ratio-16x9 bg-dark rounded-4 overflow-hidden my-4 shadow-sm">
        @if($video['youtube_id'])
            <iframe src="https://www.youtube-nocookie.com/embed/{{ $video['youtube_id'] }}" title="{{ $video['title'] }}" allowfullscreen></iframe>
        @else
            <video controls playsinline preload="metadata" src="{{ $video['video_url'] }}" @if($video['thumbnail_url']) poster="{{ $video['thumbnail_url'] }}" @endif></video>
        @endif
    </div>
    <div class="text-primary fw-bold">{{ $video['category'] }} · {{ $video['duration'] }}</div>
    <h1 class="h3 fw-bold my-3">{{ $video['title'] }}</h1>
    <p style="white-space:pre-line">{{ $video['description'] }}</p>
    <a href="{{ $video['video_url'] }}" target="_blank" rel="noopener">Open video in a new tab <i class="fas fa-arrow-up-right-from-square"></i></a>
</article>
@endsection
