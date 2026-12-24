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
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function chgrp;
use function chmod;
use function chown;
use function touch;

#[Group('permissions')]
class PermissionsTestCase extends TestCase
{
    use CapturesErrors;

    private Directory $root;

    protected function setUp(): void
    {
        $this->root = VfsStream::setup(
            'root',
            null,
            ['test_directory' => ['test.file' => '']],
        );
    }

    #[Test]
    public function canNotChangePermissionWhenDirectoryNotSearchable(): void
    {
        $this->root->getChild('test_directory')->chmod(0444);
        self::assertFalse(@chmod(VfsStream::url('root/test_directory/test.file'), 0777));
    }

    #[Test]
    public function canNotChangePermissionWhenFileNotOwned(): void
    {
        $this->root->getChild('test_directory')->getChild('test.file')->chown(VfsStream::OWNER_USER_1);
        self::assertFalse(@chmod(VfsStream::url('root/test_directory/test.file'), 0777));
    }

    #[Test]
    public function canNotChangeOwnerWhenDirectoryNotSearchable(): void
    {
        $this->root->getChild('test_directory')->chmod(0444);
        self::assertFalse(@chown(VfsStream::url('root/test_directory/test.file'), VfsStream::OWNER_USER_2));
    }

    #[Test]
    public function canNotChangeOwnerWhenFileNotOwned(): void
    {
        $this->root->getChild('test_directory')->getChild('test.file')->chown(VfsStream::OWNER_USER_1);
        self::assertFalse(@chown(VfsStream::url('root/test_directory/test.file'), VfsStream::OWNER_USER_2));
    }

    #[Test]
    public function canNotChangeGroupWhenDirectoryNotSearchable(): void
    {
        $this->root->getChild('test_directory')->chmod(0444);
        self::assertFalse(@chgrp(VfsStream::url('root/test_directory/test.file'), VfsStream::GROUP_USER_2));
    }

    #[Test]
    public function canNotChangeGroupWhenFileNotOwned(): void
    {
        $this->root->getChild('test_directory')->getChild('test.file')->chown(VfsStream::OWNER_USER_1);
        self::assertFalse(@chgrp(VfsStream::url('root/test_directory/test.file'), VfsStream::GROUP_USER_2));
    }

    #[Test]
    public function touchOnNonWriteableDirectoryTriggersError(): void
    {
        $this->root->chmod(0555);
        self::assertErrorTriggered(
            function (): void {
                touch($this->root->url() . '/touch.txt');
            },
            null,
            'Can not create new file in non-writable path root',
        );
    }

    #[Test]
    public function touchOnNonWriteableDirectoryDoesNotCreateFile(): void
    {
        $this->root->chmod(0555);
        self::assertFalse(@touch($this->root->url() . '/touch.txt'));
        self::assertFalse($this->root->hasChild('touch.txt'));
    }

    #[Test]
    public function canChangePermissionOfOwnFileInNonWritableDirectory(): void
    {
        $this->root->getChild('test_directory')->chmod(0555);

        self::assertTrue(chmod(VfsStream::url('root/test_directory/test.file'), 0600));
        self::assertSame(0600, $this->root->getChild('test_directory/test.file')->getPermissions());
    }

    #[Test]
    public function canChangeOwnerOfOwnFileInNonWritableDirectory(): void
    {
        $this->root->getChild('test_directory')->chmod(0555);

        self::assertTrue(chown(VfsStream::url('root/test_directory/test.file'), VfsStream::OWNER_USER_2));
        self::assertSame(VfsStream::OWNER_USER_2, $this->root->getChild('test_directory/test.file')->getOwner());
    }

    #[Test]
    public function canChangeGroupOfOwnFileInNonWritableDirectory(): void
    {
        $this->root->getChild('test_directory')->chmod(0555);

        self::assertTrue(chgrp(VfsStream::url('root/test_directory/test.file'), VfsStream::GROUP_USER_2));
        self::assertSame(VfsStream::GROUP_USER_2, $this->root->getChild('test_directory/test.file')->getGroup());
    }
}
