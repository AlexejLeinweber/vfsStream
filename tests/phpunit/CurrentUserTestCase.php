<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Directory;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function file_get_contents;
use function file_put_contents;
use function function_exists;
use function posix_getgid;
use function posix_getuid;

class CurrentUserTestCase extends TestCase
{
    private Directory $root;

    protected function setUp(): void
    {
        $this->root = VfsStream::setup();
    }

    protected function tearDown(): void
    {
        VfsStream::setCurrentUser(null);
        VfsStream::setCurrentGroup(null);
    }

    #[Test]
    public function currentUserIsTheOneSetBefore(): void
    {
        VfsStream::setCurrentUser(VfsStream::OWNER_USER_1);

        self::assertSame(VfsStream::OWNER_USER_1, VfsStream::getCurrentUser());
    }

    #[Test]
    public function settingNoUserRestoresUserOfProcess(): void
    {
        VfsStream::setCurrentUser(VfsStream::OWNER_USER_1);
        VfsStream::setCurrentUser(null);

        self::assertSame(
            function_exists('posix_getuid') ? posix_getuid() : VfsStream::OWNER_ROOT,
            VfsStream::getCurrentUser(),
        );
    }

    #[Test]
    public function currentGroupIsTheOneSetBefore(): void
    {
        VfsStream::setCurrentGroup(VfsStream::GROUP_USER_1);

        self::assertSame(VfsStream::GROUP_USER_1, VfsStream::getCurrentGroup());
    }

    #[Test]
    public function settingNoGroupRestoresGroupOfProcess(): void
    {
        VfsStream::setCurrentGroup(VfsStream::GROUP_USER_1);
        VfsStream::setCurrentGroup(null);

        self::assertSame(
            function_exists('posix_getgid') ? posix_getgid() : VfsStream::GROUP_ROOT,
            VfsStream::getCurrentGroup(),
        );
    }

    #[Test]
    public function permissionsAreCheckedForCurrentUser(): void
    {
        $file = VfsStream::newFile('private.txt', 0600)
            ->setContent('secret')
            ->chown(VfsStream::OWNER_USER_1)
            ->chgrp(VfsStream::GROUP_USER_1)
            ->at($this->root);
        VfsStream::setCurrentGroup(VfsStream::GROUP_USER_2);

        VfsStream::setCurrentUser(VfsStream::OWNER_USER_1);
        self::assertSame('secret', file_get_contents($file->url()));

        VfsStream::setCurrentUser(VfsStream::OWNER_USER_2);
        self::assertFalse(@file_get_contents($file->url()));
    }

    #[Test]
    public function permissionsAreCheckedForCurrentGroup(): void
    {
        $file = VfsStream::newFile('shared.txt', 0060)
            ->chown(VfsStream::OWNER_USER_1)
            ->chgrp(VfsStream::GROUP_USER_1)
            ->at($this->root);
        VfsStream::setCurrentUser(VfsStream::OWNER_USER_2);

        VfsStream::setCurrentGroup(VfsStream::GROUP_USER_1);
        self::assertSame(3, file_put_contents($file->url(), 'foo'));

        VfsStream::setCurrentGroup(VfsStream::GROUP_USER_2);
        self::assertFalse(@file_put_contents($file->url(), 'bar'));
        self::assertSame('foo', $file->content());
    }
}
