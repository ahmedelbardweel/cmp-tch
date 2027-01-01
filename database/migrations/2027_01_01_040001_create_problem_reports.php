<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What people report from the three dots on a card */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('problem_reports')) {
            return;
        }

        Schema::create('problem_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // file, service, subject, course or product, and which one
            $t->string('kind', 20);
            $t->unsignedBigInteger('target_id');
            // Its name and page as they were, so the report still reads well after a change
            $t->string('place', 500);
            $t->string('path', 300);
            $t->string('reason', 20);
            $t->text('message')->nullable();
            $t->string('status', 20)->default('new');
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_reports');
    }
};
