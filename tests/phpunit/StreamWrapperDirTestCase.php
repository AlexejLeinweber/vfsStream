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

use function bovigo\assert\assertFalse;
use function bovigo\assert\assertNotNull;
use function bovigo\assert\assertNull;
use function bovigo\assert\assertThat;
use function bovigo\assert\assertTrue;
use function bovigo\assert\expect;
use function bovigo\assert\predicate\equals;
use function bovigo\assert\predicate\isExistingDirectory;
use function bovigo\assert\predicate\isSameAs;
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

/**
 * Test for Alein\VfsStream\StreamWrapper around mkdir().
 */
class StreamWrapperDirTestCase extends StreamWrapperBaseTestCase
{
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
        assertFalse(mkdir(VfsStream::url($newRoot), 0777, true));
        assertThat(StreamWrapper::getRoot(), isSameAs($this->root));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirNonRecursivelyIsRejectedWhenNotSpecified(): void
    {
        assertFalse(mkdir($this->subdir->url() . '/another/more'));
        assertFalse($this->root->hasChild('another'));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirNonRecursivelyForSingleDirectory(): void
    {
        assertTrue(mkdir($this->root->url() . '/another'));
        assertTrue($this->root->hasChild('another'));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirNonRecursivelyWithDefaultPermissions(): void
    {
        assertTrue(mkdir($this->root->url() . '/another'));
        assertThat($this->root->getChild('another')->getPermissions(), equals(0777));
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
        assertTrue(mkdir($this->root->url() . '/another/more', 0775, true));
        assertTrue($this->root->hasChild($child));
        assertThat($this->root->getChild($child)->getPermissions(), equals(0775));
    }

    #[Test]
    public function mkdirWithDots(): void
    {
        assertTrue(mkdir($this->root->url() . '/another/../more/.', 0777, true));
        assertTrue($this->root->hasChild('more'));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirWithoutRootCreatesNewRoot(): void
    {
        StreamWrapper::register();
        assertTrue(@mkdir(VfsStream::url('root')));
        $root = StreamWrapper::getRoot();
        assertThat($root->getName(), equals('root'));
        assertThat($root->getPermissions(), equals(0777));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirWithoutRootCreatesNewRootDifferentPermissions(): void
    {
        StreamWrapper::register();
        assertTrue(@mkdir(VfsStream::url('root'), 0755));
        $root = StreamWrapper::getRoot();
        assertThat($root->getName(), equals('root'));
        assertThat($root->getPermissions(), equals(0755));
    }

    #[Test]
    public function mkdirOnExistingFileReturnsFalse(): void
    {
        assertFalse(mkdir($this->fileInSubdir->url() . '/another/more', 0777, true));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirDirCanNotCreateNewDirInNonWritingDirectory(): void
    {
        VfsStream::newDirectory('restrictedFolder', 0000)->at($this->root);
        assertFalse(mkdir(VfsStream::url('root/restrictedFolder/newFolder')));
        assertFalse($this->root->hasChild('restrictedFolder/newFolder'));
    }

    #[Test]
    public function mkDirShouldNotOverwriteExistingDirectories(): void
    {
        $dir = VfsStream::url('root/dir');
        assertTrue(mkdir($dir));
        assertFalse(@mkdir($dir));
    }

    #[Test]
    public function mkDirShouldNotOverwriteExistingDirectoriesAndTriggerE_USER_WARNING(): void
    {
        $dir = VfsStream::url('root/dir');
        mkdir($dir);
        expect(static function () use ($dir): void {
            mkdir($dir);
        })
          ->triggers(E_USER_WARNING)
          ->withMessage('mkdir(): Path vfs://root/dir exists');
    }

    #[Test]
    public function mkDirShouldNotOverwriteExistingFiles(): void
    {
        assertFalse(@mkdir($this->fileInRoot->url()));
    }

    #[Test]
    public function mkDirShouldNotOverwriteExistingFilesAndTriggerE_USER_WARNING(): void
    {
        expect(function (): void {
            mkdir($this->fileInRoot->url());
        })
          ->triggers(E_USER_WARNING)
          ->withMessage('mkdir(): Path vfs://root/file2 exists');
    }

    #[Test]
    public function allowsRecursiveMkDirWithDirectoryName0(): void
    {
        $subdir = VfsStream::url('root/a/0');
        mkdir($subdir, 0777, true);
        assertThat($subdir, isExistingDirectory());
    }

    #[Test]
    #[Group('permissions')]
    public function canNotIterateOverNonReadableDirectory(): void
    {
        $restricted = VfsStream::newDirectory('restrictedFolder', 0000)->at($this->root);
        assertFalse(@opendir($restricted->url()));
        assertFalse(@dir($restricted->url()));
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
        assertTrue(is_dir($directory));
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
        assertFalse(is_dir($file));
    }

    #[Test]
    public function canNotUnlinkDirectoryWithoutRoot(): void
    {
        StreamWrapper::register();
        assertFalse(@rmdir(VfsStream::url('root')));
    }

    #[Test]
    public function rmdirCanNotRemoveFiles(): void
    {
        assertFalse(rmdir($this->fileInSubdir->url()));
    }

    #[Test]
    public function rmdirCanNotRemoveNonExistingDirectory(): void
    {
        assertFalse(rmdir($this->root->url() . '/another'));
    }

    #[Test]
    public function rmdirCanNotRemoveNonEmptyDirectory(): void
    {
        assertFalse(rmdir($this->root->url()));
    }

    #[Test]
    public function rmdirCanRemoveEmptyDirectory(): void
    {
        VfsStream::newDirectory('empty')->at($this->root);
        assertTrue(rmdir($this->root->url() . '/empty'));
        assertFalse($this->root->hasChild('empty'));
    }

    #[Test]
    public function rmdirCanRemoveEmptyDirectoryWithDot(): void
    {
        VfsStream::newDirectory('empty')->at($this->root);
        assertTrue(rmdir($this->root->url() . '/empty/.'));
        assertFalse($this->root->hasChild('empty'));
    }

    #[Test]
    public function rmdirCanRemoveEmptyRoot(): void
    {
        $this->root->removeChild('subdir');
        $this->root->removeChild('file2');
        assertTrue(rmdir($this->root->url()));
        assertFalse(file_exists($this->root->url())); // make sure statcache was cleared
        assertNull(StreamWrapper::getRoot());
    }

    #[Test]
    #[Group('permissions')]
    public function rmdirDirCanNotRemoveDirFromNonWritingDirectory(): void
    {
        $nonRemovable = VfsStream::newDirectory('nonRemovableFolder')->at($this->root);
        $this->root->chmod(0000);
        assertFalse(rmdir($nonRemovable->url()));
        assertTrue($this->root->hasChild('nonRemovableFolder'));
    }

    #[Test]
    #[Group('permissions')]
    public function mkdirFailsInDirectoryNotWritableForCurrentUser(): void
    {
        $this->root->chmod(0770)
            ->chgrp(VfsStream::GROUP_USER_1)
            ->chown(VfsStream::OWNER_USER_1);
        assertFalse(mkdir(VfsStream::url('root/doesNotWork')));
        assertFalse($this->root->hasChild('doesNotWork'));
    }

    #[Test]
    public function accessWithDoubleDotReturnsCorrectContent(): void
    {
        assertThat(
            file_get_contents(VfsStream::url('root/subdir/../file2')),
            equals('file 2'),
        );
    }

    #[Test]
    public function accessWithExcessDoubleDotsReturnsCorrectContent(): void
    {
        assertThat(
            file_get_contents(VfsStream::url('root/../../../../subdir/../file2')),
            equals('file 2'),
        );
    }

    #[Test]
    public function alwaysResolvesRootDirectoryAsOwnParentWithDoubleDot(): void
    {
        $this->root->chown(VfsStream::OWNER_USER_1);
        assertTrue(is_dir(VfsStream::url('root/..')));
        $stat = stat(VfsStream::url('root/..'));
        assertThat($stat['uid'], equals(VfsStream::OWNER_USER_1));
    }

    #[Test]
    public function unlinkCanNotRemoveNonEmptyDirectory(): void
    {
        expect(function (): void {
            assertFalse(unlink($this->subdir->url()));
        })
          ->triggers()
          ->withMessage('unlink(vfs://root/subdir): Operation not permitted')
          ->after($this->subdir->url(), isExistingDirectory());
    }

    #[Test]
    public function unlinkCanNotRemoveEmptyDirectory(): void
    {
        $url = VfsStream::newDirectory('empty')->at($this->root)->url();
        expect(static function () use ($url): void {
            assertFalse(unlink($url));
        })
          ->triggers()
          ->withMessage('unlink(vfs://root/empty): Operation not permitted')
          ->after($this->root->url() . '/empty', isExistingDirectory());
    }

    #[Test]
    public function canCreateFolderOfSameNameAsParentFolder(): void
    {
        $root = VfsStream::setup('testFolder');
        mkdir(VfsStream::url('testFolder') . '/testFolder/subTestFolder', 0777, true);
        assertTrue(file_exists(VfsStream::url('testFolder/testFolder/subTestFolder/.')));
    }

    #[Test]
    public function canRetrieveFolderOfSameNameAsParentFolder(): void
    {
        $root = VfsStream::setup('testFolder');
        mkdir(VfsStream::url('testFolder') . '/testFolder/subTestFolder', 0777, true);
        assertTrue($root->hasChild('testFolder'));
        assertNotNull($root->getChild('testFolder'));
    }
}
