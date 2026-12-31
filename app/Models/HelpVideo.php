<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HelpVideo extends Model
{
    protected $fillable = ['title', 'category', 'description', 'duration', 'source', 'thumbnail', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function youtubeId(): ?string
    {
        $host = strtolower(parse_url($this->source, PHP_URL_HOST) ?? '');
        $path = parse_url($this->source, PHP_URL_PATH);
        if ($host === 'youtu.be') {
            $id = trim($path ?? '', '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            parse_str(parse_url($this->source, PHP_URL_QUERY) ?? '', $params);
            $id = $path === '/watch' ? ($params['v'] ?? '') : preg_replace('~^/(shorts|embed)/~', '', $path ?? '');
        } else {
            return null;
        }

        return is_string($id) && preg_match('/^[\w-]{11}$/D', $id) ? $id : null;
    }

    public function mediaUrl(?string $path): ?string
    {
        if ($path && str_starts_with($path, 'help-videos/')) {
            if (app()->isLocal() && in_array(request()->getHost(), ['localhost', '127.0.0.1', '[::1]'], true)) {
                return request()->getUriForPath('/storage/'.$path);
            }

            return url(Storage::disk('public')->url($path));
        }

        return $path;
    }

    public function details(): array
    {
        $id = $this->youtubeId();

        return $this->only('id', 'title', 'category', 'description', 'duration') + [
            'video_url' => $this->mediaUrl($this->source),
            'youtube_id' => $id,
            'thumbnail_url' => $this->mediaUrl($this->thumbnail) ?? ($id ? "https://i.ytimg.com/vi/{$id}/hqdefault.jpg" : null),
        ];
    }
}
