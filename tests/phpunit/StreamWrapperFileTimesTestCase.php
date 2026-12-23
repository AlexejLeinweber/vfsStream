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

use function bovigo\assert\assertThat;
use function bovigo\assert\predicate\equals;
use function fclose;
use function file_get_contents;
use function file_put_contents;
use function fileatime;
use function filectime;
use function filemtime;
use function fopen;
use function fread;
use function fwrite;
use function rename;
use function sleep;
use function time;
use function unlink;

/**
 * Test for Alein\VfsStream\StreamWrapper.
 *
 * @since  0.9.0
 */
class StreamWrapperFileTimesTestCase extends TestCase
{
    private Directory $root;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->root = VfsStream::setup()
             ->lastModified(50)
             ->lastAccessed(50)
             ->lastAttributeModified(50);
    }

    /** @test */
    #[Test]
    public function filemtimeEqualStreamTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->lastModified(100);
        assertThat(filemtime($file->url()), equals($file->filemtime()));
    }

    /** @test */
    #[Test]
    public function fileatimeEqualStreamTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->lastAccessed(100);
        assertThat(fileatime($file->url()), equals($file->fileatime()));
    }

    /** @test */
    #[Test]
    public function filectimeEqualStreamTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->lastAttributeModified(100);
        assertThat(filectime($file->url()), equals($file->filectime()));
    }

    /**
     * @test
     * @group  issue_7
     * @group  issue_26
     */
    #[Test]
    #[Group('issue_7')]
    #[Group('issue_26')]
    public function openFileChangesAttributeTimeOnly(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->lastModified(100)
             ->lastAccessed(100)
             ->lastAttributeModified(100);
        fclose(fopen($file->url(), 'rb'));
        assertThat(fileatime($file->url()), equals(time(), 2));
        assertThat(filemtime($file->url()), equals(100));
        assertThat(filectime($file->url()), equals(100));
    }

    /**
     * @test
     * @group  issue_7
     * @group  issue_26
     */
    #[Test]
    #[Group('issue_7')]
    #[Group('issue_26')]
    public function fileGetContentsChangesAttributeTimeOnly(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->lastModified(100)
             ->lastAccessed(100)
             ->lastAttributeModified(100);
        file_get_contents($file->url());
        assertThat(fileatime($file->url()), equals(time(), 2));
        assertThat(filemtime($file->url()), equals(100));
        assertThat(filectime($file->url()), equals(100));
    }

    /**
     * @test
     * @group  issue_7
     * @group  issue_26
     */
    #[Test]
    #[Group('issue_7')]
    #[Group('issue_26')]
    public function openFileWithTruncateChangesAttributeAndModificationTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->lastModified(100)
             ->lastAccessed(100)
             ->lastAttributeModified(100);
        fclose(fopen($file->url(), 'wb'));
        assertThat(fileatime($file->url()), equals(time(), 2));
        assertThat(filemtime($file->url()), equals(time(), 2));
        assertThat(filectime($file->url()), equals(100));
    }

    /**
     * @test
     * @group  issue_7
     */
    #[Test]
    #[Group('issue_7')]
    public function readFileChangesAccessTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->lastModified(100)
             ->lastAccessed(100)
             ->lastAttributeModified(100);
        $fp = fopen($file->url(), 'rb');
        $openTime = time();
        sleep(2);
        fread($fp, 1024);
        fclose($fp);
        assertThat(filemtime($file->url()), equals(100));
        assertThat(fileatime($file->url()), equals($openTime + 2, 1));
        assertThat(filectime($file->url()), equals(100));
    }

    /**
     * @test
     * @group  issue_7
     */
    #[Test]
    #[Group('issue_7')]
    public function writeFileChangesModificationTime(): void
    {
        $file = VfsStream::newFile('foo.txt')
             ->at($this->root)
             ->lastModified(100)
             ->lastAccessed(100)
             ->lastAttributeModified(100);
        $fp = fopen($file->url(), 'wb');
        $openTime = time();
        sleep(2);
        fwrite($fp, 'test');
        fclose($fp);
        assertThat(filemtime($file->url()), equals($openTime + 2, 1));
        assertThat(fileatime($file->url()), equals($openTime, 1));
        assertThat(filectime($file->url()), equals(100));
    }

    /**
     * @test
     * @group  issue_7
     */
    #[Test]
    #[Group('issue_7')]
    public function createNewFileSetsAllTimesToCurrentTime(): void
    {
        $url = VfsStream::url('root/foo.txt');
        file_put_contents($url, 'test');
        assertThat(filemtime($url), equals(time(), 1));
        assertThat(fileatime($url), equals(filectime($url)));
        assertThat(fileatime($url), equals(filemtime($url)));
    }

    /**
     * @test
     * @group  issue_7
     */
    #[Test]
    #[Group('issue_7')]
    public function createNewFileChangesAttributeAndModificationTimeOfContainingDirectory(): void
    {
        $url = VfsStream::url('root/foo.txt');
        file_put_contents($url, 'test');
        assertThat($this->root->filemtime(), equals(time(), 1));
        assertThat($this->root->filemtime(), equals(time(), 1));
        assertThat($this->root->fileatime(), equals(50));
    }

    /**
     * @test
     * @group  issue_7
     */
    // public function addNewFileNameWithLinkFunctionChangesAttributeTimeOfOriginalFile()
    // {
    //     $this->markTestSkipped('Links are currently not supported by vfsStream.');
    // }

    /**
     * @test
     * @group  issue_7
     */
    // public function addNewFileNameWithLinkFunctionChangesAttributeAndModificationTimeOfDirectoryContainingLink()
    // {
    //     $this->markTestSkipped('Links are currently not supported by vfsStream.');
    // }

    /**
     * @test
     * @group  issue_7
     */
    #[Test]
    #[Group('issue_7')]
    public function removeFileChangesAttributeAndModificationTimeOfContainingDirectory(): void
    {
        $file = VfsStream::newFile('baz.txt')
            ->at($this->root)
            ->lastModified(100)
            ->lastAccessed(100)
            ->lastAttributeModified(100);
        $this->root->lastModified(100)
            ->lastAccessed(100)
            ->lastAttributeModified(100);
        unlink($file->url());
        assertThat($this->root->filemtime(), equals(time(), 1));
        assertThat($this->root->filemtime(), equals(time(), 1));
        assertThat($this->root->fileatime(), equals(100));
    }

    /**
     * @test
     * @group  issue_7
     */
    #[Test]
    #[Group('issue_7')]
    public function renameFileChangesAttributeAndModificationTimeOfAffectedDirectories(): void
    {
        $target = VfsStream::newDirectory('target')
            ->at($this->root)
            ->lastModified(200)
            ->lastAccessed(200)
            ->lastAttributeModified(200);
        $source = VfsStream::newDirectory('bar')->at($this->root);
        $file = VfsStream::newFile('baz.txt')
            ->at($source)
            ->lastModified(300)
            ->lastAccessed(300)
            ->lastAttributeModified(300);
        $source->lastModified(100)
            ->lastAccessed(100)
            ->lastAttributeModified(100);
        rename($file->url(), VfsStream::url('root/target/baz.txt'));
        assertThat($source->filemtime(), equals(time(), 1));
        assertThat($source->filectime(), equals(time(), 1));
        assertThat($source->fileatime(), equals(100));
        assertThat($target->filemtime(), equals(time(), 1));
        assertThat($target->filectime(), equals(time(), 1));
        assertThat($target->fileatime(), equals(200));
    }

    /**
     * @test
     * @group  issue_7
     */
    #[Test]
    #[Group('issue_7')]
    public function renameFileDoesNotChangeFileTimesOfFileItself(): void
    {
        VfsStream::newDirectory('target')->at($this->root);
        $file = VfsStream::newFile('baz.txt')
            ->at($this->root)
            ->lastModified(300)
            ->lastAccessed(300)
            ->lastAttributeModified(300);
        $target = VfsStream::url('root/target/baz.txt');
        rename($file->url(), $target);
        assertThat(filemtime($target), equals(300));
        assertThat(fileatime($target), equals(300));
        assertThat(filectime($target), equals(300));
    }

    /**
     * @test
     * @group  issue_7
     */
    // public function changeFileAttributesChangesAttributeTimeOfFileItself()
    // {
    //     $this->markTestSkipped(
    //        'Changing file attributes via stream wrapper for self-defined streams is not supported by PHP.'
    //     );
    // }
}
