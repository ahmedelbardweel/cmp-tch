<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\ContentReset;
use App\Services\DatabaseUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Admins only: not a permission that can be handed to another role. */
class DatabaseUpdateController extends Controller
{
    public function __construct(private readonly DatabaseUpdater $updater) {}

    public function index(Request $request, ContentReset $reset): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $pending = $this->updater->pending();

        return Inertia::render('System/Update', [
            'pending' => $pending,
            'canReset' => ! $pending && ! $reset->isDone(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $count = count($this->updater->pending());
        $problem = $this->updater->run();
        $isAr = app()->getLocale() === 'ar';

        if ($problem !== null) {
            return back()->with('error', ($isAr ? 'لم يكتمل التحديث: ' : 'The update did not finish: ').$problem);
        }

        if ($count) {
            ActivityLogger::log(
                category: 'settings',
                action: 'system.updated',
                description: "Applied {$count} database updates",
                actor: $request->user(),
                request: $request,
            );
        }

        return back()->with('success', $isAr ? 'اكتمل التحديث. الموقع جاهز.' : 'Update finished. The site is ready.');
    }
}
