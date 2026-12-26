<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\PHPUnit;

use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function function_exists;
use function posix_getuid;

/**
 * Relies on the extension being registered in phpunit.xml.dist: the second test runs after the first one changed
 * the global state of vfsStream without restoring it.
 */
class ResetExtensionTestCase extends TestCase
{
    #[Test]
    public function changesGlobalState(): void
    {
        VfsStream::setup();
        VfsStream::umask(0022);
        VfsStream::disableDotfiles();
        VfsStream::setCurrentUser(VfsStream::OWNER_USER_2);

        self::assertNotNull(StreamWrapper::getRoot());
    }

    #[Test]
    #[Depends('changesGlobalState')]
    public function globalStateIsResetAfterEachTest(): void
    {
        self::assertNull(StreamWrapper::getRoot());
        self::assertSame(0000, VfsStream::umask());
        self::assertTrue(VfsStream::dotfilesEnabled());
        self::assertSame(
            function_exists('posix_getuid') ? posix_getuid() : VfsStream::OWNER_ROOT,
            VfsStream::getCurrentUser(),
        );
    }
}
