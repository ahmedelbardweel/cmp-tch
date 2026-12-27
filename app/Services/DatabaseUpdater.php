<?php

namespace App\Services;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Applies the database changes that ship with a new version.
 * The host does not run migrations when a version is published, so an admin does it from the site.
 */
class DatabaseUpdater
{
    private readonly Migrator $migrator;

    public function __construct()
    {
        $this->migrator = app('migrator');
    }

    /** @return list<string> names of the changes this version needs and the database does not have yet */
    public function pending(): array
    {
        $all = array_keys($this->migrator->getMigrationFiles([database_path('migrations'), ...$this->migrator->paths()]));
        $done = $this->migrator->repositoryExists() ? $this->migrator->getRepository()->getRan() : [];

        return array_values(array_diff($all, $done));
    }

    /**
     * Only ever adds what is pending; it never rolls back or rebuilds.
     *
     * @return ?string null when it worked, otherwise the reason
     */
    public function run(): ?string
    {
        // Two admins pressing at once must not apply the same change twice
        $lock = Cache::lock('database-update', 120);

        if (! $lock->get()) {
            return app()->getLocale() === 'ar' ? 'هناك تحديث قيد التنفيذ الآن. انتظر دقيقة ثم أعد المحاولة.' : 'An update is already running. Try again in a minute.';
        }

        try {
            Artisan::call('migrate', ['--force' => true]);

            return null;
        } catch (Throwable $e) {
            report($e);

            // The full message names the database host, so only the database's own reason is shown
            return $e instanceof QueryException && $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage();
        } finally {
            $lock->release();
        }
    }
}
