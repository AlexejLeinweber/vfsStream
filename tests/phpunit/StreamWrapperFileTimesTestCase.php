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

use function fclose;
use function file_get_contents;
use function file_put_contents;
use function fileatime;
use function filectime;
use function filemtime;
use function fopen;
use function fread;
use function ftruncate;
use function fwrite;
use function rename;
use function sleep;
use function time;
use function unlink;

class StreamWrapperFileTimesTestCase extends TestCase
{
    private Directory $root;

    protected function setUp(): void
    {
        $this->root = VfsStream::setup()
             ->setLastModified(50)
             ->setLastAccessed(50)
             ->setLastAttributeModified(50);
    }

    #[Test]
    public function filemtimeEqualStreamTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->setLastModified(100);
        self::assertSame($file->filemtime(), filemtime($file->url()));
    }

    #[Test]
    public function fileatimeEqualStreamTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->setLastAccessed(100);
        self::assertSame($file->fileatime(), fileatime($file->url()));
    }

    #[Test]
    public function filectimeEqualStreamTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->setLastAttributeModified(100);
        self::assertSame($file->filectime(), filectime($file->url()));
    }

    #[Test]
    public function openFileChangesAttributeTimeOnly(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->setLastModified(100)
             ->setLastAccessed(100)
             ->setLastAttributeModified(100);
        fclose(fopen($file->url(), 'rb'));
        self::assertEqualsWithDelta(time(), fileatime($file->url()), 2);
        self::assertSame(100, filemtime($file->url()));
        self::assertSame(100, filectime($file->url()));
    }

    #[Test]
    public function fileGetContentsChangesAttributeTimeOnly(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->setLastModified(100)
             ->setLastAccessed(100)
             ->setLastAttributeModified(100);
        file_get_contents($file->url());
        self::assertEqualsWithDelta(time(), fileatime($file->url()), 2);
        self::assertSame(100, filemtime($file->url()));
        self::assertSame(100, filectime($file->url()));
    }

    #[Test]
    public function openFileWithTruncateChangesAttributeAndModificationTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->setLastModified(100)
             ->setLastAccessed(100)
             ->setLastAttributeModified(100);
        fclose(fopen($file->url(), 'wb'));
        self::assertEqualsWithDelta(time(), fileatime($file->url()), 2);
        self::assertEqualsWithDelta(time(), filemtime($file->url()), 2);
        self::assertEqualsWithDelta(time(), filectime($file->url()), 2);
    }

    #[Test]
    public function readFileChangesAccessTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->setLastModified(100)
             ->setLastAccessed(100)
             ->setLastAttributeModified(100);
        $fp = fopen($file->url(), 'rb');
        $openTime = time();
        sleep(2);
        fread($fp, 1024);
        fclose($fp);
        self::assertSame(100, filemtime($file->url()));
        self::assertEqualsWithDelta($openTime + 2, fileatime($file->url()), 1);
        self::assertSame(100, filectime($file->url()));
    }

    #[Test]
    public function writeFileChangesModificationTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->setLastModified(100)
             ->setLastAccessed(100)
             ->setLastAttributeModified(100);
        $fp = fopen($file->url(), 'wb');
        $openTime = time();
        sleep(2);
        fwrite($fp, 'test');
        fclose($fp);
        self::assertEqualsWithDelta($openTime + 2, filemtime($file->url()), 1);
        self::assertEqualsWithDelta($openTime, fileatime($file->url()), 1);
        self::assertEqualsWithDelta($openTime + 2, filectime($file->url()), 1);
    }

    #[Test]
    public function createNewFileSetsAllTimesToCurrentTime(): void
    {
        $url = VfsStream::url('root/foo.txt');
        file_put_contents($url, 'test');
        self::assertEqualsWithDelta(time(), filemtime($url), 1);
        self::assertSame(filectime($url), fileatime($url));
        self::assertSame(filemtime($url), fileatime($url));
    }

    #[Test]
    public function createNewFileChangesAttributeAndModificationTimeOfContainingDirectory(): void
    {
        $url = VfsStream::url('root/foo.txt');
        file_put_contents($url, 'test');
        self::assertEqualsWithDelta(time(), $this->root->filectime(), 1);
        self::assertEqualsWithDelta(time(), $this->root->filemtime(), 1);
        self::assertSame(50, $this->root->fileatime());
    }

    #[Test]
    public function removeFileChangesAttributeAndModificationTimeOfContainingDirectory(): void
    {
        $file = VfsStream::newFile('baz.txt')
            ->at($this->root)
            ->setLastModified(100)
            ->setLastAccessed(100)
            ->setLastAttributeModified(100);
        $this->root->setLastModified(100)
            ->setLastAccessed(100)
            ->setLastAttributeModified(100);
        unlink($file->url());
        self::assertEqualsWithDelta(time(), $this->root->filectime(), 1);
        self::assertEqualsWithDelta(time(), $this->root->filemtime(), 1);
        self::assertSame(100, $this->root->fileatime());
    }

    #[Test]
    public function renameFileChangesAttributeAndModificationTimeOfAffectedDirectories(): void
    {
        $target = VfsStream::newDirectory('target')
            ->at($this->root)
            ->setLastModified(200)
            ->setLastAccessed(200)
            ->setLastAttributeModified(200);
        $source = VfsStream::newDirectory('bar')->at($this->root);
        $file = VfsStream::newFile('baz.txt')
            ->at($source)
            ->setLastModified(300)
            ->setLastAccessed(300)
            ->setLastAttributeModified(300);
        $source->setLastModified(100)
            ->setLastAccessed(100)
            ->setLastAttributeModified(100);
        rename($file->url(), VfsStream::url('root/target/baz.txt'));
        self::assertEqualsWithDelta(time(), $source->filemtime(), 1);
        self::assertEqualsWithDelta(time(), $source->filectime(), 1);
        self::assertSame(100, $source->fileatime());
        self::assertEqualsWithDelta(time(), $target->filemtime(), 1);
        self::assertEqualsWithDelta(time(), $target->filectime(), 1);
        self::assertSame(200, $target->fileatime());
    }

    #[Test]
    public function renameFileDoesNotChangeFileTimesOfFileItself(): void
    {
        VfsStream::newDirectory('target')->at($this->root);
        $file = VfsStream::newFile('baz.txt')
            ->at($this->root)
            ->setLastModified(300)
            ->setLastAccessed(300)
            ->setLastAttributeModified(300);
        $target = VfsStream::url('root/target/baz.txt');
        rename($file->url(), $target);
        self::assertSame(300, filemtime($target));
        self::assertSame(300, fileatime($target));
        self::assertSame(300, filectime($target));
    }

    #[Test]
    public function truncateFileChangesModificationAndAttributeModificationTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->setContent('content')
             ->at($this->root)
             ->setLastModified(100)
             ->setLastAccessed(100)
             ->setLastAttributeModified(100);
        $fp = fopen($file->url(), 'r+');
        ftruncate($fp, 2);
        fclose($fp);

        self::assertEqualsWithDelta(time(), filemtime($file->url()), 2);
        self::assertEqualsWithDelta(time(), filectime($file->url()), 2);
    }
}
