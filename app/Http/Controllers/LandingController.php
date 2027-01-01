<?php

namespace App\Http\Controllers;

use App\Models\ContentType;
use App\Models\CourseStandard;
use App\Models\Curriculum;
use App\Models\LandingSetting;
use App\Models\ProfessionalCourse;
use App\Models\SubscriptionPlan;
use App\Models\TeacherReview;
use App\Services\ActivityLogger;
use App\Services\PrivateFileStorage;
use App\Services\SubjectBrowser;
use App\Support\SchemaReady;
use App\Support\SiteNav;
use App\Support\StoreSwitch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    /** The address of a video uploaded for the home page, as a pattern */
    private const UPLOADED_VIDEO = '/media/\d{4}/\d{2}/[0-9a-f-]{36}\.(mp4|webm)';

    public function __construct(
        private readonly PrivateFileStorage $files,
        private readonly SubjectBrowser $browser,
    ) {}

    public function show(): Response
    {
        // The page itself carries the visitor's language, session and CSRF token, so only its data is cached.
        $data = $this->data();

        return Inertia::render('Welcome', [
            ...array_intersect_key($data, array_flip(['landing', 'plans', 'reviews'])),
            ...Cache::remember('landing_home_lists', 60, fn () => $this->lists()),
            'license' => $data['license'],
            // Read again when a file is published, a minute later at most
            'subjects' => Cache::remember('landing_subjects', 60, fn () => $this->subjects()),
        ]);
    }

    public function plans(): Response|RedirectResponse
    {
        $data = $this->data();

        return $data['plans']
            ? Inertia::render('Landing/Plans', array_intersect_key($data, array_flip(['landing', 'plans'])))
            : redirect()->route('home');
    }

    public function licence(): Response|RedirectResponse
    {
        $data = $this->data();

        return $data['license']
            ? Inertia::render('Landing/Licence', ['landing' => $data['landing'], 'license' => $data['license'], 'hasPlans' => $data['plans'] !== []])
            : redirect()->route('home');
    }

    public function about(): Response|RedirectResponse
    {
        $landing = $this->data()['landing'];

        return ($landing['show_about'] ?? true) || ($landing['show_contact'] ?? true)
            ? Inertia::render('Landing/About', ['landing' => $landing])
            : redirect()->route('home');
    }

    /**
     * The subjects of this semester with their number of published files, for a visitor who asks whether theirs is here.
     *
     * @return list<array<string, mixed>>
     */
    private function subjects(): array
    {
        $year = $this->browser->currentYear();
        $semester = $year ? $this->browser->currentSemester($this->browser->semesters($year->id)) : null;
        if (! $semester) {
            return [];
        }
        $subjects = Curriculum::query()
            ->where('academic_year_id', $year->id)
            ->where('semester_id', $semester->id)
            ->with(['subject:id,name_ar,name_en', 'track:id,name_ar,name_en', 'grade:id,educational_stage_id,name_ar,name_en,sort_order', 'grade.stage:id,name_ar,name_en,sort_order'])
            ->get()
            ->filter(fn (Curriculum $row) => $row->grade && $row->subject)
            ->sortBy([fn ($a, $b) => [$a->grade->stage?->sort_order, $a->grade->sort_order, $a->grade_id, $a->subject->name_ar] <=> [$b->grade->stage?->sort_order, $b->grade->sort_order, $b->grade_id, $b->subject->name_ar]])
            ->values();
        $this->browser->countFiles($subjects, publishedOnly: true);

        $names = fn ($row) => $row?->only(['id', 'name_ar', 'name_en']);

        return $subjects->map(fn (Curriculum $row) => [
            'id' => $row->id,
            'grade' => $names($row->grade),
            'stage' => $names($row->grade->stage),
            'subject' => $names($row->subject),
            'track' => $names($row->track),
            'files_count' => $row->files_count,
        ])->all();
    }

    /**
     * The services of the library.
     *
     * @return array<string, mixed>
     */
    private function lists(): array
    {
        return [
            'services' => ContentType::ordered(activeOnly: true)
                ->map(fn (ContentType $type) => $type->only(['id', 'name_ar', 'name_en', 'category']))->all(),
        ];
    }

    /** What the public pages show, kept for a minute */
    private function data(): array
    {
        // Plain arrays only: the cache store refuses to restore model objects.
        return Cache::remember('landing_page_data', 60, function () {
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

            $landing = $settings->toArray();
            if (! StoreSwitch::isOpen()) {
                // A question about a store that is not there
                $landing['faqs'] = array_values(array_filter($landing['faqs'] ?? [], fn ($row) => ! str_contains($row['q_ar'] ?? '', 'المتجر')));
            }

            return [
                'landing' => $landing,
                'plans' => $plans,
                'reviews' => $reviews,
                'license' => $this->licenceCourse(),
            ];
        });
    }

    /** What the licence course really holds, or null while there is none */
    private function licenceCourse(): ?array
    {
        $course = ProfessionalCourse::licence();
        if (! $course) {
            return null;
        }
        $standards = CourseStandard::ready() ? $course->standards()->get() : collect();

        return [
            'cover_url' => $course->cover_url,
            'lessons' => $course->lessons()->count(),
            'standards' => $standards->count(),
            'free' => $course->is_free || $standards->contains('is_free', true),
        ];
    }

    public function edit(): Response
    {
        return Inertia::render('Landing/Edit', [
            'landing' => LandingSetting::current(),
            // False until the database is updated from the site
            'extraReady' => SchemaReady::column('landing_settings', 'home_extra'),
        ]);
    }

    /** Takes a home page video through the server, where the browser cannot send it straight to the storage */
    public function video(Request $request): JsonResponse
    {
        $request->validate(['video' => ['required', 'file', 'mimes:mp4,webm', 'max:512000']]);

        return response()->json(['url' => $this->files->publicUrl($this->files->store($request->file('video'), 'public-media', 'video'))]);
    }

    /** @return list<string> */
    private function uploadedVideos(LandingSetting $settings): array
    {
        $urls = array_column($settings->home_extra['videos'] ?? [], 'url');

        return array_values(array_filter($urls, fn ($url) => preg_match('~^'.self::UPLOADED_VIDEO.'\z~', (string) $url) === 1));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hero_badge_ar' => ['nullable', 'string', 'max:120'],
            'hero_badge_en' => ['nullable', 'string', 'max:120'],
            'hero_title_ar' => ['required', 'string', 'max:200'],
            'hero_title_en' => ['nullable', 'string', 'max:200'],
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
            'about_points.*.title_en' => ['nullable', 'string', 'max:120'],
            'about_points.*.desc_ar' => ['required', 'string', 'max:300'],
            'about_points.*.desc_en' => ['nullable', 'string', 'max:300'],

            'show_features' => ['required', 'boolean'],
            'features_title_ar' => ['nullable', 'string', 'max:160'],
            'features_title_en' => ['nullable', 'string', 'max:160'],
            'features_subtitle_ar' => ['nullable', 'string', 'max:255'],
            'features_subtitle_en' => ['nullable', 'string', 'max:255'],
            'features' => ['nullable', 'array'],
            'features.*.title_ar' => ['required', 'string', 'max:120'],
            'features.*.title_en' => ['nullable', 'string', 'max:120'],
            'features.*.desc_ar' => ['required', 'string', 'max:300'],
            'features.*.desc_en' => ['nullable', 'string', 'max:300'],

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
            'faqs.*.q_en' => ['nullable', 'string', 'max:200'],
            'faqs.*.a_ar' => ['required', 'string', 'max:500'],
            'faqs.*.a_en' => ['nullable', 'string', 'max:500'],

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

            'home_extra' => ['nullable', 'array:show_video,videos,show_app,app_title,app_text,app_google,app_apple'],
            'home_extra.show_video' => ['boolean'],
            'home_extra.videos' => ['array', 'max:8'],
            'home_extra.videos.*.title' => ['nullable', 'string', 'max:120'],
            'home_extra.videos.*.device' => ['nullable', 'in:all,phone,computer'],
            'home_extra.videos.*.url' => ['required', 'string', 'max:300', 'regex:~^https?://((www\.|m\.)?youtube\.com/(watch\?(.*&)?v=|shorts/|live/|embed/)|youtu\.be/)[\w-]{11}|^'.self::UPLOADED_VIDEO.'\z~'],
            'home_extra.show_app' => ['boolean'],
            'home_extra.app_title' => ['nullable', 'string', 'max:120'],
            'home_extra.app_text' => ['nullable', 'string', 'max:300'],
            'home_extra.app_google' => ['nullable', 'url:https', 'max:300'],
            'home_extra.app_apple' => ['nullable', 'url:https', 'max:300'],
        ], ['home_extra.videos.*.url.regex' => app()->getLocale() === 'ar' ? 'ضع رابط فيديو من يوتيوب أو ارفع ملف فيديو.' : 'Use the address of a YouTube video, or upload one.']);
        if (! SchemaReady::column('landing_settings', 'home_extra')) {
            unset($data['home_extra']);
        }

        $settings = LandingSetting::current();
        $videosBefore = $this->uploadedVideos($settings);

        if (! empty($data['r2_hero_video_key'])) {
            $data['hero_video_url'] = $this->files->publicUrl(
                $this->files->fromDirectUpload($data['r2_hero_video_key'], 'public-media', 'hero_video_file')
            );
        } elseif ($request->hasFile('hero_video_file')) {
            $data['hero_video_url'] = $this->files->publicUrl(
                $this->files->store($request->file('hero_video_file'), 'public-media', 'hero_video_file')
            );
        }

        $data['hero_title_en'] = ($data['hero_title_en'] ?? null) ?: $data['hero_title_ar'];
        unset($data['hero_video_file'], $data['r2_hero_video_key']);
        $settings->update($data);
        foreach (array_diff($videosBefore, $this->uploadedVideos($settings)) as $gone) {
            $this->files->deletePublic($gone);
        }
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
