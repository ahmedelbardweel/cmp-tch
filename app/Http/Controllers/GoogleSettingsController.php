<?php

namespace App\Http\Controllers;

use App\Models\GoogleSignIn;
use App\Services\ActivityLogger;
use App\Services\GoogleAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Where an admin types the keys of the Google sign-in and turns it on. */
class GoogleSettingsController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        if (! GoogleSignIn::installed()) {
            return redirect()->route('system.update');
        }
        $settings = GoogleSignIn::current();

        return Inertia::render('System/Google', [
            'settings' => [
                'client_id' => (string) $settings->client_id,
                'has_secret' => (bool) $settings->getRawOriginal('client_secret'),
                'is_active' => (bool) $settings->is_active,
            ],
            'callbackUrl' => GoogleAccount::callbackUrl(),
        ]);
    }

    public function update(Request $request, GoogleAccount $google): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() && GoogleSignIn::installed(), 403);
        $isAr = app()->getLocale() === 'ar';

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
            'client_id' => ['nullable', 'required_if_accepted:is_active', 'string', 'max:255', 'regex:/^[\w.\-]+\.apps\.googleusercontent\.com$/'],
            'client_secret' => ['nullable', 'string', 'max:255'],
        ], [
            'client_id.required_if_accepted' => $isAr ? 'اكتب المعرّف أولًا.' : 'Type the client ID first.',
            'client_id.regex' => $isAr ? 'المعرّف ينتهي بـ apps.googleusercontent.com. انسخه كاملًا.' : 'The client ID ends with apps.googleusercontent.com. Copy all of it.',
        ]);

        $settings = GoogleSignIn::current();
        // An empty secret means "keep the saved one"
        $secret = trim((string) ($data['client_secret'] ?? '')) ?: ($settings->getRawOriginal('client_secret') ? $settings->client_secret : null);

        if ($data['is_active']) {
            if (! $secret) {
                throw ValidationException::withMessages(['client_secret' => $isAr ? 'اكتب المفتاح السري أولًا.' : 'Type the client secret first.']);
            }
            if (! $google->knowsKeys($data['client_id'], $secret)) {
                throw ValidationException::withMessages(['client_secret' => $isAr ? 'جوجل لم تقبل المعرّف أو المفتاح. انسخهما من جديد.' : 'Google did not accept the ID or the secret. Copy them again.']);
            }
        }

        $settings->fill(['client_id' => $data['client_id'] ?? null, 'client_secret' => $secret, 'is_active' => $data['is_active']])->save();

        ActivityLogger::log(
            category: 'settings',
            action: 'google_sign_in.updated',
            description: 'Updated Google sign-in (active: '.($settings->is_active ? 'yes' : 'no').')',
            actor: $request->user(),
            request: $request,
        );

        return back()->with('success', $isAr ? 'تم الحفظ.' : 'Saved.');
    }
}
