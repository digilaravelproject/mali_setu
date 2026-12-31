<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HelpVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VideoController extends Controller
{
    public function index()
    {
        return view('admin.videos.index', ['videos' => HelpVideo::orderByDesc('id')->paginate(20)]);
    }

    public function create()
    {
        return $this->edit(new HelpVideo(['is_active' => true]));
    }

    public function edit(HelpVideo $video)
    {
        $categories = HelpVideo::distinct()->orderBy('category')->pluck('category');

        return view('admin.videos.form', compact('video', 'categories'));
    }

    public function store(Request $request)
    {
        return $this->update($request, new HelpVideo());
    }

    public function update(Request $request, HelpVideo $video)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:10000',
            'category' => 'required|string|max:80|not_in:All,all',
            'duration' => ['required', 'regex:/^(?:\d{1,3}:)?[0-5]\d:[0-5]\d$/D'],
            'video_url' => 'nullable|url:https|max:2048',
            'video_file' => 'nullable|file|mimes:mp4,webm|max:102400',
            'thumbnail_url' => 'nullable|url:https|max:2048',
            'thumbnail_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'is_active' => 'nullable|boolean',
        ]);

        $video->fill(collect($data)->only(['title', 'description', 'category', 'duration'])->all());
        $video->is_active = $request->boolean('is_active');
        $old = $video->only('source', 'thumbnail');
        $video->source = $data['video_url'] ?? ($this->stored($video->source) ? $video->source : null);
        $video->thumbnail = $data['thumbnail_url'] ?? ($this->stored($video->thumbnail) ? $video->thumbnail : null);
        if (! $request->hasFile('video_file') && ! $this->stored($video->source)) {
            if (! $video->source || (! $video->youtubeId() && ! preg_match('/\.(mp4|webm)$/i', parse_url($video->source, PHP_URL_PATH) ?? ''))) {
                throw ValidationException::withMessages(['video_url' => 'Enter a YouTube or direct MP4/WebM link, or upload a video.']);
            }
        }

        $uploads = [];
        try {
            foreach (['source' => 'video_file', 'thumbnail' => 'thumbnail_file'] as $column => $field) {
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store('help-videos', 'public');
                    if (! $path) {
                        throw ValidationException::withMessages([$field => 'Upload failed. Please try again.']);
                    }
                    $uploads[] = $video->$column = $path;
                }
            }
            $video->saveOrFail();
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($uploads);
            throw $error;
        }

        $this->removeFiles(array_diff($old, $video->only('source', 'thumbnail')));

        return to_route('admin.videos.index')->with('success', 'Video saved.');
    }

    public function toggle(HelpVideo $video)
    {
        $video->update(['is_active' => ! $video->is_active]);

        return back()->with('success', 'Video status updated.');
    }

    public function destroy(HelpVideo $video)
    {
        $video->delete();
        $this->removeFiles($video->only('source', 'thumbnail'));

        return back()->with('success', 'Video deleted.');
    }

    private function stored(?string $path): bool
    {
        return str_starts_with($path ?? '', 'help-videos/');
    }

    private function removeFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if ($this->stored($path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
