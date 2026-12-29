<?php

namespace App\Support;

/** Turns what someone typed into a LIKE pattern that forgives small spelling differences */
class Words
{
    /**
     * A last ة or ه, and a last ى or ي, match each other, and other words may stand between the typed ones.
     * The forms of alef are already equal for MySQL.
     */
    public static function like(string $words): string
    {
        $words = preg_replace(['/[%_\\\\]/u', '/[ةهىي](?=\s|$)/u'], '_', trim($words));

        return '%'.preg_replace('/\s+/u', '%', $words).'%';
    }

    /** @return list<string> */
    public static function split(string $words): array
    {
        return array_slice(preg_split('/\s+/u', trim($words), -1, PREG_SPLIT_NO_EMPTY), 0, 6);
    }
}
