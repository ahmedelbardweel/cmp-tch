<?php

namespace App\Services;

use App\Models\GoogleSignIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/** Talks to Google: sends the person there, and asks who came back. */
class GoogleAccount
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SESSION = 'google.request';

    public static function callbackUrl(): string
    {
        return route('google.callback');
    }

    /** The Google page that asks the person which account to use */
    public function redirectUrl(GoogleSignIn $settings, Request $request): string
    {
        $state = Str::random(40);
        $verifier = Str::random(64);
        $request->session()->put(self::SESSION, compact('state', 'verifier'));

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $settings->client_id,
            'redirect_uri' => self::callbackUrl(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ]);
    }

    /**
     * Who came back from Google, or null when it is not an answer to our own request, or Google did not confirm it.
     *
     * @return array{id: string, email: string, name: string}|null
     */
    public function person(GoogleSignIn $settings, Request $request): ?array
    {
        $sent = $request->session()->pull(self::SESSION);
        $state = $request->query('state');
        $code = $request->query('code');
        if (! is_array($sent) || ! is_string($state) || ! is_string($code) || ! hash_equals($sent['state'], $state)) {
            return null;
        }

        try {
            $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
                'client_id' => $settings->client_id,
                'client_secret' => $settings->client_secret,
                'code' => $code,
                'code_verifier' => $sent['verifier'],
                'grant_type' => 'authorization_code',
                'redirect_uri' => self::callbackUrl(),
            ])->throw()->json('access_token');

            $person = Http::withToken($token)->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        // An address Google has not confirmed could belong to somebody else
        if (empty($person['sub']) || empty($person['email']) || ($person['email_verified'] ?? false) !== true) {
            return null;
        }

        return ['id' => (string) $person['sub'], 'email' => strtolower(trim($person['email'])), 'name' => mb_substr(trim((string) ($person['name'] ?? '')), 0, 255)];
    }

    /** Whether Google knows these keys. Unknown (no connection) counts as yes, so saving is never blocked by it. */
    public function knowsKeys(string $clientId, string $clientSecret): bool
    {
        try {
            $error = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'code' => 'check',
                'grant_type' => 'authorization_code',
                'redirect_uri' => self::callbackUrl(),
            ])->json('error');
        } catch (Throwable) {
            return true;
        }

        return $error !== 'invalid_client';
    }
}
