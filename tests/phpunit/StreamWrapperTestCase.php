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

use function basename;
use function chgrp;
use function chmod;
use function chown;
use function copy;
use function decoct;
use function dirname;
use function fclose;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function filegroup;
use function filemtime;
use function fileowner;
use function fileperms;
use function filesize;
use function fopen;
use function fread;
use function fstat;
use function ftruncate;
use function fwrite;
use function is_executable;
use function is_file;
use function is_readable;
use function is_writable;
use function mkdir;
use function rename;
use function spl_object_id;
use function stat;
use function stripos;
use function time;
use function touch;
use function uniqid;
use function unlink;

use const E_USER_WARNING;
use const E_WARNING;
use const PHP_OS;

class StreamWrapperTestCase extends StreamWrapperBaseTestCase
{
    use CapturesErrors;

    /**
     * ensure that a call to StreamWrapper::register() resets the stream
     */
    #[Test]
    public function resetByRegister(): void
    {
        VfsStream::setup();
        StreamWrapper::register();
        self::assertNull(StreamWrapper::getRoot());
    }

    #[Test]
    public function setRootReturnsRoot(): void
    {
        StreamWrapper::register();
        $root = VfsStream::newDirectory('root');
        self::assertSame($root, StreamWrapper::setRoot($root));
    }

    #[Test]
    public function filesizeOfDirectoryIsZero(): void
    {
        self::assertSame(0, filesize($this->root->url()));
    }

    #[Test]
    public function filesizeOfFile(): void
    {
        self::assertSame(6, filesize($this->fileInSubdir->url()));
    }

    #[Test]
    #[DataProvider('elements')]
    public function file_existsReturnsTrueForAllExistingFilesAndDirectories(string $element): void
    {
        self::assertTrue(file_exists($this->$element->url()));
    }

    #[Test]
    public function file_existsReturnsFalseForNonExistingFiles(): void
    {
        self::assertFalse(file_exists($this->root->url() . '/doesNotExist'));
    }

    #[Test]
    public function filemtime(): void
    {
        $this->root->setLastModified(100)
            ->setLastAccessed(100)
            ->setLastAttributeModified(100);
        self::assertSame(100, filemtime($this->root->url()));
        self::assertSame(100, filemtime($this->root->url() . '/.'));
    }

    #[Test]
    public function unlinkRemovesFiles(): void
    {
        self::assertTrue(unlink($this->fileInRoot->url()));
        self::assertFalse(file_exists($this->fileInRoot->url())); // make sure statcache was cleared
        self::assertFalse($this->root->hasChild('file2'));
    }

    #[Test]
    public function unlinkReturnsFalseWhenFileDoesNotExist(): void
    {
        self::assertFalse(@unlink(VfsStream::url('root.blubb2')));
    }

    #[Test]
    public function unlinkReturnsFalseWhenFileDoesNotExistAndFileWithSameNameExistsInRoot(): void
    {
        VfsStream::setup()->addChild(VfsStream::newFile('foo.blubb'));
        self::assertFalse(@unlink(VfsStream::url('foo.blubb')));
    }

    #[Test]
    public function dirnameReturnsDirectoryPath(): void
    {
        self::assertSame($this->subdir->url(), dirname($this->fileInSubdir->url()));
    }

    /**
     * this seems not to be fixable because dirname() does not call the stream wrapper
     */
    #[Test]
    public function dirnameForNonExistingPathDoesNotWork(): void
    {
        // should be '.'
        self::assertSame('vfs:', dirname(VfsStream::url('doesNotExist')));
    }

    /** @return string[][] */
    public static function basenames(): array
    {
        return [
            [VfsStream::url('root/subdir'), 'subdir'],
            [VfsStream::url('root/subdir/file1'), 'file1'],
            [VfsStream::url('doesNotExist'), 'doesNotExist'],
        ];
    }

    #[Test]
    #[DataProvider('basenames')]
    public function basename(string $path, string $basename): void
    {
        self::assertSame($basename, basename($path));
    }

    #[Test]
    #[DataProvider('elements')]
    public function is_readable(string $element): void
    {
        self::assertTrue(is_readable($this->$element->url()));
    }

