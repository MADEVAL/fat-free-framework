<?php

declare(strict_types=1);

namespace Tests\Unit\Db;

use PHPUnit\Framework\TestCase;

/**
 * DB\Mongo must fail with an actionable exception when mongodb/mongodb is not
 * installed, not with a fatal "Class MongoDB\Client not found".
 */
final class MongoGuardTest extends TestCase
{
    public function testMissingMongoLibraryThrowsRuntimeException(): void
    {
        $root   = dirname(__DIR__, 3);
        $script = tempnam(sys_get_temp_dir(), 'f3mongo');
        $code = <<<'PHP'
<?php
require %s;
require %s;
try {
    new DB\Mongo('mongodb://127.0.0.1:27017', 'test');
} catch (RuntimeException $e) {
    echo $e->getMessage();
    exit(0);
}
echo 'NO_EXCEPTION';
PHP;
        file_put_contents(
            $script,
            sprintf(
                $code,
                var_export($root . DIRECTORY_SEPARATOR . 'base.php', true),
                var_export($root . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'mongo.php', true)
            )
        );

        $output = [];
        $status = 0;
        exec(
            escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' 2>&1',
            $output,
            $status
        );
        @unlink($script);

        $text = implode(PHP_EOL, $output);
        // On machines with the MongoDB library installed this test is not
        // applicable; the class exists and the constructor tries to connect.
        if (str_contains($text, 'NO_EXCEPTION')) {
            $this->markTestSkipped('mongodb/mongodb is installed; missing-library guard not reachable');
        }
        $this->assertSame(0, $status, $text);
        $this->assertStringContainsString('mongodb/mongodb', $text);
    }
}
