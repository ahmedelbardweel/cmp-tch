<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * A new version is live before an admin updates the database from the site.
 * Until then, payments and downloads must work without the columns of the access levels.
 */
class AccessColumns
{
    public static function ready(): bool
    {
        return Schema::hasColumn('subscription_plans', 'includes_courses');
    }
}