    #[Test]
    #[DataProvider('elements')]
    public function isNotReadableWithoutReadPermissions(string $element): void
    {
        $this->$element->chmod(0222);
        self::assertFalse(is_readable($this->$element->url()));
    }

    #[Test]
    public function nonExistingIsNotReadable(): void
    {
        self::assertFalse(is_readable(VfsStream::url('doesNotExist')));
    }

    #[Test]
    public function fileNotOwnedByUserOrGroupIsNotReadable(): void
    {
        $this->root->chown(VfsStream::getCurrentUser());
        $this->root->chgrp(VfsStream::getCurrentGroup());

        $this->fileInRoot->chmod(0400);
        $this->fileInRoot->chown(VfsStream::getCurrentUser() + 1);
        $this->fileInRoot->chgrp(VfsStream::getCurrentGroup() + 1);

        $actual = is_readable($this->fileInRoot->url());

        if (stripos(PHP_OS, 'WIN') === 0) {
            // Windows does not honor the group/other perms
            self::assertTrue($actual);
        } else {
            self::assertFalse($actual);
        }
    }

    #[Test]
    public function fileNotOwnedByUserOrGroupIsReadable(): void
    {
        $this->root->chown(VfsStream::getCurrentUser());
        $this->root->chgrp(VfsStream::getCurrentGroup());

        $this->fileInRoot->chmod(0404);
        $this->fileInRoot->chown(VfsStream::getCurrentUser() + 1);
        $this->fileInRoot->chgrp(VfsStream::getCurrentGroup() + 1);

        $actual = is_readable($this->fileInRoot->url());

        self::assertTrue($actual);
    }

    #[Test]
    #[DataProvider('elements')]
    public function is_writable(string $element): void
    {
        self::assertTrue(is_writable($this->$element->url()));
    }

    #[Test]
    #[DataProvider('elements')]
    public function isNotWritableWithoutWritePermissions(string $element): void
    {
        $this->$element->chmod(0444);
        self::assertFalse(is_writable($this->$element->url()));
    }

    #[Test]
    public function nonExistingIsNotWritable(): void
    {
        self::assertFalse(is_writable(VfsStream::url('doesNotExist')));
    }

    #[Test]
    public function fileNotOwnedByUserOrGroupIsNotWritable(): void
    {
        $this->root->chown(VfsStream::getCurrentUser());
        $this->root->chgrp(VfsStream::getCurrentGroup());

        $this->fileInRoot->chmod(0200);
        $this->fileInRoot->chown(VfsStream::getCurrentUser() + 1);
        $this->fileInRoot->chgrp(VfsStream::getCurrentGroup() + 1);

        $actual = is_writable($this->fileInRoot->url());

        if (stripos(PHP_OS, 'WIN') === 0) {
            // Windows does not honor the group/other perms
            self::assertTrue($actual);
        } else {
            self::assertFalse($actual);
        }
    }

    #[Test]
    public function fileNotOwnedByUserOrGroupIsWritable(): void
    {
        $this->root->chown(VfsStream::getCurrentUser());
        $this->root->chgrp(VfsStream::getCurrentGroup());

        $this->fileInRoot->chmod(0202);
        $this->fileInRoot->chown(VfsStream::getCurrentUser() + 1);
        $this->fileInRoot->chgrp(VfsStream::getCurrentGroup() + 1);

        $actual = is_writable($this->fileInRoot->url());

        self::assertTrue($actual);
    }

    #[Test]
    public function nonExistingIsNotExecutable(): void
    {
        self::assertFalse(is_executable(VfsStream::url('doesNotExist')));
    }

    #[Test]
    public function isNotExecutableByDefault(): void
    {
        self::assertFalse(is_executable($this->fileInSubdir->url()));
    }

    #[Test]
    public function isExecutableWithCorrectPermission(): void
    {
        $this->fileInSubdir->chmod(0766);
        self::assertTrue(is_executable($this->fileInSubdir->url()));
    }

    #[Test]
    public function fileNotOwnedByUserOrGroupIsNotExecutable(): void
    {
        $this->root->chown(VfsStream::getCurrentUser());
        $this->root->chgrp(VfsStream::getCurrentGroup());

        $this->fileInRoot->chmod(0100);
        $this->fileInRoot->chown(VfsStream::getCurrentUser() + 1);
        $this->fileInRoot->chgrp(VfsStream::getCurrentGroup() + 1);

        $actual = is_executable($this->fileInRoot->url());

        if (stripos(PHP_OS, 'WIN') === 0) {
            // Windows does not honor the group/other perms
            self::assertTrue($actual);
        } else {
            self::assertFalse($actual);
        }
    }

