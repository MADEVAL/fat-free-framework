<?php

declare(strict_types=1);

namespace Tests\Integration\Db\GeneratedColumns;

use Tests\Support\Databases;

/**
 * SQLite >= 3.31. Generated columns are hidden from PRAGMA table_info,
 * so DB\SQL::schema() must read table_xinfo to see them at all.
 */
final class SqliteGeneratedColumnTest extends GeneratedColumnTestCase
{
    protected static function connect(): ?\DB\SQL
    {
        $db = Databases::sqlite();
        return $db && version_compare($db->version(), '3.31.0', '>=') ? $db : null;
    }

    protected function createTable(): void
    {
        $this->db->exec(
            'CREATE TABLE ff_generated (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL,
                email_lc TEXT GENERATED ALWAYS AS (LOWER(email)) VIRTUAL NOT NULL,
                email_len INTEGER GENERATED ALWAYS AS (LENGTH(email)) STORED
            )'
        );
        $this->db->exec('CREATE UNIQUE INDEX uq_email_lc ON ff_generated (email_lc)');
    }
}
