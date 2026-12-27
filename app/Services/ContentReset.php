<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\ComputerTeacherSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Empties the site once and fills it with the computer teacher example.
 * Accounts, permissions, devices, payment keys, plans and home page settings are never touched.
 */
class ContentReset
{
    public const DONE = 'content.reset';

    /** Everything that is deleted, in an order the links between tables allow */
    private const GROUPS = [
        'files' => ['content_downloads', 'content_bookmarks', 'content_attachments', 'content_items'],
        'subjects' => ['weekly_distributions', 'lesson_objectives', 'curriculum_lessons', 'curriculum_units', 'curricula', 'teacher_subjects', 'subjects',
            'semesters', 'academic_years', 'academic_tracks', 'grades', 'educational_stages', 'content_types', 'question_types', 'difficulty_levels'],
        'courses' => ['course_lesson_progress', 'course_lessons', 'professional_courses'],
        'news' => ['news_posts'],
        'messages' => ['contact_messages', 'teacher_reviews', 'in_app_notifications', 'notification_broadcasts'],
        'log' => ['activity_logs'],
        'store' => ['store_products', 'store_categories'],
    ];

    /** Real payments: deleted only when the admin asks for it */
    private const SALES = ['store_orders', 'coupon_redemptions', 'transactions', 'invoices', 'subscriptions', 'coupons'];

    /** Lists inside a plan that hold ids of rows that get new ids */
    private const PLAN_LISTS = [
        'allowed_stage_ids' => ['educational_stages', 'name_ar'],
        'allowed_subject_ids' => ['subjects', 'name_ar'],
        'allowed_content_type_ids' => ['content_types', 'slug'],
    ];

    public function isDone(): bool
    {
        return ActivityLog::where('action', self::DONE)->exists();
    }

    /** @return array<string, int> rows of every group, and "sales" */
    public function counts(): array
    {
        return array_map(
            fn (array $tables) => array_sum(array_map(fn ($table) => DB::table($table)->count(), $tables)),
            [...self::GROUPS, 'sales' => self::SALES],
        );
    }

    /** Every row that may be deleted, compressed because the host limits the size of a response */
    public function backup(): string
    {
        $data = ['created_at' => now()->toIso8601String()];
        foreach ([...array_merge(...array_values(self::GROUPS)), ...self::SALES] as $table) {
            $data['tables'][$table] = DB::table($table)->get();
        }

        return gzencode(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 9);
    }

    public function run(User $admin, bool $withSales, Request $request): void
    {
        $lock = Cache::lock('content-reset', 300);
        if (! $lock->get()) {
            throw new RuntimeException('running');
        }

        @set_time_limit(280);

        try {
            // All or nothing: a failure while filling the site brings the old data back
            DB::transaction(function () use ($admin, $withSales, $request) {
                if ($this->isDone()) {
                    throw new RuntimeException('done');
                }

                $before = $this->counts();
                $plans = $this->planNames();

                if ($withSales) {
                    foreach (self::SALES as $table) {
                        DB::table($table)->delete();
                    }
                }

                // A product somebody bought stays, hidden, so the buyer can still download it
                $bought = DB::table('store_orders')->distinct()->pluck('product_id');
                foreach (array_merge(...array_values(self::GROUPS)) as $table) {
                    if ($table === 'store_products') {
                        DB::table($table)->whereNotIn('id', $bought)->delete();
                        DB::table($table)->update(['is_active' => false]);
                    } else {
                        DB::table($table)->delete();
                    }
                }

                app(ComputerTeacherSeeder::class)->setContainer(app())->__invoke();
                $this->restorePlans($plans);

                ActivityLogger::log(
                    category: 'settings',
                    action: self::DONE,
                    description: 'Emptied the site and filled it with the computer teacher example',
                    actor: $admin,
                    metadata: ['deleted' => $withSales ? $before : array_diff_key($before, ['sales' => 0])],
                    request: $request,
                );
            });
            Cache::forget('landing_page_data');
        } finally {
            $lock->release();
        }
    }

    /** @return array<int, array<string, list<string>>> plan id => column => names behind its ids */
    private function planNames(): array
    {
        $plans = [];
        foreach (DB::table('subscription_plans')->get() as $plan) {
            foreach (self::PLAN_LISTS as $column => [$table, $name]) {
                if ($ids = json_decode($plan->$column ?? '', true)) {
                    $plans[$plan->id][$column] = DB::table($table)->whereIn('id', $ids)->pluck($name)->all();
                }
            }
        }

        return $plans;
    }

    /** @param array<int, array<string, list<string>>> $plans */
    private function restorePlans(array $plans): void
    {
        foreach ($plans as $id => $lists) {
            foreach ($lists as $column => $names) {
                [$table, $name] = self::PLAN_LISTS[$column];
                $ids = DB::table($table)->whereIn($name, $names)->pluck('id')->all();
                DB::table('subscription_plans')->where('id', $id)->update([$column => $ids ? json_encode($ids) : null]);
            }
        }
    }
}
