<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;

/**
 * Base::write(): atomic replacement for normal writes, append preserved.
 */
final class WriteTest extends TestCase
{
    private \Base $f3;
    private string $dir;

    protected function setUp(): void
    {
        $this->f3  = \Base::instance();
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'f3write-' . uniqid() . DIRECTORY_SEPARATOR;
        mkdir($this->dir, 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->dir);
    }

    public function testWriteReturnsByteCountAndLeavesNoTempFiles(): void
    {
        $file = $this->dir . 'data.txt';
        $this->assertSame(5, $this->f3->write($file, 'hello'));
        $this->assertSame('hello', file_get_contents($file));
        $this->assertSame([], glob($file . '.*.tmp') ?: []);
    }

    public function testWriteReplacesExistingContentAtomically(): void
    {
        $file = $this->dir . 'data.txt';
        file_put_contents($file, str_repeat('x', 1024));
        $this->assertSame(3, $this->f3->write($file, 'new'));
        $this->assertSame('new', file_get_contents($file));
    }

    public function testAppendKeepsContent(): void
    {
        $file = $this->dir . 'log.txt';
        $this->f3->write($file, "one\n", true);
        $this->assertSame(4, $this->f3->write($file, "two\n", true));
        $this->assertSame("one\ntwo\n", file_get_contents($file));
    }

    public function testWriteIntoMissingDirectoryFails(): void
    {
        $file = $this->dir . 'missing' . DIRECTORY_SEPARATOR . 'data.txt';
        $this->assertFalse($this->f3->write($file, 'data'));
        $this->assertFileDoesNotExist($file);
    }
}
