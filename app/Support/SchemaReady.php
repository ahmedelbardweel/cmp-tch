<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Whether the database has a table or column a new version needs. Asking the database is slow and was done on
 * every page, so a "yes" is remembered on the server; a "no" is asked again until an admin updates the database.
 */
class SchemaReady
{
    /** @var array<string, true>|null */
    private static ?array $known = null;

    public static function column(string $table, string $column): bool
    {
        return self::ask("{$table}.{$column}", fn () => Schema::hasColumn($table, $column));
    }

    public static function table(string $table): bool
    {
        return self::ask($table, fn () => Schema::hasTable($table));
    }

    private static function ask(string $key, callable $check): bool
    {
        // Elsewhere databases are swapped and rolled back all the time
        if (! app()->isProduction()) {
            return $check();
        }

        self::$known ??= self::read();
        if (isset(self::$known[$key])) {
            return true;
        }

        if (! $check()) {
            return false;
        }

        self::$known[$key] = true;
        @file_put_contents(self::file(), json_encode(self::$known), LOCK_EX);

        return true;
    }

    /** @return array<string, true> */
    private static function read(): array
    {
        $saved = json_decode((string) @file_get_contents(self::file()), true);

        return is_array($saved) ? array_map(fn () => true, $saved) : [];
    }

    private static function file(): string
    {
        $connection = config('database.connections.'.config('database.default'));

        return sys_get_temp_dir().'/schema-'.md5(json_encode([$connection['host'] ?? '', $connection['database'] ?? '', base_path()])).'.json';
    }
}
