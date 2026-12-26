<?php

namespace App\Http\Controllers;

use App\Models\NewsPost;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    public function publicIndex(Request $request): Response
    {
        $query = NewsPost::query()
            ->with('author:id,name')
            ->where('is_published', true);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title_ar', 'like', "%{$search}%")
                    ->orWhere('title_en', 'like', "%{$search}%")
                    ->orWhere('body_ar', 'like', "%{$search}%");
            });
        }

        return Inertia::render('News/PublicIndex', [
            'posts' => $query
                ->orderByDesc('is_pinned')
                ->latest('published_at')
                ->latest('id')
                ->paginate(9)
                ->withQueryString(),
            'filters' => $request->only(['search']),
        ]);
    }

    public function publicShow(string $slug): Response
    {
        $post = NewsPost::with('author:id,name')
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return Inertia::render('News/PublicShow', [
            'post' => $post,
        ]);
    }

    public function manage(Request $request): Response
    {
        $query = NewsPost::query()->with('author:id,name');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title_ar', 'like', "%{$search}%")
                    ->orWhere('title_en', 'like', "%{$search}%");
            });
        }

        return Inertia::render('News/Manage', [
            'posts' => $query->orderByDesc('is_pinned')->latest()->paginate(12)->withQueryString(),
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'excerpt_ar' => ['nullable', 'string', 'max:350'],
            'excerpt_en' => ['nullable', 'string', 'max:350'],
            'body_ar' => ['required', 'string'],
            'body_en' => ['nullable', 'string'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'is_published' => ['boolean'],
            'is_pinned' => ['boolean'],
        ]);

        $imageUrl = $data['image_url'] ?? null;
        if ($request->hasFile('image_file')) {
            $dir = public_path('images/news');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $ext = $request->file('image_file')->getClientOriginalExtension() ?: 'jpg';
            $filename = 'news-'.time().'-'.Str::lower(Str::random(5)).'.'.$ext;
            $request->file('image_file')->move($dir, $filename);
            $imageUrl = '/images/news/'.$filename;
        }

        $baseSlug = Str::slug($data['title_en'] ?: $data['title_ar']) ?: 'news';
        $slug = $baseSlug.'-'.Str::lower(Str::random(5));
        $isPublished = (bool) ($data['is_published'] ?? true);

        $post = NewsPost::create([
            'slug' => $slug,
            'author_id' => $request->user()->id,
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'excerpt_ar' => ($data['excerpt_ar'] ?? null) ?: null,
            'excerpt_en' => ($data['excerpt_en'] ?? null) ?: null,
            'body_ar' => $data['body_ar'],
            'body_en' => ($data['body_en'] ?? null) ?: null,
            'image_url' => $imageUrl,
            'is_published' => $isPublished,
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'published_at' => $isPublished ? now() : null,
        ]);

        ActivityLogger::log('news', 'news.created', "Published news: {$post->title_ar}", $request->user(), $post, [], $request);
        Cache::forget('landing_page_data');

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم نشر الخبر بنجاح.' : 'News article created successfully.');
    }

    public function update(Request $request, NewsPost $newsPost): RedirectResponse
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'excerpt_ar' => ['nullable', 'string', 'max:350'],
            'excerpt_en' => ['nullable', 'string', 'max:350'],
            'body_ar' => ['required', 'string'],
            'body_en' => ['nullable', 'string'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'is_published' => ['boolean'],
            'is_pinned' => ['boolean'],
        ]);

        $imageUrl = $data['image_url'] ?? $newsPost->image_url;
        if ($request->hasFile('image_file')) {
            $dir = public_path('images/news');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $ext = $request->file('image_file')->getClientOriginalExtension() ?: 'jpg';
            $filename = 'news-'.time().'-'.Str::lower(Str::random(5)).'.'.$ext;
            $request->file('image_file')->move($dir, $filename);
            $imageUrl = '/images/news/'.$filename;
        }

        $isPublished = (bool) ($data['is_published'] ?? $newsPost->is_published);

        $newsPost->update([
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'excerpt_ar' => ($data['excerpt_ar'] ?? null) ?: null,
            'excerpt_en' => ($data['excerpt_en'] ?? null) ?: null,
            'body_ar' => $data['body_ar'],
            'body_en' => ($data['body_en'] ?? null) ?: null,
            'image_url' => $imageUrl,
            'is_published' => $isPublished,
            'is_pinned' => (bool) ($data['is_pinned'] ?? $newsPost->is_pinned),
            'published_at' => $isPublished ? ($newsPost->published_at ?? now()) : null,
        ]);

        ActivityLogger::log('news', 'news.updated', "Updated news: {$newsPost->title_ar}", $request->user(), $newsPost, [], $request);
        Cache::forget('landing_page_data');

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث الخبر بنجاح.' : 'News article updated.');
    }

    public function togglePublish(Request $request, NewsPost $newsPost): RedirectResponse
    {
        $next = ! $newsPost->is_published;
        $newsPost->update([
            'is_published' => $next,
            'published_at' => $next ? ($newsPost->published_at ?? now()) : null,
        ]);
        Cache::forget('landing_page_data');

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث حالة النشر.' : 'Publish status updated.');
    }

    public function togglePin(Request $request, NewsPost $newsPost): RedirectResponse
    {
        $newsPost->update(['is_pinned' => ! $newsPost->is_pinned]);
        Cache::forget('landing_page_data');

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث التثبيت.' : 'Pin status updated.');
    }

    public function destroy(Request $request, NewsPost $newsPost): RedirectResponse
    {
        $title = $newsPost->title_ar;
        $newsPost->delete();
        Cache::forget('landing_page_data');

        ActivityLogger::log('news', 'news.deleted', "Deleted news: {$title}", $request->user(), null, ['title' => $title], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الخبر.' : 'News article deleted.');
    }
}
