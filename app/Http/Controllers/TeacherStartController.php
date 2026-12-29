<?php

namespace App\Http\Controllers;

use App\Models\EducationalStage;
use App\Models\Role;
use App\Models\User;
use App\Services\SubjectBrowser;
use App\Services\TeacherSubjectList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Three short steps on a teacher's first sign-in: subjects, photo, and what is ready to download. */
class TeacherStartController extends Controller
{
    public function __construct(
        private readonly SubjectBrowser $browser,
        private readonly TeacherSubjectList $subjects,
    ) {}

    public function show(Request $request): Response
    {
        $this->teacherOnly($request);

        return Inertia::render('Start', [
            'stages' => EducationalStage::with('grades:id,educational_stage_id,name_ar,name_en')->orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
            'available' => $this->browser->availableSubjects(),
            'subjects' => $this->cards($request->user()),
        ]);
    }

    /** Finished or skipped: the steps do not open by themselves again */
    public function finish(Request $request): RedirectResponse
    {
        $this->teacherOnly($request);
        $user = $request->user();
        $user->markSeen(User::START);

        if ($request->input('to') === 'plans') {
            return to_route('subscriptions.index');
        }
        if ($request->input('to') !== 'files') {
            return to_route('dashboard');
        }

        // One subject opens on its files at once
        $ready = $this->cards($user)->filter(fn ($row) => $row['files_count'] > 0);

        return to_route('library.index', $ready->count() === 1 ? ['curriculum_id' => $ready->first()['curriculum_id']] : []);
    }

    private function cards(User $user)
    {
        $year = $this->browser->currentYear();
        $semester = $year ? $this->browser->currentSemester($this->browser->semesters($year->id)) : null;

        return $this->subjects->cards($user, $year?->id, $semester?->id);
    }

    private function teacherOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole(Role::TEACHER), 403);
    }
}
