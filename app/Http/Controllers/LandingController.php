<?php

namespace App\Http\Controllers;

use App\Models\LandingSetting;
use App\Models\NewsPost;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\TeacherReview;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\ActivityLogger;
use App\Services\PrivateFileStorage;
use App\Support\SiteNav;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    public function __construct(private readonly PrivateFileStorage $files) {}

    public function show(): Response
    {
        // Plain arrays only: the cache store refuses to restore model objects.
        $payload = Cache::remember('landing_page_data', 60, function () {
            $settings = LandingSetting::current();

            $plans = $settings->show_pricing
                ? SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->orderBy('price')->get()->toArray()
                : [];

            $showReviews = (bool) ($settings->show_reviews ?? true);
            $reviews = $showReviews
                ? TeacherReview::where('status', TeacherReview::STATUS_APPROVED)
                    ->latest('approved_at')
                    ->limit(9)
                    ->get(['id', 'author_name', 'author_title', 'rating', 'content', 'approved_at'])
                    ->toArray()
                : [];

            $approvedCount = TeacherReview::where('status', TeacherReview::STATUS_APPROVED)->count();
            $averageRating = $approvedCount > 0
                ? round((float) TeacherReview::where('status', TeacherReview::STATUS_APPROVED)->avg('rating'), 1)
                : 0;

            $news = NewsPost::query()
                ->with('author:id,name')
                ->where('is_published', true)
                ->orderByDesc('is_pinned')
                ->latest('published_at')
                ->latest('id')
                ->limit(3)
                ->get(['id', 'author_id', 'slug', 'title_ar', 'title_en', 'excerpt_ar', 'excerpt_en', 'image_url', 'is_pinned', 'published_at'])
                ->toArray();

            return [
                'landing' => $settings->toArray(),
                'plans' => $plans,
                'reviews' => $reviews,
                'news' => $news,
                'reviewsSummary' => [
                    'count' => $approvedCount,
                    'average' => $averageRating,
                ],
                'stats' => [
                    'users' => User::where('is_active', true)->count(),
                    'plans' => SubscriptionPlan::where('is_active', true)->count(),
                    'subscriptions' => Subscription::where('status', Subscription::STATUS_ACTIVE)->count(),
                    'devices' => UserDevice::where('status', UserDevice::STATUS_APPROVED)->count(),
                ],
            ];
        });

        // The page itself carries the visitor's language, session and CSRF token, so only its data is cached.
        return Inertia::render('Welcome', $payload);
    }

    public function edit(): Response
    {
        return Inertia::render('Landing/Edit', [
            'landing' => LandingSetting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hero_badge_ar' => ['nullable', 'string', 'max:120'],
            'hero_badge_en' => ['nullable', 'string', 'max:120'],
            'hero_title_ar' => ['required', 'string', 'max:200'],
            'hero_title_en' => ['required', 'string', 'max:200'],
            'hero_subtitle_ar' => ['nullable', 'string', 'max:1000'],
            'hero_subtitle_en' => ['nullable', 'string', 'max:1000'],
            'hero_cta_primary_ar' => ['nullable', 'string', 'max:80'],
            'hero_cta_primary_en' => ['nullable', 'string', 'max:80'],
            'hero_cta_secondary_ar' => ['nullable', 'string', 'max:80'],
            'hero_cta_secondary_en' => ['nullable', 'string', 'max:80'],
            'hero_video_url' => ['nullable', 'string', 'max:500'],
            'hero_video_file' => ['nullable', 'file', 'mimes:mp4,webm', 'max:25600'],
            'r2_hero_video_key' => ['nullable', 'string', 'max:500'],

            'show_about' => ['required', 'boolean'],
            'about_badge_ar' => ['nullable', 'string', 'max:120'],
            'about_badge_en' => ['nullable', 'string', 'max:120'],
            'about_title_ar' => ['nullable', 'string', 'max:200'],
            'about_title_en' => ['nullable', 'string', 'max:200'],
            'about_body_ar' => ['nullable', 'string', 'max:2000'],
            'about_body_en' => ['nullable', 'string', 'max:2000'],
            'about_points' => ['nullable', 'array'],
            'about_points.*.title_ar' => ['required', 'string', 'max:120'],
            'about_points.*.title_en' => ['required', 'string', 'max:120'],
            'about_points.*.desc_ar' => ['required', 'string', 'max:300'],
            'about_points.*.desc_en' => ['required', 'string', 'max:300'],

            'show_features' => ['required', 'boolean'],
            'features_title_ar' => ['nullable', 'string', 'max:160'],
            'features_title_en' => ['nullable', 'string', 'max:160'],
            'features_subtitle_ar' => ['nullable', 'string', 'max:255'],
            'features_subtitle_en' => ['nullable', 'string', 'max:255'],
            'features' => ['nullable', 'array'],
            'features.*.title_ar' => ['required', 'string', 'max:120'],
            'features.*.title_en' => ['required', 'string', 'max:120'],
            'features.*.desc_ar' => ['required', 'string', 'max:300'],
            'features.*.desc_en' => ['required', 'string', 'max:300'],

            'show_pricing' => ['required', 'boolean'],
            'pricing_title_ar' => ['nullable', 'string', 'max:160'],
            'pricing_title_en' => ['nullable', 'string', 'max:160'],
            'pricing_subtitle_ar' => ['nullable', 'string', 'max:255'],
            'pricing_subtitle_en' => ['nullable', 'string', 'max:255'],

            'show_faq' => ['required', 'boolean'],
            'faq_title_ar' => ['nullable', 'string', 'max:160'],
            'faq_title_en' => ['nullable', 'string', 'max:160'],
            'faqs' => ['nullable', 'array'],
            'faqs.*.q_ar' => ['required', 'string', 'max:200'],
            'faqs.*.q_en' => ['required', 'string', 'max:200'],
            'faqs.*.a_ar' => ['required', 'string', 'max:500'],
            'faqs.*.a_en' => ['required', 'string', 'max:500'],

            'show_cta' => ['required', 'boolean'],
            'cta_title_ar' => ['nullable', 'string', 'max:180'],
            'cta_title_en' => ['nullable', 'string', 'max:180'],
            'cta_subtitle_ar' => ['nullable', 'string', 'max:255'],
            'cta_subtitle_en' => ['nullable', 'string', 'max:255'],

            'show_contact' => ['required', 'boolean'],
            'contact_badge_ar' => ['nullable', 'string', 'max:120'],
            'contact_badge_en' => ['nullable', 'string', 'max:120'],
            'contact_title_ar' => ['nullable', 'string', 'max:200'],
            'contact_title_en' => ['nullable', 'string', 'max:200'],
            'contact_subtitle_ar' => ['nullable', 'string', 'max:255'],
            'contact_subtitle_en' => ['nullable', 'string', 'max:255'],
            'contact_location_ar' => ['nullable', 'string', 'max:200'],
            'contact_location_en' => ['nullable', 'string', 'max:200'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'contact_whatsapp' => ['nullable', 'string', 'max:60'],

            'social_whatsapp' => ['nullable', 'string', 'max:500'],
            'social_twitter' => ['nullable', 'string', 'max:500'],
            'social_instagram' => ['nullable', 'string', 'max:500'],
            'social_youtube' => ['nullable', 'string', 'max:500'],
            'social_telegram' => ['nullable', 'string', 'max:500'],
            'social_tiktok' => ['nullable', 'string', 'max:500'],

            'blog_url' => ['nullable', 'string', 'max:500'],
            'login_url' => ['nullable', 'string', 'max:500'],
            'footer_text_ar' => ['nullable', 'string', 'max:255'],
            'footer_text_en' => ['nullable', 'string', 'max:255'],
        ]);

        $settings = LandingSetting::current();

        if (! empty($data['r2_hero_video_key'])) {
            $data['hero_video_url'] = $this->files->publicUrl(
                $this->files->fromDirectUpload($data['r2_hero_video_key'], 'public-media', 'hero_video_file')
            );
        } elseif ($request->hasFile('hero_video_file')) {
            $data['hero_video_url'] = $this->files->publicUrl(
                $this->files->store($request->file('hero_video_file'), 'public-media', 'hero_video_file')
            );
        }

        unset($data['hero_video_file'], $data['r2_hero_video_key']);
        $settings->update($data);
        Cache::forget('landing_page_data');
        Cache::forget(SiteNav::CACHE_KEY);

        ActivityLogger::log(
            category: 'settings',
            action: 'landing.updated',
            description: 'Updated Landing Page content & visibility settings',
            actor: $request->user(),
            target: $settings,
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم حفظ إعدادات الصفحة الرئيسية بنجاح.'
            : 'Landing page settings saved successfully.');
    }
}
