<?php

namespace App\Http\Controllers;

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

    public function index(Request $request, VisitNumbers $numbers): Response|RedirectResponse
    {
        if (! SchemaReady::table('site_visits')) {
            return to_route($request->user()->isAdmin() ? 'system.update' : 'dashboard');
        }

        $period = $request->query('period');
        $period = is_string($period) && isset(VisitNumbers::PERIODS[$period]) ? $period : 'today';

        return Inertia::render('Visits/Index', [
            'numbers' => $numbers->for($period),
            'accounts' => $numbers->accounts($period),
        ]);
    }
}
