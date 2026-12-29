<?php

namespace App\Http\Controllers;

use App\Models\AcademicTrack;
use App\Models\ContentType;
use App\Models\DifficultyLevel;
use App\Models\EducationalStage;
use App\Models\Grade;
use App\Models\QuestionType;
use App\Models\Subject;
use Database\Seeders\ServicesSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EducationalSettingsController extends Controller
{
    public function setup(): Response
    {
        return Inertia::render('Edu/Setup', [
            'stages' => EducationalStage::with('grades')->orderBy('sort_order')->get(),
            'tracks' => AcademicTrack::with('stage:id,name_ar,name_en')->orderBy('sort_order')->get(),
            'subjects' => Subject::latest()->get(),
            'contentTypes' => ContentType::ordered(),
            'missingServices' => ServicesSeeder::missing(),
            'questionTypes' => QuestionType::orderBy('id')->get(),
            'difficultyLevels' => DifficultyLevel::orderBy('sort_order')->get(),
        ]);
    }

    /** Adds what the site does not have from the owner's list of services */
    public function addServices(): RedirectResponse
    {
        $count = ServicesSeeder::missing();
        Cache::lock('add-services', 30)->get(fn () => DB::transaction(fn () => app(ServicesSeeder::class)->run()));

        return back()->with('success', app()->getLocale() === 'ar' ? "أُضيفت الخدمات الجاهزة، وعددها {$count}." : "{$count} services added.");
    }

    public function stagesAndGrades(): Response
    {
        return Inertia::render('Edu/StagesGrades', [
            'stages' => EducationalStage::with('grades')->orderBy('sort_order')->get(),
        ]);
    }

    public function storeStage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'has_tracks' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $added = EducationalStage::create([
            'name_ar' => $data['name_ar'],
            'name_en' => ($data['name_en'] ?? null) ?: null,
            'has_tracks' => (bool) ($data['has_tracks'] ?? false),
            'sort_order' => $data['sort_order'] ?? EducationalStage::max('sort_order') + 1,
        ]);

        return back()->with('added', $added->id)->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة المرحلة التعليمية.' : 'Educational stage added.');
    }

    public function destroyStage(EducationalStage $stage): RedirectResponse
    {
        $stage->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف المرحلة.' : 'Stage deleted.');
    }

    public function storeGrade(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'educational_stage_id' => ['required', 'exists:educational_stages,id'],
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $added = Grade::create([
            'educational_stage_id' => $data['educational_stage_id'],
            'name_ar' => $data['name_ar'],
            'name_en' => ($data['name_en'] ?? null) ?: null,
            'sort_order' => $data['sort_order'] ?? Grade::where('educational_stage_id', $data['educational_stage_id'])->max('sort_order') + 1,
        ]);

        return back()->with('added', $added->id)->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة الصف الدراسي.' : 'Grade added.');
    }

    public function destroyGrade(Grade $grade): RedirectResponse
    {
        $grade->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الصف.' : 'Grade deleted.');
    }

    public function tracks(): Response
    {
        return Inertia::render('Edu/Tracks', [
            'stages' => EducationalStage::orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
            'tracks' => AcademicTrack::with('stage:id,name_ar,name_en')->orderBy('sort_order')->get(),
        ]);
    }

    public function storeTrack(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'educational_stage_id' => ['nullable', 'exists:educational_stages,id'],
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $added = AcademicTrack::create([
            'educational_stage_id' => ($data['educational_stage_id'] ?? null) ?: null,
            'name_ar' => $data['name_ar'],
            'name_en' => ($data['name_en'] ?? null) ?: null,
            'sort_order' => $data['sort_order'] ?? AcademicTrack::max('sort_order') + 1,
        ]);

        return back()->with('added', $added->id)->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة المسار.' : 'Track added.');
    }

    public function destroyTrack(AcademicTrack $track): RedirectResponse
    {
        $track->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف المسار.' : 'Track deleted.');
    }

    public function subjects(): Response
    {
        return Inertia::render('Edu/Subjects', [
            'subjects' => Subject::latest()->get(),
        ]);
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30', 'unique:subjects,code'],
            'name_ar' => ['required', 'string', 'max:140'],
            'name_en' => ['nullable', 'string', 'max:140'],
        ]);

        $added = Subject::create([
            'code' => ($data['code'] ?? null) ? strtoupper(trim($data['code'])) : null,
            'name_ar' => $data['name_ar'],
            'name_en' => ($data['name_en'] ?? null) ?: null,
        ]);

        return back()->with('added', $added->id)->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة المادة الدراسية.' : 'Subject added.');
    }

    public function destroySubject(Subject $subject): RedirectResponse
    {
        $subject->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف المادة.' : 'Subject deleted.');
    }

    public function contentTypes(): Response
    {
        return Inertia::render('Edu/ContentTypes', [
            'contentTypes' => ContentType::ordered(),
            'questionTypes' => QuestionType::orderBy('id')->get(),
            'difficultyLevels' => DifficultyLevel::orderBy('sort_order')->get(),
        ]);
    }

    public function storeTaxonomy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:content_type,question_type,difficulty_level'],
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
        ]);

        $slug = (Str::slug(($data['name_en'] ?? null) ?: $data['name_ar']) ?: 'item').'-'.Str::lower(Str::random(4));

        $added = match ($data['kind']) {
            'content_type' => ContentType::create(['slug' => $slug, 'name_ar' => $data['name_ar'], 'name_en' => ($data['name_en'] ?? null) ?: null]),
            'question_type' => QuestionType::create(['slug' => $slug, 'name_ar' => $data['name_ar'], 'name_en' => ($data['name_en'] ?? null) ?: null]),
            'difficulty_level' => DifficultyLevel::create(['slug' => $slug, 'name_ar' => $data['name_ar'], 'name_en' => ($data['name_en'] ?? null) ?: null, 'sort_order' => DifficultyLevel::max('sort_order') + 1]),
        };

        return back()->with('added', $added->id)->with('success', app()->getLocale() === 'ar' ? 'تمت الإضافة بنجاح.' : 'Item added.');
    }

    public function destroyTaxonomy(string $kind, int $id): RedirectResponse
    {
        match ($kind) {
            'content_type' => ContentType::where('id', $id)->delete(),
            'question_type' => QuestionType::where('id', $id)->delete(),
            'difficulty_level' => DifficultyLevel::where('id', $id)->delete(),
            default => abort(404),
        };

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم الحذف بنجاح.' : 'Item deleted.');
    }
}
