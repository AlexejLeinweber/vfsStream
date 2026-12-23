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
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\assertFalse;
use function bovigo\assert\assertThat;
use function bovigo\assert\predicate\equals;
use function fclose;
use function fopen;
use function stream_set_blocking;
use function stream_set_timeout;
use function stream_set_write_buffer;

/**
 * Test for stream_set_option() implementation.
 *
 * @see    https://github.com/mikey179/vfsStream/issues/15
 *
 * @since  0.10.0
 * @group  issue_15
 */
#[Group('issue_15')]
class StreamWrapperSetOptionTestCase extends TestCase
{
    /**
     * root directory
     */
    protected Container $root;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->root = VfsStream::setup();
        VfsStream::newFile('foo.txt')->at($this->root);
    }

    /** @test */
    #[Test]
    public function setBlockingDoesNotWork(): void
    {
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        assertFalse(stream_set_blocking($fp, true));
        fclose($fp);
    }

    /** @test */
    #[Test]
    public function removeBlockingDoesNotWork(): void
    {
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        assertFalse(stream_set_blocking($fp, false));
        fclose($fp);
    }

    /** @test */
    #[Test]
    public function setTimeoutDoesNotWork(): void
    {
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        assertFalse(stream_set_timeout($fp, 1));
        fclose($fp);
    }

    /** @test */
    #[Test]
    public function setWriteBufferDoesNotWork(): void
    {
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        assertThat(stream_set_write_buffer($fp, 512), equals(-1));
        fclose($fp);
    }
}
