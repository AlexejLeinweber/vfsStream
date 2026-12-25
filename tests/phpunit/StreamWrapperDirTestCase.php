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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

use function dir;
use function file_exists;
use function file_get_contents;
use function is_dir;
use function mkdir;
use function opendir;
use function rmdir;
use function stat;
use function unlink;

use const E_USER_WARNING;

class StreamWrapperDirTestCase extends StreamWrapperBaseTestCase
{
    use CapturesErrors;

    /** @return string[][] */
    public static function newRoots(): array
    {
        return [
            ['another'],
            ['another/more'],
        ];
    }

    #[Test]
    #[DataProvider('newRoots')]
    public function mkdirDoesNotOverwriteExistingRoot(string $newRoot): void
    {
        self::assertErrorTriggered(
            static function () use ($newRoot): void {
                self::assertFalse(mkdir(VfsStream::url($newRoot), 0777, true));
            },
            E_USER_WARNING,
            'mkdir(): No such file or directory',
        );
        self::assertSame($this->root, StreamWrapper::getRoot());
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirNonRecursivelyIsRejectedWhenNotSpecified(): void
    {
        self::assertErrorTriggered(
            function (): void {
                self::assertFalse(mkdir($this->subdir->url() . '/another/more'));
            },
            E_USER_WARNING,
            'mkdir(): No such file or directory',
        );
        self::assertFalse($this->root->hasChild('another'));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirNonRecursivelyForSingleDirectory(): void
    {
        self::assertTrue(mkdir($this->root->url() . '/another'));
        self::assertTrue($this->root->hasChild('another'));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirNonRecursivelyWithDefaultPermissions(): void
    {
        self::assertTrue(mkdir($this->root->url() . '/another'));
        self::assertSame(0777, $this->root->getChild('another')->getPermissions());
    }

    /** @return string[][] */
    public static function mkdirChildren(): array
    {
        return [['another'], ['another/more']];
    }

    #[Test]
    #[DataProvider('mkdirChildren')]
    #[Group('permissions')]
    public function mkdirRecursively(string $child): void
    {
        self::assertTrue(mkdir($this->root->url() . '/another/more', 0775, true));
        self::assertTrue($this->root->hasChild($child));
        self::assertSame(0775, $this->root->getChild($child)->getPermissions());
    }

    #[Test]
    public function mkdirWithDots(): void
    {
        self::assertTrue(mkdir($this->root->url() . '/another/../more/.', 0777, true));
        self::assertTrue($this->root->hasChild('more'));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirWithoutRootCreatesNewRoot(): void
    {
        StreamWrapper::register();
        self::assertTrue(@mkdir(VfsStream::url('root')));
        $root = StreamWrapper::getRoot();
        self::assertSame('root', $root->getName());
        self::assertSame(0777, $root->getPermissions());
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirWithoutRootCreatesNewRootDifferentPermissions(): void
    {
        StreamWrapper::register();
        self::assertTrue(@mkdir(VfsStream::url('root'), 0755));
        $root = StreamWrapper::getRoot();
        self::assertSame('root', $root->getName());
        self::assertSame(0755, $root->getPermissions());
    }

    #[Test]
    public function mkdirOnExistingFileReturnsFalse(): void
    {
        self::assertErrorTriggered(
            function (): void {
                self::assertFalse(mkdir($this->fileInSubdir->url() . '/another/more', 0777, true));
            },
            E_USER_WARNING,
            'mkdir(): Not a directory',
        );
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirDirCanNotCreateNewDirInNonWritingDirectory(): void
    {
        VfsStream::newDirectory('restrictedFolder', 0000)->at($this->root);
        self::assertErrorTriggered(
            static function (): void {
                self::assertFalse(mkdir(VfsStream::url('root/restrictedFolder/newFolder')));
            },
            E_USER_WARNING,
            'mkdir(): Permission denied',
        );
        self::assertFalse($this->root->hasChild('restrictedFolder/newFolder'));
    }

    #[Test]
    public function mkDirShouldNotOverwriteExistingDirectories(): void
    {
        $dir = VfsStream::url('root/dir');
        self::assertTrue(mkdir($dir));
        self::assertFalse(@mkdir($dir));
    }

    #[Test]
    public function mkDirShouldNotOverwriteExistingDirectoriesAndTriggerE_USER_WARNING(): void
    {
        $dir = VfsStream::url('root/dir');
        mkdir($dir);
        self::assertErrorTriggered(
            static function () use ($dir): void {
                mkdir($dir);
            },
            E_USER_WARNING,
            'mkdir(): Path vfs://root/dir exists',
        );
    }

    #[Test]
    public function mkDirShouldNotOverwriteExistingFiles(): void
    {
        self::assertFalse(@mkdir($this->fileInRoot->url()));
    }

    #[Test]
    public function mkDirShouldNotOverwriteExistingFilesAndTriggerE_USER_WARNING(): void
    {
        self::assertErrorTriggered(
            function (): void {
                mkdir($this->fileInRoot->url());
            },
            E_USER_WARNING,
            'mkdir(): Path vfs://root/file2 exists',
        );
    }

    #[Test]
    public function allowsRecursiveMkDirWithDirectoryName0(): void
    {
        $subdir = VfsStream::url('root/a/0');
        mkdir($subdir, 0777, true);
        self::assertDirectoryExists($subdir);
    }

    #[Test]
    #[Group('permissions')]
    public function canNotIterateOverNonReadableDirectory(): void
    {
        $restricted = VfsStream::newDirectory('restrictedFolder', 0000)->at($this->root);
        self::assertFalse(@opendir($restricted->url()));
        self::assertFalse(@dir($restricted->url()));
    }

    /** @return string[][] */
    public static function directories(): array
    {
        return [
            [VfsStream::url('root')],
            [VfsStream::url('root') . '/.'],
            [VfsStream::url('root/subdir')],
            [VfsStream::url('root/subdir') . '/.'],
        ];
    }

    #[Test]
    #[DataProvider('directories')]
    public function is_dirReturnsTrueForDirectories(string $directory): void
    {
        self::assertTrue(is_dir($directory));
    }

    /** @return string[][] */
    public static function nonDirectories(): array
    {
        return [
            [VfsStream::url('root/subdir/file1.txt')],
            [VfsStream::url('root/file2')],
            [VfsStream::url('root/annother')],
        ];
    }

    #[Test]
    #[DataProvider('nonDirectories')]
    public function is_dirReturnsFalseForFilesAndNonExistingDirectories(string $file): void
    {
        self::assertFalse(is_dir($file));
    }

    #[Test]
    public function canNotUnlinkDirectoryWithoutRoot(): void
    {
        StreamWrapper::register();
        self::assertFalse(@rmdir(VfsStream::url('root')));
    }

    #[Test]
    public function rmdirCanNotRemoveFiles(): void
    {
        self::assertErrorTriggered(
            function (): void {
                self::assertFalse(rmdir($this->fileInSubdir->url()));
            },
            E_USER_WARNING,
            'rmdir(vfs://root/subdir/file1): Not a directory',
        );
    }

    #[Test]
    public function rmdirCanNotRemoveNonExistingDirectory(): void
    {
        self::assertErrorTriggered(
            function (): void {
                self::assertFalse(rmdir($this->root->url() . '/another'));
            },
            E_USER_WARNING,
            'rmdir(vfs://root/another): No such file or directory',
        );
    }

    #[Test]
    public function rmdirCanNotRemoveNonEmptyDirectory(): void
    {
        self::assertErrorTriggered(
            function (): void {
                self::assertFalse(rmdir($this->root->url()));
            },
            E_USER_WARNING,
            'rmdir(vfs://root): Directory not empty',
        );
    }

    #[Test]
    public function rmdirCanRemoveEmptyDirectory(): void
    {
        VfsStream::newDirectory('empty')->at($this->root);
        self::assertTrue(rmdir($this->root->url() . '/empty'));
        self::assertFalse($this->root->hasChild('empty'));
    }

    #[Test]
    public function rmdirCanRemoveEmptyDirectoryWithDot(): void
    {
        VfsStream::newDirectory('empty')->at($this->root);
        self::assertTrue(rmdir($this->root->url() . '/empty/.'));
        self::assertFalse($this->root->hasChild('empty'));
    }

    #[Test]
    public function rmdirCanRemoveEmptyRoot(): void
    {
        $this->root->removeChild('subdir');
        $this->root->removeChild('file2');
        self::assertTrue(rmdir($this->root->url()));
        self::assertFalse(file_exists($this->root->url())); // make sure statcache was cleared
        self::assertNull(StreamWrapper::getRoot());
    }

    #[Test]
    #[Group('permissions')]
    public function rmdirDirCanNotRemoveDirFromNonWritingDirectory(): void
    {
        $nonRemovable = VfsStream::newDirectory('nonRemovableFolder')->at($this->root);
        $this->root->chmod(0555);
        self::assertErrorTriggered(
            static function () use ($nonRemovable): void {
                self::assertFalse(rmdir($nonRemovable->url()));
            },
            E_USER_WARNING,
            'rmdir(vfs://root/nonRemovableFolder): Permission denied',
        );
        self::assertTrue($this->root->hasChild('nonRemovableFolder'));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirFailsInDirectoryNotWritableForCurrentUser(): void
    {
        $this->root->chmod(0770)
            ->chgrp(VfsStream::GROUP_USER_1)
            ->chown(VfsStream::OWNER_USER_1);
        self::assertErrorTriggered(
            static function (): void {
                self::assertFalse(mkdir(VfsStream::url('root/doesNotWork')));
            },
            E_USER_WARNING,
            'mkdir(): Permission denied',
        );
        self::assertFalse($this->root->hasChild('doesNotWork'));
    }

    #[Test]
    public function accessWithDoubleDotReturnsCorrectContent(): void
    {
        self::assertSame('file 2', file_get_contents(VfsStream::url('root/subdir/../file2')));
    }

    #[Test]
    public function accessWithExcessDoubleDotsReturnsCorrectContent(): void
    {
        self::assertSame('file 2', file_get_contents(VfsStream::url('root/../../../../subdir/../file2')));
    }

    #[Test]
    public function alwaysResolvesRootDirectoryAsOwnParentWithDoubleDot(): void
    {
        $this->root->chown(VfsStream::OWNER_USER_1);
        self::assertTrue(is_dir(VfsStream::url('root/..')));
        $stat = stat(VfsStream::url('root/..'));
        self::assertSame(VfsStream::OWNER_USER_1, $stat['uid']);
    }

    #[Test]
    public function unlinkCanNotRemoveNonEmptyDirectory(): void
    {
        self::assertErrorTriggered(
            function (): void {
                self::assertFalse(unlink($this->subdir->url()));
            },
            null,
            'unlink(vfs://root/subdir): Operation not permitted',
        );
        self::assertDirectoryExists($this->subdir->url());
    }

    #[Test]
    public function unlinkCanNotRemoveEmptyDirectory(): void
    {
        $url = VfsStream::newDirectory('empty')->at($this->root)->url();
        self::assertErrorTriggered(
            static function () use ($url): void {
                self::assertFalse(unlink($url));
            },
            null,
            'unlink(vfs://root/empty): Operation not permitted',
        );
        self::assertDirectoryExists($this->root->url() . '/empty');
    }

    #[Test]
    public function canCreateFolderOfSameNameAsParentFolder(): void
    {
        $root = VfsStream::setup('testFolder');
        mkdir(VfsStream::url('testFolder') . '/testFolder/subTestFolder', 0777, true);
        self::assertTrue(file_exists(VfsStream::url('testFolder/testFolder/subTestFolder/.')));
    }

    #[Test]
    public function canRetrieveFolderOfSameNameAsParentFolder(): void
    {
        $root = VfsStream::setup('testFolder');
        mkdir(VfsStream::url('testFolder') . '/testFolder/subTestFolder', 0777, true);
        self::assertTrue($root->hasChild('testFolder'));
        self::assertNotNull($root->getChild('testFolder'));
    }
}
