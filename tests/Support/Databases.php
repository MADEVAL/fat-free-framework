<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Shared connections for integration tests. Settings come from the
 * DB_* env vars in phpunit.xml (real env vars take precedence).
 * Each method creates the test database if needed and returns NULL
 * when the server or PDO driver is unavailable, so tests can skip.
 */
final class Databases
{
    private static function env(string $key, string $default): string
    {
        $val = getenv($key);
        return $val === false ? $default : $val;
    }

    private static function admin(string $dsn, string $user, string $pass): \PDO
    {
        $options = [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION];
        // pdo_sqlsrv rejects ATTR_TIMEOUT; it takes LoginTimeout in the DSN
        if (strncmp($dsn, 'sqlsrv:', 7) === 0) {
            $dsn .= ';LoginTimeout=2';
        } else {
            $options[\PDO::ATTR_TIMEOUT] = 2;
        }
        return new \PDO($dsn, $user ?: null, $pass ?: null, $options);
    }

    public static function sqlite(): ?\DB\SQL
    {
        return extension_loaded('pdo_sqlite') ? new \DB\SQL('sqlite::memory:') : null;
    }

    public static function mysql(): ?\DB\SQL
    {
        $dsn = self::env('DB_MYSQL_DSN', 'mysql:host=127.0.0.1;port=3306;charset=utf8mb4');
        $user = self::env('DB_MYSQL_USER', 'root');
        $pass = self::env('DB_MYSQL_PASS', 'root');
        $name = self::env('DB_MYSQL_NAME', 'fatfree_test');
        try {
            self::admin($dsn, $user, $pass)->exec('CREATE DATABASE IF NOT EXISTS `' . $name
                . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            return new \DB\SQL($dsn . ';dbname=' . $name, $user, $pass);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function pgsql(): ?\DB\SQL
    {
        $dsn = self::env('DB_PGSQL_DSN', 'pgsql:host=127.0.0.1;port=5432');
        $user = self::env('DB_PGSQL_USER', 'postgres');
        $pass = self::env('DB_PGSQL_PASS', 'postgres');
        $name = self::env('DB_PGSQL_NAME', 'fatfree_test');
        try {
            $admin = self::admin($dsn . ';dbname=postgres', $user, $pass);
            $stmt = $admin->prepare('SELECT 1 FROM pg_database WHERE datname = ?');
            $stmt->execute([$name]);
            if (!$stmt->fetchColumn()) {
                $admin->exec('CREATE DATABASE "' . $name . '" ENCODING UTF8');
            }
            return new \DB\SQL($dsn . ';dbname=' . $name, $user, $pass);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function sqlsrv(): ?\DB\SQL
    {
        $dsn = self::env('DB_SQLSRV_DSN', 'sqlsrv:Server=127.0.0.1,1433;TrustServerCertificate=1');
        $user = self::env('DB_SQLSRV_USER', 'sa');
        $pass = self::env('DB_SQLSRV_PASS', '');
        $name = self::env('DB_SQLSRV_NAME', 'fatfree_test');
        try {
            self::admin($dsn, $user, $pass)->exec(
                "IF DB_ID('" . $name . "') IS NULL CREATE DATABASE [" . $name . ']');
            return new \DB\SQL($dsn . ';Database=' . $name, $user ?: null, $pass ?: null);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function oci(): ?\DB\SQL
    {
        if (!extension_loaded('pdo_oci')) {
            return null;
        }
        try {
            return new \DB\SQL(
                self::env('DB_OCI_DSN', 'oci:dbname=//127.0.0.1:1521/FREEPDB1'),
                self::env('DB_OCI_USER', 'fatfree_test'),
                self::env('DB_OCI_PASS', 'fatfree_test')
            );
        } catch (\Throwable $e) {
            return null;
        }
    }
}