    #[Test]
    public function fileNotOwnedByUserOrGroupIsExecutable(): void
    {
        $this->root->chown(VfsStream::getCurrentUser());
        $this->root->chgrp(VfsStream::getCurrentGroup());

        $this->fileInRoot->chmod(0101);
        $this->fileInRoot->chown(VfsStream::getCurrentUser() + 1);
        $this->fileInRoot->chgrp(VfsStream::getCurrentGroup() + 1);

        $actual = is_executable($this->fileInRoot->url());

        self::assertTrue($actual);
    }

    #[Test]
    public function directoriesAreSometimesExecutable(): void
    {
        $this->root->chmod(0766);
        self::assertTrue(is_executable($this->root->url()));
        self::assertTrue(is_executable($this->root->url() . '/.'));
    }

    #[Test]
    #[DataProvider('elementsWithPermissions')]
    #[Group('permissions')]
    public function filePermissionsAreReturned(string $element, int $permissions): void
    {
        // decoct() returns a string, the data provider gives the digits as int
        self::assertEquals($permissions, decoct(fileperms($this->$element->url())));
    }

    #[Test]
    public function trailingDotIsResolvedForDirectories(): void
    {
        self::assertTrue(is_readable($this->subdir->url() . '/.'));
        self::assertTrue(is_writable($this->subdir->url() . '/.'));
        self::assertSame(040777, fileperms($this->subdir->url() . '/.'));
    }

    #[Test]
    public function trailingDotIsNotResolvedForFiles(): void
    {
        self::assertFileDoesNotExist($this->fileInRoot->url() . '/.');
        self::assertFileDoesNotExist($this->fileInRoot->url() . '/');
    }

    #[Test]
    #[Group('permissions')]
    public function filePermissionsCanBeChanged(): void
    {
        $this->root->chmod(0755);
        self::assertSame('40755', decoct(fileperms($this->root->url())));
    }

    #[Test]
    #[Group('permissions')]
    public function chmodModifiesPermissions(): void
    {
        self::assertTrue(chmod($this->root->url(), 0755));
        self::assertSame('40755', decoct(fileperms($this->root->url())));
    }

    #[Test]
    #[Group('permissions')]
    public function chownChangesUser(): void
    {
        self::assertTrue(chown($this->root->url(), VfsStream::OWNER_USER_1));
        self::assertSame(VfsStream::OWNER_USER_1, fileowner($this->root->url()));
        self::assertSame(VfsStream::OWNER_USER_1, fileowner($this->root->url() . '/.'));
    }

    #[Test]
    #[Group('permissions')]
    public function chgrpChangesGroup(): void
    {
        self::assertTrue(chgrp($this->root->url(), VfsStream::GROUP_USER_1));
        self::assertSame(VfsStream::GROUP_USER_1, filegroup($this->root->url()));
        self::assertSame(VfsStream::GROUP_USER_1, filegroup($this->root->url() . '/.'));
    }

    /** @return string[][] */
    public static function targets(): array
    {
        return [
            [VfsStream::url('root/subdir'), VfsStream::url('root/baz3')],
            [VfsStream::url('root/subdir/.'), VfsStream::url('root/baz3')],
            [VfsStream::url('root/subdir'), VfsStream::url('root/../baz3/.')],
        ];
    }

    #[Test]
    #[DataProvider('targets')]
    public function renameDirectory(string $source, string $target): void
    {
        self::assertTrue(rename($source, $target));
        self::assertDirectoryExists($target);
        self::assertDirectoryDoesNotExist($source);
    }

    #[Test]
    public function renameDirectoryOntoFileTriggersWarningAndKeepsBoth(): void
    {
        self::assertErrorTriggered(
            function (): void {
                self::assertFalse(rename($this->subdir->url(), $this->fileInRoot->url()));
            },
            E_USER_WARNING,
            'Not a directory',
        );
        self::assertSame('file 2', file_get_contents($this->fileInRoot->url()));
        self::assertTrue(is_file($this->fileInSubdir->url()));
    }

