<?php

namespace App\Http\Controllers;

use App\Models\HelpVideo;
use Illuminate\Http\Request;

class HelpVideoController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['category' => 'nullable|string|max:80']);
        $category = $request->input('category');
        $categories = HelpVideo::published()->distinct()->orderBy('category')->pluck('category');
        $videos = HelpVideo::published()
            ->when($request->filled('category'), fn ($query) => $query->where('category', $category))
            ->orderByDesc('id')->get()->map->details();

        if ($request->is('api/*')) {
            return response()->json([
                'success' => true, 'total' => $videos->count(),
                'categories' => $categories, 'data' => $videos,
            ]);
        }

        return view('help.index', compact('categories', 'category', 'videos'));
    }

    public function show(Request $request, string $id)
    {
        $video = HelpVideo::published()->find($id)?->details();
        if ($request->is('api/*')) {
            return $video
                ? response()->json(['success' => true, 'data' => $video])
                : response()->json(['success' => false, 'message' => 'Video not found.'], 404);
        }

        abort_unless($video, 404);

        return view('help.show', compact('video'));
    }
}
