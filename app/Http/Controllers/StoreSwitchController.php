<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Support\StoreSwitch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Where an admin opens the store or hides it from everyone. */
class StoreSwitchController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        return StoreSwitch::installed()
            ? Inertia::render('System/Store')
            : redirect()->route('system.update');
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() && StoreSwitch::installed(), 403);
        $open = $request->validate(['open' => ['required', 'boolean']])['open'];

        StoreSwitch::set((bool) $open);
        ActivityLogger::log(
            category: 'settings',
            action: $open ? 'store.opened' : 'store.hidden',
            description: $open ? 'Opened the store' : 'Hid the store from everyone',
            actor: $request->user(),
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? ($open ? 'المتجر مفعّل الآن ويظهر للجميع.' : 'تم إخفاء المتجر عن الجميع.')
            : ($open ? 'The store is open to everyone.' : 'The store is hidden from everyone.'));
    }
}
