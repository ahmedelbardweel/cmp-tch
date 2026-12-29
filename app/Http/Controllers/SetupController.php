<?php

namespace App\Http\Controllers;

use App\Models\AcademicTrack;
use App\Models\AcademicYear;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\EducationalStage;
use App\Models\LandingSetting;
use App\Models\Subject;
use App\Services\ActivityLogger;
use App\Services\DatabaseUpdater;
use App\Support\SiteNav;
use Database\Seeders\FullSeeder;
use Database\Seeders\ServicesSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The steps an admin goes through on the first sign-in: the lists the whole site is built on.
 * Adding and deleting use the same addresses as the settings pages.
 */
class SetupController extends Controller
{
    private const CONTACT = ['contact_email', 'contact_phone', 'contact_whatsapp', 'contact_location_ar'];

    public function show(Request $request): Response
    {
        $this->adminOnly($request);

        // What already has subjects or files is not offered for deletion here
        $used = fn (string $column) => Curriculum::distinct()->pluck($column)
            ->merge(ContentItem::distinct()->pluck($column))
            ->filter()->unique()->values();

        return Inertia::render('Setup', [
            'stages' => EducationalStage::with('grades:id,educational_stage_id,name_ar,name_en')->orderBy('sort_order')->get(['id', 'name_ar', 'name_en', 'has_tracks']),
            'tracks' => AcademicTrack::orderBy('sort_order')->get(['id', 'educational_stage_id', 'name_ar', 'name_en']),
            'subjects' => Subject::orderBy('id')->get(['id', 'name_ar', 'name_en']),
            'years' => AcademicYear::with('semesters')->latest('id')->get(),
            'contentTypes' => ContentType::ordered(),
            'contact' => LandingSetting::current()->only(self::CONTACT),
            'missingServices' => ServicesSeeder::missing(),
            'canFill' => FullSeeder::canRun(),
            'used' => [
                'grades' => $used('grade_id'),
                'tracks' => $used('academic_track_id'),
                'subjects' => $used('subject_id'),
                'types' => ContentItem::distinct()->pluck('content_type_id')->filter()->values(),
            ],
        ]);
    }

    public function contact(Request $request): RedirectResponse
    {
        $this->adminOnly($request);
        LandingSetting::current()->update($request->validate([
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'contact_whatsapp' => ['nullable', 'string', 'max:60'],
            'contact_location_ar' => ['nullable', 'string', 'max:200'],
        ]));
        Cache::forget('landing_page_data');
        Cache::forget(SiteNav::CACHE_KEY);

        return back();
    }

    /** Fills an empty site with every subject, content, plans, courses and the store, only while there are no subjects */
    public function fill(Request $request, DatabaseUpdater $updater): RedirectResponse
    {
        $this->adminOnly($request);
        if ($updater->pending()) {
            return to_route('system.update');
        }

        @set_time_limit(280);
        $isAr = app()->getLocale() === 'ar';
        // Pressed twice, it is added once
        $added = Cache::lock('site-fill', 300)->get(fn () => FullSeeder::canRun()
            && DB::transaction(function () {
                app(FullSeeder::class)->setContainer(app())->run();

                return true;
            }));
        if (! $added) {
            return to_route('content.index')->with('error', $isAr ? 'في الموقع مواد أو محتوى، فلم يُضف شيء.' : 'The site already has subjects or content, so nothing was added.');
        }

        foreach (['landing_page_data', SiteNav::CACHE_KEY] as $key) {
            Cache::forget($key);
        }
        $request->user()->markSeen('setup');
        ActivityLogger::log(category: 'settings', action: 'site.filled', description: 'Filled the site', actor: $request->user(), request: $request);

        return to_route('content.index')->with('success', $isAr
            ? 'اكتمل ملء الموقع. افتح «المهارات الرقمية» للأول المتوسط لترى محتوى في كل خدمة.'
            : 'The site is filled. Open Digital Skills in Grade 7 to see content in every service.');
    }

    /** Finished or skipped: the steps do not open by themselves again */
    public function finish(Request $request): RedirectResponse
    {
        $this->adminOnly($request);
        $request->user()->markSeen('setup');

        return to_route('dashboard');
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403);
    }
}
