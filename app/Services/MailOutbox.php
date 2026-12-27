<?php

namespace App\Services;

use App\Jobs\SendMail;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as Notifications;
use Illuminate\Support\Facades\Queue;
use Throwable;

/**
 * Outgoing mail that nobody has to wait for.
 *
 * The host (vercel-php) only answers the visitor once PHP has finished, so defer() and after-response
 * jobs still hold up the page, and there is no permanent queue worker. Messages are therefore stored in
 * the jobs table and sent by a separate request to /api/mail/run, which the browser makes after the page
 * is shown (resources/js/utils/mailRunner.js). Any later visit, or the daily cron, picks up what is left.
 */
class MailOutbox
{
    private const CONNECTION = 'database';

    private const QUEUE = 'mail';

    /** Seconds in which new messages may be started within one run */
    private const RUN_SECONDS = 8;

    /** Minutes to wait after each failed attempt; after the last one the message is given up */
    private const RETRY_MINUTES = [1, 10, 60, 360];

    /** The mail server itself is in trouble (or the daily limit is reached) after this many failures in a row */
    private const FAILURES_BEFORE_PAUSE = 3;

    /** @param  iterable<User|AnonymousNotifiable>  $recipients */
    public function queue(iterable $recipients, Notification $message): void
    {
        foreach (collect($recipients)->chunk(200) as $chunk) {
            Queue::connection(self::CONNECTION)->bulk(
                $chunk->map(fn ($recipient) => new SendMail($recipient, $message))->all(), '', self::QUEUE,
            );
        }

        // An API client shows no page that could start the run
        if (request()->is('api/*')) {
            defer(fn () => $this->run(), 'mail-outbox')->always();
        }
    }

    /** For a message the person is waiting for, such as a code. Returns false when it could not be sent. */
    public function sendNow(User|AnonymousNotifiable $recipient, Notification $message): bool
    {
        try {
            Notifications::sendNow($recipient, $message);

            return true;
        } catch (Throwable $e) {
            Log::warning('Mail could not be sent', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Send what is waiting, for a few seconds.
     *
     * @return bool whether another run is useful right away
     */
    public function run(): bool
    {
        // One run at a time: mail providers refuse many connections at once
        $lock = Cache::lock('mail-run', 60);

        if (! $lock->get()) {
            return false;
        }

        try {
            $until = microtime(true) + self::RUN_SECONDS;
            $failures = 0;

            while (microtime(true) < $until) {
                $job = Queue::connection(self::CONNECTION)->pop(self::QUEUE);

                if (! $job) {
                    return false;
                }

                try {
                    $job->fire();
                    $failures = 0;
                } catch (Throwable $e) {
                    $this->retryLater($job, $e);

                    if (++$failures === self::FAILURES_BEFORE_PAUSE) {
                        $this->waiting()->update(['available_at' => now()->addMinutes(10)->getTimestamp()]);

                        return false;
                    }
                }
            }

            return $this->waiting()->exists();
        } finally {
            $lock->release();
        }
    }

    /** Messages that can be sent now, including those of a run that was cut off */
    public function waiting(): Builder
    {
        $now = now()->getTimestamp();

        return DB::table('jobs')->where('queue', self::QUEUE)->where(fn (Builder $query) => $query
            ->where(fn (Builder $q) => $q->whereNull('reserved_at')->where('available_at', '<=', $now))
            ->orWhere('reserved_at', '<=', $now - config('queue.connections.database.retry_after')));
    }

    /** @return array{waiting: int, failed: int} for the admin: still to be sent, and given up in the last week */
    public function status(): array
    {
        return [
            'waiting' => DB::table('jobs')->where('queue', self::QUEUE)->count(),
            'failed' => DB::table('failed_jobs')->where('queue', self::QUEUE)->where('failed_at', '>=', now()->subWeek())->count(),
        ];
    }

    private function retryLater($job, Throwable $e): void
    {
        $minutes = self::RETRY_MINUTES[$job->attempts() - 1] ?? null;
        Log::warning('Queued mail failed', ['attempt' => $job->attempts(), 'error' => $e->getMessage()]);

        if ($job->isDeletedOrReleased()) {
            return;
        }

        if ($minutes !== null) {
            $job->release($minutes * 60);

            return;
        }

        app('queue.failer')->log(self::CONNECTION, self::QUEUE, $job->getRawBody(), $e);
        $job->delete();
    }
}
