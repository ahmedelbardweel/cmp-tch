<?php

namespace App\Support;

use App\Models\LandingSetting;
use App\Models\SubscriptionPlan;
use App\Models\TeacherReview;
use Illuminate\Support\Facades\Cache;

/** What the bar at the top of every public page links to, following the landing page settings. */
class SiteNav
{
    public const CACHE_KEY = 'site_nav';

    /** @return array{sections: list<string>, blog_url: ?string, login_url: ?string} */
    public static function get(): array
    {
        return Cache::remember(self::CACHE_KEY, 60, function () {
            $landing = LandingSetting::current();

            return [
                'sections' => array_keys(array_filter([
                    'pricing' => $landing->show_pricing && SubscriptionPlan::where('is_active', true)->exists(),
                    'about' => $landing->show_about ?? true,
                    'reviews' => ($landing->show_reviews ?? true) && TeacherReview::where('status', TeacherReview::STATUS_APPROVED)->exists(),
                    'faq' => $landing->show_faq && ! empty($landing->faqs),
                    'contact' => $landing->show_contact ?? true,
                ])),
                'blog_url' => $landing->blog_url,
                'login_url' => $landing->login_url,
            ];
        });
    }
}
