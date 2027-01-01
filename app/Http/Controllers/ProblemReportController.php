<?php

namespace App\Http\Controllers;

use App\Models\ProblemReport;
use App\Services\ActivityLogger;
use App\Services\ProblemReports;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProblemReportController extends Controller
{
    public function store(Request $request, ProblemReports $reports): RedirectResponse
    {
        abort_unless(ProblemReport::ready(), 404);

        $data = $request->validate([
            'kind' => ['required', Rule::in(ProblemReports::KINDS)],
            'id' => ['required', 'integer'],
            'curriculum_id' => ['nullable', 'integer'],
            'reason' => ['required', Rule::in(array_keys(ProblemReport::REASONS))],
            'message' => ['nullable', 'required_if:reason,other', 'string', 'max:2000'],
        ], [
            'reason.required' => $this->t('اختر نوع المشكلة.', 'Choose the kind of problem.'),
            'message.required_if' => $this->t('اكتب المشكلة بكلمات قليلة.', 'Write the problem in a few words.'),
        ]);

        // The name and the link are read here, never taken from the browser
        $place = $reports->place($request->user(), $data['kind'], (int) $data['id'], isset($data['curriculum_id']) ? (int) $data['curriculum_id'] : null);
        abort_if($place === null, 404);

        $report = ProblemReport::create([
            ...$place,
            'user_id' => $request->user()->id,
            'kind' => $data['kind'],
            'target_id' => $data['id'],
            'reason' => $data['reason'],
            'message' => trim((string) ($data['message'] ?? '')) ?: null,
            'status' => ProblemReport::STATUS_NEW,
        ]);
        $reports->tell($report);

        return back()->with('success', $this->t('وصلنا بلاغك، وسنراجع المشكلة. شكرًا لك.', 'We received your report and will look into it. Thank you.'));
    }

    public function index(Request $request): Response|RedirectResponse
    {
        if (! ProblemReport::ready()) {
            return to_route('dashboard');
        }

        $status = (string) $request->string('status');
        $status = in_array($status, [ProblemReport::STATUS_NEW, ProblemReport::STATUS_SOLVED], true) ? $status : 'all';
        $counts = ProblemReport::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Site/ProblemReports', [
            'reports' => ProblemReport::with('user:id,name,email,phone')
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->latest()->latest('id')->paginate(20)->withQueryString(),
            'counts' => [
                'all' => (int) $counts->sum(),
                'new' => (int) ($counts[ProblemReport::STATUS_NEW] ?? 0),
                'solved' => (int) ($counts[ProblemReport::STATUS_SOLVED] ?? 0),
            ],
            'status' => $status,
            'reasons' => ProblemReport::REASONS,
        ]);
    }

    public function update(Request $request, ProblemReport $problemReport): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in([ProblemReport::STATUS_NEW, ProblemReport::STATUS_SOLVED])]]);
        $problemReport->update($data);

        return back()->with('success', $data['status'] === ProblemReport::STATUS_SOLVED
            ? $this->t('تم تحديد البلاغ كمحلول.', 'Marked as solved.')
            : $this->t('عاد البلاغ إلى الجديدة.', 'Moved back to new.'));
    }

    public function destroy(Request $request, ProblemReport $problemReport): RedirectResponse
    {
        $problemReport->delete();
        ActivityLogger::log(category: 'site', action: 'problem.deleted', description: "Deleted problem report #{$problemReport->id}", actor: $request->user(), request: $request);

        return back()->with('success', $this->t('تم حذف البلاغ.', 'Report deleted.'));
    }

    private function t(string $ar, string $en): string
    {
        return app()->getLocale() === 'ar' ? $ar : $en;
    }
}
