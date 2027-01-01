<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The videos and the phone app shown on the home page: { show_video, videos, show_app, app_title, app_text, app_google, app_apple } */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('landing_settings', 'home_extra')) {
            Schema::table('landing_settings', fn (Blueprint $t) => $t->json('home_extra')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('landing_settings', fn (Blueprint $t) => $t->dropColumn('home_extra'));
    }
};
