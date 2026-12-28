<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ComputerTeacherSeeder;
use Database\Seeders\LandingSeeder;
use Database\Seeders\SubscriptionPlansSeeder;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Empties the whole site once and fills it from the owner's list of services.
 * Only what is needed to sign in and to be paid stays: admin accounts with their devices, permissions and payment keys.
 */
class ContentReset
{
    public const DONE = 'site.wiped';

    /** Everything that is deleted, in an order the links between tables allow */
    private const GROUPS = [
        'files' => ['content_downloads', 'content_bookmarks', 'content_attachments', 'content_items'],
        'sales' => ['store_orders', 'coupon_redemptions', 'transactions', 'invoices', 'subscriptions', 'coupons', 'subscription_plans'],
        'subjects' => ['weekly_distributions', 'lesson_objectives', 'curriculum_lessons', 'curriculum_units', 'curricula', 'teacher_subjects', 'subjects',
            'semesters', 'academic_years', 'academic_tracks', 'grades', 'educational_stages', 'content_types', 'question_types', 'difficulty_levels'],
        'courses' => ['course_lesson_progress', 'course_lessons', 'professional_courses'],
        'store' => ['store_products', 'store_categories'],
        'news' => ['news_posts'],
        'messages' => ['contact_messages', 'teacher_reviews', 'in_app_notifications', 'notification_broadcasts'],
        'landing' => ['landing_settings'],
        'log' => ['activity_logs', 'email_registration_otps', 'password_reset_tokens', 'jobs', 'job_batches', 'failed_jobs'],
    ];

    /** Rows that belong to an account, by the column that names it. Those of admins stay. */
    private const ACCOUNTS = [
        'user_permission' => 'user_id', 'api_tokens' => 'user_id', 'passkeys' => 'user_id',
        'user_devices' => 'user_id', 'sessions' => 'user_id', 'users' => 'id',
    ];

    private const SECRETS = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    public function isDone(): bool
    {
        return ActivityLog::where('action', self::DONE)->exists();
    }

    /** @return array<string, int> rows of every group, and "accounts" */
    public function counts(): array
    {
        return [
            ...array_map(fn (array $tables) => array_sum(array_map(fn ($table) => DB::table($table)->count(), $tables)), self::GROUPS),
            'accounts' => $this->others('users', 'id')->count(),
        ];
    }

    /** Every row that will be deleted, without passwords, compressed because the host limits the size of a response */
    public function backup(): string
    {
        $data = ['created_at' => now()->toIso8601String()];
        foreach (array_merge(...array_values(self::GROUPS)) as $table) {
            $data['tables'][$table] = DB::table($table)->get();
        }
        // Codes that open an account do not belong in a file on somebody's computer
        unset($data['tables']['email_registration_otps'], $data['tables']['password_reset_tokens'], $data['tables']['jobs'], $data['tables']['failed_jobs']);
        $data['tables']['users'] = DB::table('users')->get()->map(fn ($row) => collect($row)->except(self::SECRETS));

        return gzencode(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 9);
    }

    public function run(User $admin, Request $request): void
    {
        $lock = Cache::lock('content-reset', 300);
        if (! $lock->get()) {
            throw new RuntimeException('running');
        }

        @set_time_limit(280);

        try {
            // All or nothing: a failure while filling the site brings the old data back
            DB::transaction(function () use ($admin, $request) {
                if ($this->isDone()) {
                    throw new RuntimeException('done');
                }

                $before = $this->counts();

                foreach (array_merge(...array_values(self::GROUPS)) as $table) {
                    DB::table($table)->delete();
                }
                foreach (self::ACCOUNTS as $table => $column) {
                    $this->others($table, $column)->delete();
                }

                foreach ([SubscriptionPlansSeeder::class, LandingSeeder::class, ComputerTeacherSeeder::class] as $seeder) {
                    app($seeder)->setContainer(app())->__invoke();
                }

                ActivityLogger::log(
                    category: 'settings',
                    action: self::DONE,
                    description: 'Emptied the site and filled it from the list of services',
                    actor: $admin,
                    metadata: ['deleted' => $before],
                    request: $request,
                );
            });
            Cache::forget('landing_page_data');
            Cache::forget('site_nav');
        } finally {
            $lock->release();
        }
    }

    /** Rows of everyone who is not an admin */
    private function others(string $table, string $column): Builder
    {
        $admins = DB::table('users')->where('role_id', Role::where('slug', Role::ADMIN)->value('id'))->pluck('id');

        return DB::table($table)->where(fn ($q) => $q->whereNull($column)->orWhereNotIn($column, $admins));
    }
}
