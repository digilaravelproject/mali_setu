@extends('admin.layouts.app')
@section('title', 'Help videos')
@section('page-title', $video->exists ? 'Edit video' : 'Add video')
@section('content')
<form class="card p-4 mx-auto" style="max-width:850px" method="post" enctype="multipart/form-data"
      action="{{ $video->exists ? route('admin.videos.update', $video) : route('admin.videos.store') }}">
    @csrf
    @if($video->exists)
        @method('PUT')
    @endif
    @if($errors->any())
        <ul class="alert alert-danger ps-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    <div class="row g-3">
        <label class="col-12">Title
            <input class="form-control" name="title" value="{{ old('title', $video->title) }}" required maxlength="255">
        </label>
        <label class="col-md-8">Category
            <input class="form-control" name="category" list="categories" placeholder="Getting Started" value="{{ old('category', $video->category) }}" maxlength="80" required>
            <datalist id="categories">@foreach($categories as $category)<option value="{{ $category }}"></option>@endforeach</datalist>
        </label>
        <label class="col-md-4">Duration
            <input class="form-control" name="duration" placeholder="00:15 or 01:00:00" value="{{ old('duration', $video->duration) }}" required>
        </label>
        <label class="col-12">Description
            <textarea class="form-control" rows="4" name="description" required maxlength="10000">{{ old('description', $video->description) }}</textarea>
        </label>
        @foreach(['video' => 'source', 'thumbnail' => 'thumbnail'] as $field => $column)
            @php($uploaded = str_starts_with($video->$column ?? '', 'help-videos/'))
            <div class="col-12 border-top pt-3">
                <strong>{{ $field === 'video' ? 'Video' : 'Thumbnail (optional)' }}</strong>
                @if($uploaded)
                    <a href="{{ $video->mediaUrl($video->$column) }}" target="_blank" rel="noopener">View current file</a>
                @endif
            </div>
            <label class="col-md-7">HTTPS link
                <input class="form-control" type="url" name="{{ $field }}_url" value="{{ old($field.'_url', $uploaded ? '' : $video->$column) }}"
                       placeholder="{{ $field === 'video' ? 'YouTube or direct MP4 / WebM' : 'Image URL' }}">
            </label>
            <label class="col-md-5">Or upload {{ $field === 'video' ? 'MP4 / WebM' : 'JPG / PNG / WebP' }}
                <input class="form-control" type="file" name="{{ $field }}_file" accept="{{ $field === 'video' ? 'video/mp4,video/webm' : 'image/jpeg,image/png,image/webp' }}">
            </label>
        @endforeach
        <small class="text-muted">New uploads replace existing files or links. YouTube videos use their own thumbnail by default.</small>
        <div class="col-12 form-check form-switch ms-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" class="form-check-input" id="active" name="is_active" value="1" @checked(old('is_active', $video->is_active))>
            <label for="active">Active</label>
        </div>
        <div><button class="btn btn-primary">Save video</button> <a href="{{ route('admin.videos.index') }}" class="btn btn-light">Cancel</a></div>
    </div>
</form>
@endsection
