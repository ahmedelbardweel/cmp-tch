<?php

namespace App\Support;

class SiteLink
{
    /** A page of this site as "/path", an outside page as its full address, or null when it is neither. */
    public static function clean(?string $url): ?string
    {
        $url = trim((string) $url);

        // "//host" and "/\host" open another site although they look like a page of this one
        if (preg_match('#^/(?![/\\\\])#', $url)) {
            return $url;
        }

        if (! preg_match('#^https?://#i', $url) || ! ($host = parse_url($url, PHP_URL_HOST))) {
            return null;
        }

        if (! in_array(strtolower($host), [request()->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)], true)) {
            return $url;
        }

        $path = '/'.ltrim((string) preg_replace('#^https?://[^/?\#]+#i', '', $url), '/\\');

        return $path;
    }
}
