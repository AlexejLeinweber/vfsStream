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

/**
 * Test for permissions related functionality.
 */
#[Group('permissions')]
class PermissionsTestCase extends TestCase
{
    use CapturesErrors;

    private Directory $root;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->root = VfsStream::setup(
            'root',
            null,
            ['test_directory' => ['test.file' => '']],
        );
    }

    #[Test]
    public function canNotChangePermissionWhenDirectoryNotWriteable(): void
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
    public function canNotChangeOwnerWhenDirectoryNotWriteable(): void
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
    public function canNotChangeGroupWhenDirectoryNotWriteable(): void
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
}
