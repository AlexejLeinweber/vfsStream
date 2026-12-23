<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\assertFalse;
use function dir;
use function fopen;
use function rename;
use function unlink;

/**
 * Test for Alein\VfsStream\StreamWrapper.
 */
class StreamWrapperWithoutRootTestCase extends TestCase
{
    /**
     * set up test environment but without root
     */
    protected function setUp(): void
    {
        StreamWrapper::register();
    }

    /** @test */
    #[Test]
    public function canNotOpenDirectory(): void
    {
        assertFalse(@dir(VfsStream::url('foo')));
    }

    /** @test */
    #[Test]
    public function canNotUnlink(): void
    {
        assertFalse(@unlink(VfsStream::url('foo')));
    }

    /** @test */
    #[Test]
    public function canNotOpen(): void
    {
        assertFalse(@fopen(VfsStream::url('foo'), 'r'));
    }

    /** @test */
    #[Test]
    public function canNotRename(): void
    {
        assertFalse(@rename(VfsStream::url('foo'), VfsStream::url('bar')));
    }
}
