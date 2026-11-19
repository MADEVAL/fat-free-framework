<?php

declare(strict_types=1);

namespace Tests\Integration\Db\GeneratedColumns;

use Tests\Support\Databases;

/**
 * SQL Server computed columns (non-persisted and PERSISTED).
 */
final class SqlsrvGeneratedColumnTest extends GeneratedColumnTestCase
{
    protected static function connect(): ?\DB\SQL
    {
        return Databases::sqlsrv();
    }

    protected function createTable(): void
    {
        $this->db->exec(
            'CREATE TABLE ff_generated (
                id INT IDENTITY(1,1) PRIMARY KEY,
                email NVARCHAR(64) NOT NULL,
                email_lc AS LOWER(email),
                email_len AS LEN(email) PERSISTED
            )'
        );
        $this->db->exec('CREATE UNIQUE INDEX uq_email_lc ON ff_generated (email_lc)');
    }
}
