<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Named sections inside a service, and each teacher's own order of the services. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('content_items', 'section')) {
            Schema::table('content_items', fn (Blueprint $t) => $t->string('section', 120)->nullable());
        }
        // {"order": [ids], "hidden": [ids], "starred": [ids]}
        if (! Schema::hasColumn('users', 'service_layout')) {
            Schema::table('users', fn (Blueprint $t) => $t->json('service_layout')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('content_items', fn (Blueprint $t) => $t->dropColumn('section'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('service_layout'));
    }
};