    #[Test]
    public function renameFileOntoDirectoryTriggersWarningAndKeepsBoth(): void
    {
        self::assertErrorTriggered(
            function (): void {
                self::assertFalse(rename($this->fileInRoot->url(), $this->subdir->url()));
            },
            E_USER_WARNING,
            'Is a directory',
        );
        self::assertSame('file 2', file_get_contents($this->fileInRoot->url()));
        self::assertTrue(is_file($this->fileInSubdir->url()));
    }

    #[Test]
    public function renameDirectoryOntoNonEmptyDirectoryTriggersWarningAndKeepsBoth(): void
    {
        $source = VfsStream::newDirectory('source')->at($this->root);

        self::assertErrorTriggered(
            function () use ($source): void {
                self::assertFalse(rename($source->url(), $this->subdir->url()));
            },
            E_USER_WARNING,
            'Directory not empty',
        );
        self::assertDirectoryExists($source->url());
        self::assertTrue(is_file($this->fileInSubdir->url()));
    }

    #[Test]
    public function renameDirectoryOntoEmptyDirectoryReplacesIt(): void
    {
        $target = VfsStream::newDirectory('empty')->at($this->root);

        self::assertTrue(rename($this->subdir->url(), $target->url()));
        self::assertSame('file 1', file_get_contents(VfsStream::url('root/empty/file1')));
        self::assertDirectoryDoesNotExist(VfsStream::url('root/subdir'));
    }

    #[Test]
    public function renameFileOntoFileReplacesIt(): void
    {
        self::assertTrue(rename($this->fileInSubdir->url(), $this->fileInRoot->url()));
        self::assertSame('file 1', file_get_contents(VfsStream::url('root/file2')));
        self::assertFileDoesNotExist(VfsStream::url('root/subdir/file1'));
    }

    #[Test]
    public function renameNonEmptyDirectoryOntoItselfKeepsIt(): void
    {
        self::assertTrue(rename($this->subdir->url(), $this->subdir->url()));
        self::assertSame('file 1', file_get_contents($this->fileInSubdir->url()));
    }

    #[Test]
    public function pathSharingOnlyAPrefixWithRootNameIsNotInsideRoot(): void
    {
        VfsStream::newFile('rootfile')->at($this->root);
        VfsStream::newFile('inside')->at(VfsStream::newDirectory('rootdir')->at($this->root));

        self::assertFileDoesNotExist('vfs://rootfile');
        self::assertFileDoesNotExist('vfs://rootdir');
        self::assertFileDoesNotExist('vfs://rootdir/inside');
        self::assertFileExists('vfs://root/rootdir/inside');
    }

    #[Test]
    public function statOfMissingPathTriggersWarning(): void
    {
        self::assertErrorTriggered(
            static function (): void {
                self::assertFalse((new StreamWrapper())->url_stat(VfsStream::url('root/doesNotExist'), 0));
            },
            E_USER_WARNING,
            'No such file or directory: vfs://root/doesNotExist',
        );
    }

    #[Test]
    public function chmodOfMissingPathFails(): void
    {
        self::assertErrorTriggered(
            static function (): void {
                self::assertFalse(chmod(VfsStream::url('root/doesNotExist'), 0777));
            },
            E_USER_WARNING,
            'chmod(): No such file or directory',
        );
    }

    #[Test]
    public function chownWithUserNameFails(): void
    {
        self::assertFalse(chown($this->fileInRoot->url(), 'someone'));
        self::assertSame(VfsStream::getCurrentUser(), $this->fileInRoot->getOwner());
    }

    #[Test]
    public function renameIntoNonWritableDirectoryTriggersWarningAndDoesNotMoveFile(): void
    {
        $this->subdir->chmod(0555);
        $targetURL = VfsStream::url('root/subdir/moved');

        self::assertErrorTriggered(
            function () use ($targetURL): void {
                self::assertFalse(rename($this->fileInRoot->url(), $targetURL));
            },
            E_USER_WARNING,
            'Permission denied',
        );
        self::assertFileDoesNotExist($targetURL);
        self::assertTrue(is_file($this->fileInRoot->url()));
    }

