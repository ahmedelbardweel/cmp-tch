<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The same content can be worded for a man or a woman teacher, and each account sees its own wording. */
return new class extends Migration
{
    public function up(): void
    {
        // Text columns that hold 'male' or 'female'. Empty: not answered yet, or a file for both.
        if (! Schema::hasColumn('users', 'gender')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('gender', 6)->nullable());
        }
        if (! Schema::hasColumn('content_attachments', 'audience')) {
            Schema::table('content_attachments', fn (Blueprint $t) => $t->string('audience', 6)->nullable());
        }
        if (! Schema::hasColumn('content_items', 'body_female')) {
            Schema::table('content_items', fn (Blueprint $t) => $t->longText('body_female')->nullable());
        }
        // Last: ContentItem::hasVersions() takes this column as the sign that everything above is done
        if (! Schema::hasColumn('content_items', 'two_versions')) {
            Schema::table('content_items', fn (Blueprint $t) => $t->boolean('two_versions')->default(false));
        }
    }

    public function down(): void
    {
        Schema::table('content_items', fn (Blueprint $t) => $t->dropColumn(['two_versions', 'body_female']));
        Schema::table('content_attachments', fn (Blueprint $t) => $t->dropColumn('audience'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('gender'));
    }
};
