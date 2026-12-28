<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Free, subscriber and student content; plans sold by subject; courses sold with a plan or on their own. */
return new class extends Migration
{
    /** What a teacher without a subscription gets of each file type, from the owner's own service list */
    private const FREE_SCOPES = ['preparation' => 'lesson', 'worksheet' => 'lesson', 'presentation' => 'lesson', 'exam' => 'unit'];

    public function up(): void
    {
        // MySQL keeps earlier steps when a later one fails, so each step can be repeated
        $this->add('content_types', 'free_scope', fn (Blueprint $t) => $t->string('free_scope', 10)->nullable());
        $this->add('content_types', 'for_students', fn (Blueprint $t) => $t->boolean('for_students')->default(false));
        foreach (self::FREE_SCOPES as $slug => $scope) {
            DB::table('content_types')->where('slug', $slug)->whereNull('free_scope')->update(['free_scope' => $scope]);
        }
        DB::table('content_types')->whereNull('free_scope')->update(['free_scope' => 'none']);

        // Null follows the file type
        $this->add('content_items', 'free_access', fn (Blueprint $t) => $t->boolean('free_access')->nullable());
        $this->add('content_items', 'for_students', fn (Blueprint $t) => $t->boolean('for_students')->nullable());

        $this->add('professional_courses', 'is_free', fn (Blueprint $t) => $t->boolean('is_free')->default(false));
        $this->add('course_lessons', 'is_free', fn (Blueprint $t) => $t->boolean('is_free')->default(false));

        $this->add('subscription_plans', 'covers_content', fn (Blueprint $t) => $t->boolean('covers_content')->default(true));
        $this->add('subscription_plans', 'allowed_grade_ids', fn (Blueprint $t) => $t->json('allowed_grade_ids')->nullable());
        $this->add('subscription_plans', 'subjects_limit', fn (Blueprint $t) => $t->unsignedSmallInteger('subjects_limit')->nullable());
        $this->add('subscription_plans', 'allowed_course_ids', fn (Blueprint $t) => $t->json('allowed_course_ids')->nullable());

        // Copied from the plan on purchase, so changing the plan later never takes a course from someone who paid
        $this->add('subscriptions', 'chosen_subjects', fn (Blueprint $t) => $t->json('chosen_subjects')->nullable());
        $this->add('subscriptions', 'allowed_course_ids', fn (Blueprint $t) => $t->json('allowed_course_ids')->nullable());
        $this->add('subscriptions', 'includes_courses', fn (Blueprint $t) => $t->boolean('includes_courses')->nullable());
        // Until now every subscriber could open every course
        DB::table('subscriptions')->whereNull('includes_courses')->update(['includes_courses' => true]);

        // Each subscription has its own download limit
        $this->add('content_downloads', 'subscription_id', fn (Blueprint $t) => $t->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete());

        // Last: AccessColumns takes this column as the sign that everything above exists
        $this->add('subscription_plans', 'includes_courses', fn (Blueprint $t) => $t->boolean('includes_courses')->default(true));
    }

    public function down(): void
    {
        Schema::table('content_downloads', fn (Blueprint $t) => $t->dropConstrainedForeignId('subscription_id'));
        Schema::table('subscriptions', fn (Blueprint $t) => $t->dropColumn(['chosen_subjects', 'allowed_course_ids', 'includes_courses']));
        Schema::table('subscription_plans', fn (Blueprint $t) => $t->dropColumn(['covers_content', 'allowed_grade_ids', 'subjects_limit', 'allowed_course_ids', 'includes_courses']));
        Schema::table('course_lessons', fn (Blueprint $t) => $t->dropColumn('is_free'));
        Schema::table('professional_courses', fn (Blueprint $t) => $t->dropColumn('is_free'));
        Schema::table('content_items', fn (Blueprint $t) => $t->dropColumn(['free_access', 'for_students']));
        Schema::table('content_types', fn (Blueprint $t) => $t->dropColumn(['free_scope', 'for_students']));
    }

    private function add(string $table, string $column, Closure $definition): void
    {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, $definition);
        }
    }
};
