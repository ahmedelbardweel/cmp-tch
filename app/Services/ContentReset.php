<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\LandingSeeder;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Empties the whole site, so that the owner starts from nothing and adds everything.
 * It can be repeated while the site is tried out, and closes by itself once someone has paid online.
 * Only what is needed to sign in and to be paid stays: admin accounts with their devices, permissions, and the keys of payments and of Google.
 */
class ContentReset
{
    /** Not the older "site.wiped", which filled the site with examples again and does not count as emptied */
    public const DONE = 'site.emptied';

    /** Everything that is deleted, in an order the links between tables allow */
    private const GROUPS = [
        'files' => ['content_downloads', 'content_bookmarks', 'content_attachments', 'content_items'],
        'sales' => ['store_orders', 'coupon_redemptions', 'transactions', 'invoices', 'subscriptions', 'coupons', 'subscription_plans'],
        'subjects' => ['weekly_distributions', 'lesson_objectives', 'curriculum_lessons', 'curriculum_units', 'curricula', 'teacher_subjects', 'subjects',
            'semesters', 'academic_years', 'academic_tracks', 'grades', 'educational_stages', 'content_types', 'question_types', 'difficulty_levels'],
        'courses' => ['course_lesson_progress', 'course_lessons', 'course_standard_items', 'course_standards', 'professional_courses'],
        'store' => ['store_products', 'store_categories'],
        'news' => ['news_posts'],
        'messages' => ['contact_messages', 'problem_reports', 'teacher_reviews', 'in_app_notifications', 'notification_broadcasts'],
        'landing' => ['landing_settings'],
        'log' => ['activity_logs', 'site_visits', 'email_registration_otps', 'password_reset_tokens', 'jobs', 'job_batches', 'failed_jobs'],
    ];

    /** Rows that belong to an account, by the column that names it. Those of admins stay. */
    private const ACCOUNTS = [
        'user_permission' => 'user_id', 'api_tokens' => 'user_id', 'passkeys' => 'user_id',
        'user_devices' => 'user_id', 'sessions' => 'user_id', 'users' => 'id',
    ];

    private const SECRETS = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    /** Tables of a new version exist only after an admin runs the database update */
    private function groups(): array
    {
        return array_map(fn (array $tables) => array_values(array_filter($tables, fn ($table) => Schema::hasTable($table))), self::GROUPS);
    }

    /** Emptied before, and in real use since: an online payment has come in */
    public function isDone(): bool
    {
        return ActivityLog::where('action', self::DONE)->exists()
            && (Transaction::where('type', Transaction::TYPE_PAYMENT)->where('status', Transaction::STATUS_COMPLETED)->where('amount', '>', 0)->exists()
                || StoreOrder::where('status', StoreOrder::STATUS_PAID)->where('total', '>', 0)->exists());
    }

    /** @return array<string, int> rows of every group, and "accounts" */
    public function counts(): array
    {
        return [
            ...array_map(fn (array $tables) => array_sum(array_map(fn ($table) => DB::table($table)->count(), $tables)), $this->groups()),
            'accounts' => $this->others('users', 'id')->count(),
        ];
    }

    /** @return array<int, array{name: string, email: string}> the only accounts that stay */
    public function admins(): array
    {
        return User::whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->orderBy('id')->get(['name', 'email'])->map->only(['name', 'email'])->all();
    }

    /** Every row that will be deleted, without passwords, compressed because the host limits the size of a response */
    public function backup(): string
    {
        $data = ['created_at' => now()->toIso8601String()];
        foreach (array_merge(...array_values($this->groups())) as $table) {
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
            // All or nothing: a failure brings the old data back
            DB::transaction(function () use ($admin, $request) {
                if ($this->isDone()) {
                    throw new RuntimeException('done');
                }

                $before = $this->counts();

                foreach (array_merge(...array_values($this->groups())) as $table) {
                    DB::table($table)->delete();
                }
                foreach (self::ACCOUNTS as $table => $column) {
                    $this->others($table, $column)->delete();
                }

                // The home page is never blank: it goes back to its first texts
                app(LandingSeeder::class)->run();

                // The first steps and the tour open again for the admins who stay
                if (Schema::hasColumn('users', 'tours_seen')) {
                    DB::table('users')->update(['tours_seen' => null]);
                }

                ActivityLogger::log(
                    category: 'settings',
                    action: self::DONE,
                    description: 'Emptied the site',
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
