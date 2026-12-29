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
use App\Support\SiteNav;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
