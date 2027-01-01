<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Whether the visitor had a subscription at the time of the visit, so that one that ends later does not change the past */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('site_visits', 'subscribed')) {
            return;
        }

        Schema::table('site_visits', fn (Blueprint $t) => $t->boolean('subscribed')->default(false));

        // The visits of the first days, before this was written down
        DB::table('site_visits')->whereExists(fn ($q) => $q->selectRaw('1')->from('subscriptions')
            ->whereColumn('subscriptions.user_id', 'site_visits.user_id')
            ->whereIn('subscriptions.status', ['active', 'expired'])
            ->whereColumn('subscriptions.starts_at', '<=', 'site_visits.last_seen_at')
            ->whereColumn('subscriptions.ends_at', '>', 'site_visits.started_at'))
            ->update(['subscribed' => true]);
    }

    public function down(): void
    {
        Schema::table('site_visits', fn (Blueprint $t) => $t->dropColumn('subscribed'));
    }
};
