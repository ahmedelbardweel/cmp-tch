<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The first-visit tours a person has finished, so they are not shown again on any device. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'tours_seen')) {
            Schema::table('users', fn (Blueprint $t) => $t->json('tours_seen')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('tours_seen'));
    }
};
