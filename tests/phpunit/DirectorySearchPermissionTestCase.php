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

use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function rename;
use function rmdir;
use function scandir;
use function unlink;

/**
 * Entries of a directory can only be reached with the execute permission on it.
 */
#[Group('permissions')]
class DirectorySearchPermissionTestCase extends TestCase
{
    private Directory $root;
    private Directory $dir;

    protected function setUp(): void
    {
        VfsStream::disableDotfiles();
        $this->root = VfsStream::setup('root', null, [
            'dir' => ['file.txt' => 'content', 'sub' => ['deep.txt' => 'deep'], 'empty' => []],
            'outside.txt' => 'outside',
        ]);
        $dir = $this->root->getChild('dir');
        self::assertInstanceOf(Directory::class, $dir);
        $this->dir = $dir;
        $this->dir->chmod(0600);
    }

    protected function tearDown(): void
    {
        VfsStream::enableDotfiles();
    }

    #[Test]
    public function entryOfNonSearchableDirectoryIsNotFound(): void
    {
        self::assertFileDoesNotExist(VfsStream::url('root/dir/file.txt'));
    }

    #[Test]
    public function pathThroughNonSearchableDirectoryIsNotFound(): void
    {
        self::assertFileDoesNotExist(VfsStream::url('root/dir/sub/deep.txt'));
        self::assertFalse(is_dir(VfsStream::url('root/dir/sub')));
    }

    #[Test]
    public function canNotReadFileInNonSearchableDirectory(): void
    {
        self::assertFalse(@file_get_contents(VfsStream::url('root/dir/file.txt')));
    }

    #[Test]
    public function canNotCreateFileInNonSearchableDirectory(): void
    {
        self::assertFalse(@file_put_contents(VfsStream::url('root/dir/new.txt'), 'new'));
        self::assertFalse($this->dir->hasChild('new.txt'));
    }

    #[Test]
    public function canNotCreateDirectoryInNonSearchableDirectory(): void
    {
        self::assertFalse(@mkdir(VfsStream::url('root/dir/new')));
        self::assertFalse($this->dir->hasChild('new'));
    }

    #[Test]
    public function canNotUnlinkFileInNonSearchableDirectory(): void
    {
        self::assertFalse(@unlink(VfsStream::url('root/dir/file.txt')));
        self::assertTrue($this->dir->hasChild('file.txt'));
    }

    #[Test]
    public function canNotRemoveDirectoryInNonSearchableDirectory(): void
    {
        self::assertFalse(@rmdir(VfsStream::url('root/dir/empty')));
        self::assertTrue($this->dir->hasChild('empty'));
    }

    #[Test]
    public function canNotRenameIntoNonSearchableDirectory(): void
    {
        self::assertFalse(@rename(VfsStream::url('root/outside.txt'), VfsStream::url('root/dir/outside.txt')));
        self::assertTrue($this->root->hasChild('outside.txt'));
        self::assertFalse($this->dir->hasChild('outside.txt'));
    }

    #[Test]
    public function canNotRenameOutOfNonSearchableDirectory(): void
    {
        self::assertFalse(@rename(VfsStream::url('root/dir/file.txt'), VfsStream::url('root/file.txt')));
        self::assertTrue($this->dir->hasChild('file.txt'));
        self::assertFalse($this->root->hasChild('file.txt'));
    }

    #[Test]
    public function nonSearchableRootHidesItsEntries(): void
    {
        $this->root->chmod(0600);

        self::assertFileDoesNotExist(VfsStream::url('root/outside.txt'));
        self::assertDirectoryExists(VfsStream::url('root'));
    }

    #[Test]
    public function nonSearchableDirectoryItselfIsFound(): void
    {
        self::assertDirectoryExists(VfsStream::url('root/dir'));
    }

    #[Test]
    public function readableDirectoryCanBeListedWithoutSearchPermission(): void
    {
        self::assertSame(['empty', 'file.txt', 'sub'], scandir(VfsStream::url('root/dir')));
    }

    #[Test]
    public function entriesCanBeUsedWithSearchPermissionOnly(): void
    {
        $this->dir->chmod(0300);

        self::assertSame('content', file_get_contents(VfsStream::url('root/dir/file.txt')));
        self::assertSame(3, file_put_contents(VfsStream::url('root/dir/new.txt'), 'new'));
        self::assertTrue(unlink(VfsStream::url('root/dir/file.txt')));
    }
}
