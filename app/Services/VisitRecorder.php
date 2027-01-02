<?php

namespace App\Services;

use App\Models\Role;
use App\Models\SiteVisit;
use App\Models\Subscription;
use App\Models\User;
use App\Support\SchemaReady;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Writes down who visits the site. The page says "someone is here" when it opens and, while it is used, every few
 * minutes (resources/js/utils/visits.js). What comes within half an hour of the last time belongs to the same visit.
 *
 * A person is an account, on any number of devices. Someone who never signed in is known by a cookie in the browser;
 * once an account signs in there, the visits before it and after it are counted for that account.
 */
class VisitRecorder
{
    public const COOKIE = 'cmptch_visitor';

    /** Days begin at midnight here */
    public const ZONE = 'Asia/Riyadh';

    /** Minutes without the person, after which the next time is a new visit */
    private const GAP = 30;

    /** The page speaks up at most this often, so the last time on record can be this old while the person was here */
    private const EVERY = 5;

    // Checks of the site by its makers say "headless" or "claude" in the name of their browser
    private const ROBOTS = '/bot|claude|crawl|spider|slurp|headless|lighthouse|pagespeed|preview|facebookexternalhit|whatsapp|curl|wget|python|monitor|uptime/i';

    public function record(Request $request, ?int $idle): void
    {
        // A browser that keeps no cookies would be a new person every time
        if (! $request->cookies->count() || ! $request->userAgent() || preg_match(self::ROBOTS, $request->userAgent())
            || ! SchemaReady::table('site_visits')) {
            return;
        }

        $user = $request->user();
        // The session has it too: the answer that carries the cookie is lost when the page is closed at once
        $visitor = $request->cookie(self::COOKIE) ?? $request->session()->get(self::COOKIE);

        if ($user && in_array($user->role?->slug, [Role::ADMIN, Role::CONTENT_MANAGER], true)) {
            // Those who run the site are not its visitors, signed in or not
            if (Str::isUuid($visitor)) {
                SiteVisit::where('visitor', $visitor)->whereNull('user_id')->delete();
            }
            $this->remember($request, 'staff');

            return;
        }
        if (! $user && $visitor === 'staff') {
            return;
        }

        $visitor = Str::isUuid($visitor) ? $visitor : (string) Str::uuid();
        $this->remember($request, $visitor);

        try {
            // Two tabs that open together are one visit
            Cache::lock('visit-'.($user?->id ?? $visitor), 10)->block(4, fn () => $this->write($user, $visitor, $idle));
        } catch (LockTimeoutException) {
            // The other tab has written it
        }
    }

    private function write(?User $user, string $visitor, ?int $idle): void
    {
        $owner = $user?->id ?? SiteVisit::where('visitor', $visitor)->whereNotNull('user_id')->latest('id')->value('user_id');
        if ($owner) {
            SiteVisit::where('visitor', $visitor)->whereNull('user_id')->update(['user_id' => $owner]);
        }

        $now = now();
        // Written down now: a subscription that ends or is cancelled later leaves this visit as it was
        $subscribed = $owner && SchemaReady::column('site_visits', 'subscribed')
            && Subscription::where('user_id', $owner)->where('status', Subscription::STATUS_ACTIVE)
                ->where('starts_at', '<=', $now)->where('ends_at', '>', $now)->exists() ? ['subscribed' => true] : [];
        $last = SiteVisit::query()
            ->when($owner, fn ($q) => $q->where('user_id', $owner), fn ($q) => $q->where('visitor', $visitor)->whereNull('user_id'))
            ->latest('last_seen_at')->latest('id')->first();
        $gap = $last ? $last->last_seen_at->diffInSeconds($now) : null;
        $here = $gap !== null && ($gap < self::GAP * 60
            || ($idle !== null && $idle < self::GAP * 60 && $gap < (self::GAP + self::EVERY + 1) * 60));

        if ($here) {
            $last->update(['last_seen_at' => $now, ...$subscribed]);

            return;
        }

        SiteVisit::create([
            'user_id' => $owner,
            'visitor' => $visitor,
            'day' => $now->copy()->setTimezone(self::ZONE)->toDateString(),
            'started_at' => $now,
            'last_seen_at' => $now,
            ...$subscribed,
        ]);
    }

    private function remember(Request $request, string $visitor): void
    {
        $request->session()->put(self::COOKIE, $visitor);
        // For a year after the last visit
        Cookie::queue(cookie(self::COOKIE, $visitor, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'));
    }
}
