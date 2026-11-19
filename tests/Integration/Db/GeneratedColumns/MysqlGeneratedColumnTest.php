<?php

declare(strict_types=1);

namespace Tests\Integration\Db\GeneratedColumns;

use Tests\Support\Databases;

final class MysqlGeneratedColumnTest extends GeneratedColumnTestCase
{
    protected static function connect(): ?\DB\SQL
    {
        return Databases::mysql();
    }

    protected function createTable(): void
    {
        $this->db->exec(
            'CREATE TABLE ff_generated (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(64) NOT NULL,
                email_lc VARCHAR(64) AS (LOWER(email)) VIRTUAL,
                email_len INT AS (CHAR_LENGTH(email)) STORED,
                UNIQUE KEY uq_email_lc (email_lc)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    public function testExpressionDefaultIsNotGenerated(): void
    {
        // MySQL reports Extra=DEFAULT_GENERATED for expression defaults
        static::dropTable($this->db, 'ff_plain');
        $this->db->exec('CREATE TABLE ff_plain (
            id INT PRIMARY KEY,
            created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )');
        try {
            $this->assertFalse($this->db->schema('ff_plain')['created']['generated']);
        } finally {
            static::dropTable($this->db, 'ff_plain');
        }
    }
}
