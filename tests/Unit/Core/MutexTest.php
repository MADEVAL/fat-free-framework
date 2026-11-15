<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;

/**
 * Base::mutex(): re-entrancy, exception safety, stale-lock handling and a
 * bounded wait instead of an endless busy loop.
 */
final class MutexTest extends TestCase
{
    private \Base $f3;
    private string $dir;
    private mixed $prevTemp;
    private mixed $prevTtl;

    protected function setUp(): void
    {
        $this->f3       = \Base::instance();
        $this->dir      = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'f3mutex-' . uniqid() . DIRECTORY_SEPARATOR;
        $this->prevTemp = $this->f3->get('TEMP');
        $this->prevTtl  = $this->f3->get('MUTEX_TTL');
        mkdir($this->dir, 0777, true);
        $this->f3->set('TEMP', $this->dir);
    }

    protected function tearDown(): void
    {
        $this->f3->set('TEMP', $this->prevTemp);
        if ($this->prevTtl === null) {
            $this->f3->clear('MUTEX_TTL');
        } else {
            $this->f3->set('MUTEX_TTL', $this->prevTtl);
        }
        foreach (glob($this->dir . '*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->dir);
    }

    public function testRunsCallbackAndReleasesLock(): void
    {
        $this->assertSame('done', $this->f3->mutex('t1', fn () => 'done'));
        $this->assertSame([], glob($this->dir . '*.lock') ?: []);
    }

    public function testReentrantCallDoesNotDeadlock(): void
    {
        $f3 = $this->f3;
        $out = $f3->mutex('t2', function () use ($f3) {
            return $f3->mutex('t2', fn () => 'inner');
        });
        $this->assertSame('inner', $out);
        $this->assertSame([], glob($this->dir . '*.lock') ?: []);
    }

    public function testExceptionReleasesLock(): void
    {
        $f3 = $this->f3;
        try {
            $f3->mutex('t3', function (): void {
                throw new \RuntimeException('boom');
            });
            $this->fail('Expected exception was not thrown');
        } catch (\RuntimeException $e) {
            $this->assertSame('boom', $e->getMessage());
        }
        $this->assertSame([], glob($this->dir . '*.lock') ?: []);
        // Lock is reusable after the failed attempt.
        $this->assertSame('again', $f3->mutex('t3', fn () => 'again'));
    }

    public function testStaleLockIsRemoved(): void
    {
        $lock = $this->lockPath('t4');
        file_put_contents($lock, '');
        touch($lock, 0);
        clearstatcache(true, $lock);

        $this->assertSame('ok', $this->f3->mutex('t4', fn () => 'ok'));
        $this->assertFileDoesNotExist($lock);
    }

    public function testWaitsAreBoundedByTtl(): void
    {
        $this->f3->set('MUTEX_TTL', 1);
        $lock = $this->lockPath('t5');
        file_put_contents($lock, '');
        // A lock from the future can never be considered stale.
        touch($lock, time() + 3600);
        clearstatcache(true, $lock);

        $start = microtime(true);
        try {
            $this->f3->mutex('t5', fn () => 'never');
            $this->fail('Expected mutex timeout');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('t5', $e->getMessage());
        }
        $this->assertLessThan(5.0, microtime(true) - $start);
    }

    private function lockPath(string $id): string
    {
        return $this->dir . $this->f3->get('SEED') . '.' . $this->f3->hash($id) . '.lock';
    }
}
