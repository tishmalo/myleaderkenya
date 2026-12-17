<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Remembers column checks for the current process.
 *
 * Schema::hasColumn() asks the database for the table columns each time it is
 * called. The home page checks the same columns several times while it rebuilds
 * its cache, so each check is kept here after the first call.
 */
class SchemaCheck
{
    /** @var array<string, bool> */
    private static array $columns = [];

    public static function hasColumn(string $table, string $column): bool
    {
        $key = $table.'.'.$column;

        return self::$columns[$key] ??= Schema::hasColumn($table, $column);
    }
}