    #[Test]
    public function renameDirectoryIntoItselfTriggersWarningAndKeepsDirectory(): void
    {
        $targetURL = VfsStream::url('root/subdir/moved');

        self::assertErrorTriggered(
            function () use ($targetURL): void {
                self::assertFalse(rename($this->subdir->url(), $targetURL));
            },
            E_USER_WARNING,
            'Invalid argument',
        );
        self::assertTrue(is_file($this->fileInSubdir->url()));
        self::assertFileDoesNotExist($targetURL);
    }

    #[Test]
    public function renameRootIntoItselfTriggersWarningAndKeepsRoot(): void
    {
        self::assertErrorTriggered(
            function (): void {
                self::assertFalse(rename($this->root->url(), VfsStream::url('root/moved')));
            },
            E_USER_WARNING,
            'Invalid argument',
        );
        self::assertSame($this->root, StreamWrapper::getRoot());
        self::assertTrue(is_file($this->fileInRoot->url()));
    }

    #[Test]
    public function renameOutOfNonWritableDirectoryTriggersWarningAndDoesNotMoveFile(): void
    {
        $this->subdir->chmod(0555);
        $targetURL = VfsStream::url('root/moved');

        self::assertErrorTriggered(
            function () use ($targetURL): void {
                self::assertFalse(rename($this->fileInSubdir->url(), $targetURL));
            },
            E_USER_WARNING,
            'Permission denied',
        );
        self::assertTrue(is_file($this->fileInSubdir->url()));
        self::assertFileDoesNotExist($targetURL);
    }

    #[Test]
    public function renameFileIntoFileTriggersWarningAndDoesNotChangeFiles(): void
    {
        // root/file2 is a file, so it can not be turned into a directory
        $oldURL = $this->fileInSubdir->url();
        $baz3URL = VfsStream::url('root/file2/baz3');
        self::assertErrorTriggered(
            function () use ($baz3URL): void {
                self::assertFalse(rename($this->fileInSubdir->url(), $baz3URL));
            },
            E_USER_WARNING,
        );
        self::assertFileDoesNotExist($baz3URL);
        self::assertTrue(is_file($oldURL));
    }

    #[Test]
    public function moveFileToAnotherDirectoryDirectory(): void
    {
        // move root/subdir/file1 to root/baz3
        $oldURL = $this->fileInSubdir->url();
        $baz3URL = VfsStream::url('root/baz3');
        self::assertTrue(rename($this->fileInSubdir->url(), $baz3URL));
        self::assertTrue(is_file($baz3URL));
        self::assertFileDoesNotExist($oldURL);
    }

    #[Test]
    public function moveFileToAnotherDirectoryDoesNotChangeExistingDirectory(): void
    {
        // move root/subdir/file1 to root/baz3
        self::assertTrue(rename($this->fileInSubdir->url(), $this->root->url() . '/baz3'));
        self::assertDirectoryExists($this->subdir->url());
    }

    #[Test]
    public function renameNonExistingFileTriggersWarning(): void
    {
        self::assertErrorTriggered(
            function (): void {
                rename(VfsStream::url('doesNotExist'), $this->fileInSubdir->url());
            },
            E_USER_WARNING,
        );
    }

    #[Test]
    public function renameIntoNonExistingDirectoryTriggersWarning(): void
    {
        self::assertErrorTriggered(
            function (): void {
                rename($this->fileInSubdir->url(), VfsStream::url('root/doesNotExist/file2'));
            },
            E_USER_WARNING,
        );
    }

    #[Test]
    public function statAndFstatReturnSameResult(): void
    {
        $fp = fopen($this->fileInRoot->url(), 'r');
        self::assertSame(fstat($fp), stat($this->fileInRoot->url()));
        fclose($fp);
    }

    #[Test]
    public function statReturnsFullDataForFiles(): void
    {
        $this->fileInRoot->setLastModified(400)
            ->setLastAccessed(400)
            ->setLastAttributeModified(400);
        self::assertSame(
            [
                0 => 0,
                1 => spl_object_id($this->fileInRoot),
                2 => 0100666,
                3 => 1,
                4 => VfsStream::getCurrentUser(),
                5 => VfsStream::getCurrentGroup(),
                6 => 0,
                7 => 6,
                8 => 400,
                9 => 400,
                10 => 400,
                11 => -1,
                12 => -1,
                'dev' => 0,
                'ino' => spl_object_id($this->fileInRoot),
                'mode' => 0100666,
                'nlink' => 1,
                'uid' => VfsStream::getCurrentUser(),
                'gid' => VfsStream::getCurrentGroup(),
                'rdev' => 0,
                'size' => 6,
                'atime' => 400,
                'mtime' => 400,
                'ctime' => 400,
                'blksize' => -1,
                'blocks' => -1,
            ],
            stat($this->fileInRoot->url()),
        );
    }

