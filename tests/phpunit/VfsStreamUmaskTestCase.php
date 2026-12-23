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

use function bovigo\assert\assertThat;
use function bovigo\assert\predicate\equals;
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
        assertThat(VfsStream::umask(), equals(0000));
    }

    #[Test]
    public function changingUmaskSettingReturnsOldUmaskSetting(): void
    {
        assertThat(VfsStream::umask(0022), equals(0000));
    }

    #[Test]
    public function createFileWithDefaultUmaskSetting(): void
    {
        $file = VfsStream::newFile('foo');
        assertThat($file->getPermissions(), equals(0666));
    }

    #[Test]
    public function createFileWithDifferentUmaskSetting(): void
    {
        VfsStream::umask(0022);
        $file = VfsStream::newFile('foo');
        assertThat($file->getPermissions(), equals(0644));
    }

    #[Test]
    public function createDirectoryWithDefaultUmaskSetting(): void
    {
        $directory = VfsStream::newDirectory('foo');
        assertThat($directory->getPermissions(), equals(0777));
    }

    #[Test]
    public function createDirectoryWithDifferentUmaskSetting(): void
    {
        VfsStream::umask(0022);
        $directory = VfsStream::newDirectory('foo');
        assertThat($directory->getPermissions(), equals(0755));
    }

    #[Test]
    public function createFileUsingStreamWithDefaultUmaskSetting(): void
    {
        $root = VfsStream::setup();
        file_put_contents(VfsStream::url('root/newfile.txt'), 'file content');
        assertThat($root->getChild('newfile.txt')->getPermissions(), equals(0666));
    }

    #[Test]
    public function createFileUsingStreamWithDifferentUmaskSetting(): void
    {
        $root = VfsStream::setup();
        VfsStream::umask(0022);
        file_put_contents(VfsStream::url('root/newfile.txt'), 'file content');
        assertThat($root->getChild('newfile.txt')->getPermissions(), equals(0644));
    }

    #[Test]
    public function createDirectoryUsingStreamWithDefaultUmaskSetting(): void
    {
        $root = VfsStream::setup();
        mkdir(VfsStream::url('root/newdir'));
        assertThat($root->getChild('newdir')->getPermissions(), equals(0777));
    }

    #[Test]
    public function createDirectoryUsingStreamWithDifferentUmaskSetting(): void
    {
        $root = VfsStream::setup();
        VfsStream::umask(0022);
        mkdir(VfsStream::url('root/newdir'));
        assertThat($root->getChild('newdir')->getPermissions(), equals(0755));
    }

    #[Test]
    public function createDirectoryUsingStreamWithExplicit0(): void
    {
        $root = VfsStream::setup();
        VfsStream::umask(0022);
        mkdir(VfsStream::url('root/newdir'), 0000);
        assertThat($root->getChild('newdir')->getPermissions(), equals(0000));
    }

    #[Test]
    public function createDirectoryUsingStreamWithDifferentUmaskSettingButExplicit0777(): void
    {
        $root = VfsStream::setup();
        VfsStream::umask(0022);
        mkdir(VfsStream::url('root/newdir'), 0777);
        assertThat($root->getChild('newdir')->getPermissions(), equals(0755));
    }

    #[Test]
    public function createDirectoryUsingStreamWithDifferentUmaskSettingButExplicitModeRequestedByCall(): void
    {
        $root = VfsStream::setup();
        VfsStream::umask(0022);
        mkdir(VfsStream::url('root/newdir'), 0700);
        assertThat($root->getChild('newdir')->getPermissions(), equals(0700));
    }

    #[Test]
    public function defaultUmaskSettingDoesNotInfluenceSetup(): void
    {
        $root = VfsStream::setup();
        assertThat($root->getPermissions(), equals(0777));
    }

    #[Test]
    public function umaskSettingShouldBeRespectedBySetup(): void
    {
        VfsStream::umask(0022);
        $root = VfsStream::setup();
        assertThat($root->getPermissions(), equals(0755));
    }
}
