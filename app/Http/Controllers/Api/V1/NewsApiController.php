<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NewsApiController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            NewsPost::with('author:id,name')
                ->where('is_published', true)
                ->orderByDesc('is_pinned')
                ->latest('published_at')
                ->paginate(12)
        );
    }

    public function show(string $slug): JsonResponse
    {
        $post = NewsPost::with('author:id,name')
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return response()->json(['post' => $post]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'excerpt_ar' => ['nullable', 'string', 'max:350'],
            'excerpt_en' => ['nullable', 'string', 'max:350'],
            'body_ar' => ['required', 'string'],
            'body_en' => ['nullable', 'string'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'is_published' => ['boolean'],
            'is_pinned' => ['boolean'],
        ]);

        $baseSlug = Str::slug($data['title_en'] ?: $data['title_ar']) ?: 'news';
        $isPublished = (bool) ($data['is_published'] ?? true);

        $post = NewsPost::create([
            ...$data,
            'slug' => $baseSlug.'-'.Str::lower(Str::random(5)),
            'author_id' => $request->user()->id,
            'is_published' => $isPublished,
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'published_at' => $isPublished ? now() : null,
        ]);

        return response()->json(['post' => $post], 201);
    }

    public function update(Request $request, NewsPost $newsPost): JsonResponse
    {
        $data = $request->validate([
            'title_ar' => ['sometimes', 'required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'excerpt_ar' => ['nullable', 'string', 'max:350'],
            'excerpt_en' => ['nullable', 'string', 'max:350'],
            'body_ar' => ['sometimes', 'required', 'string'],
            'body_en' => ['nullable', 'string'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'is_published' => ['boolean'],
            'is_pinned' => ['boolean'],
        ]);

        $newsPost->update($data);

        return response()->json(['post' => $newsPost->fresh()]);
    }

    public function destroy(NewsPost $newsPost): JsonResponse
    {
        $newsPost->delete();

        return response()->json(['message' => 'News article deleted.']);
    }
}