    #[Test]
    public function statReturnsFullDataForDirectories(): void
    {
        $this->root->setLastModified(100)
            ->setLastAccessed(100)
            ->setLastAttributeModified(100);
        self::assertSame(
            [
                0 => 0,
                1 => spl_object_id($this->root),
                2 => 0040777,
                3 => 2,
                4 => VfsStream::getCurrentUser(),
                5 => VfsStream::getCurrentGroup(),
                6 => 0,
                7 => 0,
                8 => 100,
                9 => 100,
                10 => 100,
                11 => -1,
                12 => -1,
                'dev' => 0,
                'ino' => spl_object_id($this->root),
                'mode' => 0040777,
                'nlink' => 2,
                'uid' => VfsStream::getCurrentUser(),
                'gid' => VfsStream::getCurrentGroup(),
                'rdev' => 0,
                'size' => 0,
                'atime' => 100,
                'mtime' => 100,
                'ctime' => 100,
                'blksize' => -1,
                'blocks' => -1,
            ],
            stat($this->root->url()),
        );
    }

    #[Test]
    public function statReturnsFullDataForDirectoriesWithDot(): void
    {
        $this->root->setLastModified(100)
          ->setLastAccessed(100)
          ->setLastAttributeModified(100);
        self::assertSame(
            [
                0 => 0,
                1 => spl_object_id($this->root),
                2 => 0040777,
                3 => 2,
                4 => VfsStream::getCurrentUser(),
                5 => VfsStream::getCurrentGroup(),
                6 => 0,
                7 => 0,
                8 => 100,
                9 => 100,
                10 => 100,
                11 => -1,
                12 => -1,
                'dev' => 0,
                'ino' => spl_object_id($this->root),
                'mode' => 0040777,
                'nlink' => 2,
                'uid' => VfsStream::getCurrentUser(),
                'gid' => VfsStream::getCurrentGroup(),
                'rdev' => 0,
                'size' => 0,
                'atime' => 100,
                'mtime' => 100,
                'ctime' => 100,
                'blksize' => -1,
                'blocks' => -1,
            ],
            stat($this->root->url() . '/.'),
        );
    }

    #[Test]
    public function openFileWithoutDirectory(): void
    {
        StreamWrapper::register();
        self::assertErrorTriggered(
            static function (): void {
                self::assertFalse(file_get_contents(VfsStream::url('file.txt')));
            },
            E_WARNING,
        );
    }

    #[Test]
    public function truncateRemovesSuperflouosContent(): void
    {
        $handle = fopen($this->fileInSubdir->url(), 'r+');
        self::assertTrue(ftruncate($handle, 0));
        self::assertSame('', file_get_contents($this->fileInSubdir->url()));
        fclose($handle);
    }

    #[Test]
    public function truncateOfStreamOpenedForReadingFails(): void
    {
        $handle = fopen($this->fileInSubdir->url(), 'rb');
        self::assertFalse(ftruncate($handle, 0));
        fclose($handle);
        self::assertSame('file 1', file_get_contents($this->fileInSubdir->url()));
    }

    #[Test]
    public function openStreamKeepsItsAccessWhenPermissionsAreRevoked(): void
    {
        $handle = fopen($this->fileInSubdir->url(), 'r+');
        $this->fileInSubdir->chmod(0000);

        self::assertSame('fi', fread($handle, 2));
        self::assertSame(2, fwrite($handle, 'XY'));
        self::assertTrue(ftruncate($handle, 5));
        fclose($handle);
        self::assertSame('fiXY ', $this->fileInSubdir->content());
    }

