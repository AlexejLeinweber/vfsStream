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

use function dir;
use function fopen;
use function mkdir;
use function rename;
use function restore_error_handler;
use function set_error_handler;
use function unlink;

class StreamWrapperWithoutRootTestCase extends TestCase
{
    protected function setUp(): void
    {
        StreamWrapper::register();
    }

    #[Test]
    public function canNotOpenDirectory(): void
    {
        self::assertFalse(@dir(VfsStream::url('foo')));
    }

    #[Test]
    public function canNotUnlink(): void
    {
        self::assertFalse(@unlink(VfsStream::url('foo')));
    }

    #[Test]
    public function canNotOpen(): void
    {
        self::assertFalse(@fopen(VfsStream::url('foo'), 'r'));
    }

    #[Test]
    public function canNotRename(): void
    {
        self::assertFalse(@rename(VfsStream::url('foo'), VfsStream::url('bar')));
    }

    #[Test]
    public function canNotCreateNestedDirectoriesWithoutRecursiveFlag(): void
    {
        self::assertFalse(@mkdir(VfsStream::url('foo/bar')));
        self::assertNull(StreamWrapper::getRoot());
    }

    #[Test]
    public function createsNestedDirectoriesWithRecursiveFlag(): void
    {
        self::assertTrue(mkdir(VfsStream::url('foo/bar'), 0777, true));
        self::assertDirectoryExists(VfsStream::url('foo/bar'));
    }

    #[Test]
    public function nestedDirectoryWithoutRecursiveFlagIsReported(): void
    {
        $messages = [];
        set_error_handler(static function (int $level, string $message) use (&$messages): bool {
            $messages[] = $message;

            return true;
        });
        try {
            mkdir(VfsStream::url('foo/bar'));
        } finally {
            restore_error_handler();
        }

        self::assertSame(['mkdir(): No such file or directory'], $messages);
    }
}
