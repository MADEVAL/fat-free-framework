<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;

/**
 * Regression for the Composer classmap + base.php bootstrap interaction:
 * autoloading any extracted base/* class before base.php must not trigger a
 * "Cannot redeclare class" fatal error.
 */
final class BootstrapAutoloadTest extends TestCase
{
    public function testAutoloadedBaseClassesDoNotConflictWithBaseBootstrap(): void
    {
        $root   = dirname(__DIR__, 3);
        $script = tempnam(sys_get_temp_dir(), 'f3boot');
        $code = <<<'PHP'
<?php
require %s;
foreach (['Cache','Registry','Prefab','View','Preview','ISO'] as $class)
    if (!class_exists($class))
        throw new RuntimeException('Not autoloadable: '.$class);
require %s;
echo 'VERSION='.\Base::VERSION;
PHP;
        file_put_contents(
            $script,
            sprintf(
                $code,
                var_export($root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php', true),
                var_export($root . DIRECTORY_SEPARATOR . 'base.php', true)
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

        $this->assertSame(0, $status, implode(PHP_EOL, $output));
        $this->assertStringContainsString('VERSION=', implode(PHP_EOL, $output));
        $this->assertStringNotContainsString('Cannot redeclare', implode(PHP_EOL, $output));
    }
}
