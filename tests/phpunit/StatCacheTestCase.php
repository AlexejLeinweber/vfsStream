<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\File;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function clearstatcache;
use function fclose;
use function file_put_contents;
use function fileatime;
use function filectime;
use function filegroup;
use function filemtime;
use function fileowner;
use function filesize;
use function fopen;
use function ftruncate;
use function rmdir;
use function touch;

/**
 * PHP caches the result of the last stat call; a change has to clear that cache, so the next call sees it.
 */
class StatCacheTestCase extends TestCase
{
    private File $file;

    protected function setUp(): void
    {
        $this->file = VfsStream::newFile('file.txt')
            ->setContent('content')
            ->at(VfsStream::setup())
            ->setLastModified(100)
            ->setLastAccessed(100)
            ->setLastAttributeModified(100);
        clearstatcache();
    }

    #[Test]
    public function touchWithTimesIsVisibleToNextStat(): void
    {
        filemtime($this->file->url());

        touch($this->file->url(), 200, 300);

        self::assertSame(200, filemtime($this->file->url()));
        self::assertSame(300, fileatime($this->file->url()));
    }

    #[Test]
    public function truncateIsVisibleToNextStat(): void
    {
        filesize($this->file->url());

        $handle = fopen($this->file->url(), 'r+');
        ftruncate($handle, 2);
        fclose($handle);

        self::assertSame(2, filesize($this->file->url()));
    }

    #[Test]
    public function writeIsVisibleToNextStat(): void
    {
        filesize($this->file->url());

        file_put_contents($this->file->url(), 'more content');

        self::assertSame(12, filesize($this->file->url()));
    }

    #[Test]
    public function setLastModifiedIsVisibleToNextStat(): void
    {
        filemtime($this->file->url());

        $this->file->setLastModified(200);

        self::assertSame(200, filemtime($this->file->url()));
    }

    #[Test]
    public function setLastAccessedIsVisibleToNextStat(): void
    {
        fileatime($this->file->url());

        $this->file->setLastAccessed(200);

        self::assertSame(200, fileatime($this->file->url()));
    }

    #[Test]
    public function setLastAttributeModifiedIsVisibleToNextStat(): void
    {
        filectime($this->file->url());

        $this->file->setLastAttributeModified(200);

        self::assertSame(200, filectime($this->file->url()));
    }

    #[Test]
    public function chownIsVisibleToNextStat(): void
    {
        fileowner($this->file->url());

        $this->file->chown(VfsStream::OWNER_USER_2);

        self::assertSame(VfsStream::OWNER_USER_2, fileowner($this->file->url()));
    }

    #[Test]
    public function chgrpIsVisibleToNextStat(): void
    {
        filegroup($this->file->url());

        $this->file->chgrp(VfsStream::GROUP_USER_2);

        self::assertSame(VfsStream::GROUP_USER_2, filegroup($this->file->url()));
    }

    #[Test]
    public function setContentIsVisibleToNextStat(): void
    {
        filesize($this->file->url());

        $this->file->setContent('other');

        self::assertSame(5, filesize($this->file->url()));
    }

    #[Test]
    public function rmdirIsVisibleToNextStat(): void
    {
        $root = VfsStream::setup('root', null, ['dir' => []]);
        self::assertDirectoryExists($root->url() . '/dir');

        rmdir($root->url() . '/dir');

        self::assertDirectoryDoesNotExist($root->url() . '/dir');
    }

    #[Test]
    public function rmdirOfRootIsVisibleToNextStat(): void
    {
        $root = VfsStream::setup();
        self::assertDirectoryExists($root->url());

        rmdir($root->url());

        self::assertDirectoryDoesNotExist(VfsStream::url('root'));
    }
}
