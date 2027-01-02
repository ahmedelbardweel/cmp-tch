<?php

namespace App\Http\Controllers;

use App\Models\SiteVisit;
use App\Services\ActivityLogger;
use App\Services\VisitNumbers;
use App\Services\VisitRecorder;
use App\Support\SchemaReady;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as EmptyResponse;
use Inertia\Inertia;
use Inertia\Response;

class VisitController extends Controller
{
    /** The page says that someone is here */
    public function store(Request $request, VisitRecorder $recorder): EmptyResponse
    {
        $idle = $request->input('idle');
        $recorder->record($request, is_int($idle) && $idle >= 0 ? $idle : null);

        return response()->noContent();
    }

    /** Counting begins again, for the day the site opens to people. What was counted is gone for good. */
    public function reset(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() && SchemaReady::table('site_visits'), 403);
        $gone = SiteVisit::query()->delete();

        ActivityLogger::log(
            category: 'settings',
            action: 'visits.reset',
            description: "Started counting visits again and removed {$gone} visits",
            actor: $request->user(),
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar' ? 'بدأ العد من جديد.' : 'Counting has started again.');
    }

    public function index(Request $request, VisitNumbers $numbers): Response|RedirectResponse
    {
        if (! SchemaReady::table('site_visits')) {
            return to_route($request->user()->isAdmin() ? 'system.update' : 'dashboard');
        }

        $period = $request->query('period');
        // Without a choice, the days that the dashboard opens with
        $period = is_string($period) && isset(VisitNumbers::PERIODS[$period]) ? $period : 'today';

        return Inertia::render('Visits/Index', [
            'numbers' => $numbers->for($period),
            'accounts' => $numbers->accounts($period),
            'canReset' => $request->user()->isAdmin(),
        ]);
    }
}