    #[Test]
    public function streamThatCreatedReadOnlyFileCanWriteToIt(): void
    {
        VfsStream::umask(0222);
        try {
            $handle = fopen(VfsStream::url('root/readonly.txt'), 'w');
        } finally {
            VfsStream::umask(0000);
        }

        self::assertSame(3, fwrite($handle, 'abc'));
        fclose($handle);
        self::assertSame('abc', $this->root->getChild('readonly.txt')->content());
    }

    #[Test]
    public function truncateToGreaterSizeAddsZeroBytes(): void
    {
        $handle = fopen($this->fileInSubdir->url(), 'r+');
        self::assertTrue(ftruncate($handle, 25));
        fclose($handle);
        self::assertSame("file 1\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0", file_get_contents($this->fileInSubdir->url()));
    }

    #[Test]
    public function touchCreatesNonExistingFile(): void
    {
        self::assertTrue(touch($this->root->url() . '/new.txt'));
        self::assertTrue($this->root->hasChild('new.txt'));
    }

    #[Test]
    public function touchChangesAccessAndModificationTimeForFile(): void
    {
        self::assertTrue(touch($this->fileInSubdir->url(), 303, 313));
        self::assertSame(303, $this->fileInSubdir->filemtime());
        self::assertSame(313, $this->fileInSubdir->fileatime());
    }

    #[Test]
    public function touchChangesTimesToCurrentTimestampWhenNoTimesGiven(): void
    {
        self::assertTrue(touch($this->fileInSubdir->url()));
        self::assertEqualsWithDelta(time(), $this->fileInSubdir->filemtime(), 1);
        self::assertEqualsWithDelta(time(), $this->fileInSubdir->fileatime(), 1);
    }

    #[Test]
    public function touchWithModifiedTimeChangesAccessAndModifiedTime(): void
    {
        self::assertTrue(touch($this->fileInSubdir->url(), 303));
        self::assertSame(303, $this->fileInSubdir->filemtime());
        self::assertSame(303, $this->fileInSubdir->fileatime());
    }

    #[Test]
    public function touchChangesAccessAndModificationTimeForDirectory(): void
    {
        self::assertTrue(touch($this->root->url(), 303, 313));
        self::assertSame(303, $this->root->filemtime());
        self::assertSame(313, $this->root->fileatime());
    }

    /** @return iterable<array{string}> */
    public static function elements(): iterable
    {
        foreach (self::elementsWithPermissions() as [$element]) {
            yield [$element];
        }
    }

    /** @return array<array{string, int}> */
    public static function elementsWithPermissions(): array
    {
        return [
            ['root', 40777],
            ['subdir', 40777],
            ['fileInSubdir', 100666],
            ['fileInRoot', 100666],
        ];
    }

    #[Test]
    #[DataProvider('elements')]
    public function pathesAreCorrectlySet(string $element): void
    {
        self::assertSame(VfsStream::path($this->$element->url()), $this->$element->path());
    }

    #[Test]
    public function pathIsUpdatedAfterMove(): void
    {
        $baz3URL = VfsStream::url('root/baz3');
        // move root/subdir/file1 to root/baz3
        self::assertTrue(rename($this->fileInSubdir->url(), $baz3URL));
        self::assertSame(VfsStream::path($baz3URL), $this->fileInSubdir->path());
    }

    #[Test]
    public function urlIsUpdatedAfterMove(): void
    {
        $baz3URL = VfsStream::url('root/baz3');
        // move root/subdir/file1 to root/baz3
        self::assertTrue(rename($this->fileInSubdir->url(), $baz3URL));
        self::assertSame($baz3URL, $this->fileInSubdir->url());
    }

    #[Test]
    public function fileCopy(): void
    {
        $baz3URL = VfsStream::url('root/baz3');
        self::assertTrue(copy($this->fileInSubdir->url(), $baz3URL));
        self::assertTrue($this->root->hasChild('baz3'));
        self::assertNotEquals($this->fileInSubdir->url(), $baz3URL);
    }

    #[Test]
    public function multipleReadsOnSameFileHaveDifferentPointers(): void
    {
        $content = uniqid();
        $this->fileInSubdir->setContent($content);

        $fp1 = fopen($this->fileInSubdir->url(), 'rb');
        $fp2 = fopen($this->fileInSubdir->url(), 'rb');

        self::assertSame($content, fread($fp1, 4096));
        self::assertSame($content, fread($fp2, 4096));

        fclose($fp1);
        fclose($fp2);
    }

