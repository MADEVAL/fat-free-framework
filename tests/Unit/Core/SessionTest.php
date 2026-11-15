<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use Cache;
use PHPUnit\Framework\TestCase;
use Session;

/**
 * Cache-backed Session handler (root session.php). The constructor is skipped
 * so the PHP session machinery is not touched; handler methods are exercised
 * directly with a folder cache.
 */
final class SessionTest extends TestCase
{
    private string $dir;
    private Cache $cache;
    private SessionHarness $session;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'f3session-' . uniqid() . DIRECTORY_SEPARATOR;
        mkdir($this->dir, 0777, true);
        $this->cache   = new Cache('folder=' . $this->dir);
        $this->session = new SessionHarness($this->cache);
    }

    protected function tearDown(): void
    {
        \Registry::clear(Cache::class);
        foreach (glob($this->dir . '*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->dir);
    }

    public function testWriteReadRoundTrip(): void
    {
        $this->assertTrue($this->session->write('sid1', 'payload'));
        $this->assertSame('payload', $this->session->read('sid1'));
        $this->assertSame('sid1', $this->session->sid());
    }

    public function testReadUnknownSessionReturnsEmptyString(): void
    {
        $this->assertSame('', $this->session->read('missing'));
    }

    public function testStampAndMetadata(): void
    {
        $this->session->write('sid2', 'x');
        $this->session->read('sid2');
        $this->assertIsInt($this->session->stamp());
        $this->assertSame('1.2.3.4', $this->session->ip());
        $this->assertSame('test-agent', $this->session->agent());
    }

    public function testDestroyRemovesSession(): void
    {
        $this->session->write('sid3', 'x');
        $this->assertTrue($this->session->destroy('sid3'));
        $this->assertSame('', $this->session->read('sid3'));
    }

    public function testGcClearsCacheEntries(): void
    {
        $this->session->write('sid4', 'x');
        $this->assertTrue($this->session->gc(3600));
        $this->assertSame('', $this->session->read('sid4'));
    }

    public function testCsrfTokenIsStableAndNonEmpty(): void
    {
        $this->session->setCsrf('token123');
        $this->assertSame('token123', $this->session->csrf());
    }
}

final class SessionHarness extends Session
{
    public function __construct(Cache $cache)
    {
        $this->_cache  = $cache;
        $this->_ip     = '1.2.3.4';
        $this->_agent  = 'test-agent';
    }

    public function setCsrf(string $token): void
    {
        $this->_csrf = $token;
    }
}
