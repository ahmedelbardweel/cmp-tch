<?php

namespace App\Support;

use App\Models\LandingSetting;
use Illuminate\Support\Facades\Cache;

/**
 * The store is open for everyone or hidden from everyone. Hidden: no page, link or search result leads to it and
 * nothing can be bought. What was bought before can still be downloaded, and admins still arrange the products.
 */
class StoreSwitch
{
    private const CACHE_KEY = 'store_open';

    /** False until the database is updated from the site; the store is open until then */
    public static function installed(): bool
    {
        return SchemaReady::column('landing_settings', 'show_store');
    }

    public static function isOpen(): bool
    {
        return (bool) Cache::remember(self::CACHE_KEY, 300, fn () => (int) (LandingSetting::query()->first()?->show_store ?? true));
    }

    public static function set(bool $open): void
    {
        LandingSetting::current()->forceFill(['show_store' => $open])->save();

        // The public pages are kept for a minute; this change shows at once
        foreach ([self::CACHE_KEY, SiteNav::CACHE_KEY, 'landing_page_data', 'landing_home_lists'] as $key) {
            Cache::forget($key);
        }
    }
}
