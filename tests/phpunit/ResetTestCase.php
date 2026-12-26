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

use function file_put_contents;
use function function_exists;
use function posix_getgid;
use function posix_getuid;

class ResetTestCase extends TestCase
{
    protected function setUp(): void
    {
        VfsStream::setup();
    }

    #[Test]
    public function resetRemovesRootDirectory(): void
    {
        VfsStream::reset();

        self::assertNull(StreamWrapper::getRoot());
    }

    #[Test]
    public function resetRemovesQuota(): void
    {
        VfsStream::setQuota(1);

        VfsStream::reset();
        VfsStream::setup();

        self::assertSame(3, file_put_contents(VfsStream::url('root/file.txt'), 'abc'));
    }

    #[Test]
    public function resetRestoresUmask(): void
    {
        VfsStream::umask(0022);

        VfsStream::reset();

        self::assertSame(0000, VfsStream::umask());
    }

    #[Test]
    public function resetEnablesDotfiles(): void
    {
        VfsStream::disableDotfiles();

        VfsStream::reset();

        self::assertTrue(VfsStream::dotfilesEnabled());
    }

    #[Test]
    public function resetRestoresUserAndGroupOfProcess(): void
    {
        VfsStream::setCurrentUser(VfsStream::OWNER_USER_2);
        VfsStream::setCurrentGroup(VfsStream::GROUP_USER_2);

        VfsStream::reset();

        self::assertSame(
            function_exists('posix_getuid') ? posix_getuid() : VfsStream::OWNER_ROOT,
            VfsStream::getCurrentUser(),
        );
        self::assertSame(
            function_exists('posix_getgid') ? posix_getgid() : VfsStream::GROUP_ROOT,
            VfsStream::getCurrentGroup(),
        );
    }

    #[Test]
    public function streamWrapperStaysRegistered(): void
    {
        VfsStream::reset();
        StreamWrapper::setRoot(VfsStream::newDirectory('other'));

        self::assertDirectoryExists(VfsStream::url('other'));
    }
}
