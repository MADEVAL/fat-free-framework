<?php

declare(strict_types=1);

namespace Tests\Integration\Db\GeneratedColumns;

use Tests\Support\Databases;

/**
 * PostgreSQL >= 12 (STORED); email_len is VIRTUAL on >= 18. A unique
 * index needs a stored column, so email_lc is always STORED.
 */
final class PgsqlGeneratedColumnTest extends GeneratedColumnTestCase
{
    protected static function connect(): ?\DB\SQL
    {
        $db = Databases::pgsql();
        return $db && version_compare($db->version(), '12', '>=') ? $db : null;
    }

    protected function createTable(): void
    {
        $lenKind = version_compare($this->db->version(), '18', '>=') ? 'VIRTUAL' : 'STORED';
        $this->db->exec(
            'CREATE TABLE ff_generated (
                id SERIAL PRIMARY KEY,
                email VARCHAR(64) NOT NULL,
                email_lc VARCHAR(64) GENERATED ALWAYS AS (LOWER(email)) STORED,
                email_len INT GENERATED ALWAYS AS (CHAR_LENGTH(email)) ' . $lenKind . ',
                CONSTRAINT uq_email_lc UNIQUE (email_lc)
            )'
        );
    }
}
