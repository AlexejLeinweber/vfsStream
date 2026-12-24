<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Container;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function fclose;
use function fopen;
use function stream_set_blocking;
use function stream_set_read_buffer;
use function stream_set_timeout;
use function stream_set_write_buffer;

class StreamWrapperSetOptionTestCase extends TestCase
{
    protected Container $root;

    protected function setUp(): void
    {
        $this->root = VfsStream::setup();
        VfsStream::newFile('foo.txt')->at($this->root);
    }

    #[Test]
    public function setBlockingSucceeds(): void
    {
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        self::assertTrue(stream_set_blocking($fp, true));
        fclose($fp);
    }

    #[Test]
    public function removeBlockingSucceeds(): void
    {
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        self::assertTrue(stream_set_blocking($fp, false));
        fclose($fp);
    }

    #[Test]
    public function setReadBufferSucceeds(): void
    {
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        self::assertSame(0, stream_set_read_buffer($fp, 0));
        fclose($fp);
    }

    #[Test]
    public function setTimeoutDoesNotWork(): void
    {
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        self::assertFalse(stream_set_timeout($fp, 1));
        fclose($fp);
    }

    #[Test]
    public function setWriteBufferDoesNotWork(): void
    {
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        self::assertSame(-1, stream_set_write_buffer($fp, 512));
        fclose($fp);
    }
}
