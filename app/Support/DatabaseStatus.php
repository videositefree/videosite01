<?php

namespace App\Support;


use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseStatus
{
    const TABLES = ['films', 'tags', 'stars', 'studios',
        'films_tags', 'films_stars', 'films_studios', 'users'];

    /** Zwraca: ok | no_connection | no_database | no_tables */
    public static function check(): string
    {
        try {
            DB::purge();
            DB::connection()->getPdo(); // bierze host, port, bazę i hasło z config/database.php

            foreach (self::TABLES as $table) {
                if (!Schema::hasTable($table)) {
                    return 'no_tables';
                }
            }
        } catch (\Exception $e) {
            report($e); // szczegóły do logu, nie na stronę
            return (int) $e->getCode() === 1049 ? 'no_database' : 'no_connection';
        }

        return 'ok';
    }

    public static function isInstalled(): bool
    {
        return file_exists(storage_path('app/installed'));
    }

    public static function markInstalled(): void
    {
        if (!self::isInstalled()) {
            file_put_contents(storage_path('app/installed'), date('c'));
        }
    }
}
