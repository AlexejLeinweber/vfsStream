<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function file_put_contents;
use function mkdir;

/**
 * Test for umask settings.
 */
#[Group('permissions')]
#[Group('umask')]
class VfsStreamUmaskTestCase extends TestCase
{
    protected function setUp(): void
    {
        VfsStream::umask(0000);
    }

    protected function tearDown(): void
    {
        VfsStream::umask(0000);
    }

    #[Test]
    public function gettingUmaskSettingDoesNotChangeUmaskSetting(): void
    {
        self::assertSame(0000, VfsStream::umask());
    }

    #[Test]
    public function changingUmaskSettingReturnsOldUmaskSetting(): void
    {
        self::assertSame(0000, VfsStream::umask(0022));
    }

    #[Test]
    public function createFileWithDefaultUmaskSetting(): void
    {
        $file = VfsStream::newFile('foo');
        self::assertSame(0666, $file->getPermissions());
    }

    #[Test]
    public function createFileWithDifferentUmaskSetting(): void
    {
        VfsStream::umask(0022);
        $file = VfsStream::newFile('foo');
        self::assertSame(0644, $file->getPermissions());
    }

    #[Test]
    public function createDirectoryWithDefaultUmaskSetting(): void
    {
        $directory = VfsStream::newDirectory('foo');
        self::assertSame(0777, $directory->getPermissions());
    }

    #[Test]
    public function createDirectoryWithDifferentUmaskSetting(): void
    {
        VfsStream::umask(0022);
        $directory = VfsStream::newDirectory('foo');
        self::assertSame(0755, $directory->getPermissions());
    }

    #[Test]
    public function createFileUsingStreamWithDefaultUmaskSetting(): void
    {
        $root = VfsStream::setup();
        file_put_contents(VfsStream::url('root/newfile.txt'), 'file content');
        self::assertSame(0666, $root->getChild('newfile.txt')->getPermissions());
    }

    #[Test]
    public function createFileUsingStreamWithDifferentUmaskSetting(): void
    {
        $root = VfsStream::setup();
        VfsStream::umask(0022);
        file_put_contents(VfsStream::url('root/newfile.txt'), 'file content');
        self::assertSame(0644, $root->getChild('newfile.txt')->getPermissions());
    }

    #[Test]
    public function createDirectoryUsingStreamWithDefaultUmaskSetting(): void
    {
        $root = VfsStream::setup();
        mkdir(VfsStream::url('root/newdir'));
        self::assertSame(0777, $root->getChild('newdir')->getPermissions());
    }

    #[Test]
    public function createDirectoryUsingStreamWithDifferentUmaskSetting(): void
    {
        $root = VfsStream::setup();
        VfsStream::umask(0022);
        mkdir(VfsStream::url('root/newdir'));
        self::assertSame(0755, $root->getChild('newdir')->getPermissions());
    }

    #[Test]
    public function createDirectoryUsingStreamWithExplicit0(): void
    {
        $root = VfsStream::setup();
        VfsStream::umask(0022);
        mkdir(VfsStream::url('root/newdir'), 0000);
        self::assertSame(0000, $root->getChild('newdir')->getPermissions());
    }

    #[Test]
    public function createDirectoryUsingStreamWithDifferentUmaskSettingButExplicit0777(): void
    {
        $root = VfsStream::setup();
        VfsStream::umask(0022);
        mkdir(VfsStream::url('root/newdir'), 0777);
        self::assertSame(0755, $root->getChild('newdir')->getPermissions());
    }

    #[Test]
    public function createDirectoryUsingStreamWithDifferentUmaskSettingButExplicitModeRequestedByCall(): void
    {
        $root = VfsStream::setup();
        VfsStream::umask(0022);
        mkdir(VfsStream::url('root/newdir'), 0700);
        self::assertSame(0700, $root->getChild('newdir')->getPermissions());
    }

    #[Test]
    public function defaultUmaskSettingDoesNotInfluenceSetup(): void
    {
        $root = VfsStream::setup();
        self::assertSame(0777, $root->getPermissions());
    }

    #[Test]
    public function umaskSettingShouldBeRespectedBySetup(): void
    {
        VfsStream::umask(0022);
        $root = VfsStream::setup();
        self::assertSame(0755, $root->getPermissions());
    }
}