    #[Test]
    public function multipleWritesOnSameFileHaveDifferentPointers(): void
    {
        $contentA = uniqid('a');
        $contentB = uniqid('b');
        $url = $this->fileInSubdir->url();

        $fp1 = fopen($url, 'wb');
        $fp2 = fopen($url, 'wb');

        fwrite($fp1, $contentA . $contentA);
        fwrite($fp2, $contentB);

        fclose($fp1);
        fclose($fp2);

        self::assertSame($contentB . $contentA, file_get_contents($url));
    }

    #[Test]
    public function parentOfFileIsNotFound(): void
    {
        self::assertFileDoesNotExist('vfs://root/file2/..');
        self::assertFileDoesNotExist('vfs://root/file2/../subdir');
    }

    #[Test]
    public function parentOfMissingDirectoryIsNotFound(): void
    {
        self::assertFileDoesNotExist('vfs://root/missing/..');
        self::assertFileDoesNotExist('vfs://root/missing/../file2');
    }

    #[Test]
    public function parentOfDirectoryIsResolved(): void
    {
        self::assertDirectoryExists('vfs://root/subdir/..');
        self::assertSame('file 2', file_get_contents('vfs://root/subdir/../file2'));
        self::assertSame('file 1', file_get_contents('vfs://root/subdir/../subdir/./file1'));
    }

    #[Test]
    public function canNotCreateFileBehindParentOfFile(): void
    {
        self::assertFalse(@file_put_contents('vfs://root/file2/../new.txt', 'new'));
        self::assertFalse($this->root->hasChild('new.txt'));
    }

    #[Test]
    public function mkdirBehindParentOfMissingDirectoryFails(): void
    {
        self::assertFalse(@mkdir('vfs://root/missing/../new'));
        self::assertFalse($this->root->hasChild('new'));
    }

    #[Test]
    public function recursiveMkdirResolvesParentOfMissingDirectoryByName(): void
    {
        self::assertTrue(mkdir('vfs://root/./missing/../new', 0777, true));
        self::assertTrue($this->root->hasChild('new'));
        self::assertFalse($this->root->hasChild('missing'));
    }

    /** @return iterable<string, array{callable(string): bool, string}> */
    public static function ownershipChangesOfMissingPath(): iterable
    {
        yield 'chown with id' => [static fn (string $url): bool => chown($url, 1), 'chown'];
        yield 'chown with name' => [static fn (string $url): bool => chown($url, 'someone'), 'chown'];
        yield 'chgrp with id' => [static fn (string $url): bool => chgrp($url, 1), 'chgrp'];
        yield 'chgrp with name' => [static fn (string $url): bool => chgrp($url, 'someone'), 'chgrp'];
    }

    /** @param callable(string): bool $change */
    #[Test]
    #[DataProvider('ownershipChangesOfMissingPath')]
    public function ownershipChangeOfMissingPathNamesTheFunction(callable $change, string $function): void
    {
        self::assertErrorTriggered(
            static function () use ($change): void {
                self::assertFalse($change(VfsStream::url('root/doesNotExist')));
            },
            E_USER_WARNING,
            $function . '(): No such file or directory',
        );
    }

    #[Test]
    #[Group('permissions')]
    public function chmodOfFileOwnedByOtherUserIsNotPermitted(): void
    {
        $this->fileInRoot->chown(VfsStream::getCurrentUser() + 1);
        $url = $this->fileInRoot->url();

        self::assertErrorTriggered(
            static function () use ($url): void {
                self::assertFalse(chmod($url, 0777));
            },
            E_USER_WARNING,
            'chmod(): Operation not permitted',
        );
    }

    #[Test]
    public function renameToNameStartingWithSourceName(): void
    {
        self::assertTrue(rename($this->subdir->url(), $this->subdir->url() . 'Renamed'));
        self::assertTrue($this->root->hasChild('subdirRenamed'));
    }

    #[Test]
    public function renameIntoMissingDirectoryWarnsOnce(): void
    {
        $from = $this->fileInRoot->url();

        $messages = self::captureErrorMessages(static function () use ($from): void {
            self::assertFalse(rename($from, VfsStream::url('root/missing/file')));
        });

        self::assertSame(['No such file or directory'], $messages);
    }
}
