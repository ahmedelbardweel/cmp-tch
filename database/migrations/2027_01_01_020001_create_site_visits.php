<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One row for every visit to the site. Counting starts the day this table is made. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('site_visits')) {
            return;
        }

        Schema::create('site_visits', function (Blueprint $t) {
            $t->id();
            // An account that is deleted leaves its visits behind, without its name
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->uuid('visitor');
            // The day in Saudi Arabia on which the visit began
            $t->date('day');
            $t->timestamp('started_at')->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->index('day');
            $t->index(['visitor', 'last_seen_at']);
            $t->index(['user_id', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
