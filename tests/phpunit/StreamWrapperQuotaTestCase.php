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
use function file_put_contents;
use function fopen;
use function ftruncate;

/**
 * Test for quota related functionality of Alein\VfsStream\StreamWrapper.
 */
class StreamWrapperQuotaTestCase extends TestCase
{
    use CapturesErrors;

    /**
     * access to root
     */
    private Directory $root;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->root = VfsStream::setup();
        VfsStream::setQuota(10);
    }

    #[Test]
    public function writeLessThanQuotaWritesEverything(): void
    {
        self::assertSame(9, file_put_contents(VfsStream::url('root/file.txt'), '123456789'));
        self::assertSame('123456789', $this->root->getChild('file.txt')->getContent());
    }

    #[Test]
    public function writeUpToQotaWritesEverything(): void
    {
        self::assertSame(10, file_put_contents(VfsStream::url('root/file.txt'), '1234567890'));
        self::assertSame('1234567890', $this->root->getChild('file.txt')->getContent());
    }

    #[Test]
    public function writeMoreThanQotaWritesOnlyUpToQuota(): void
    {
        self::assertErrorTriggered(
            static function (): void {
                file_put_contents(VfsStream::url('root/file.txt'), '12345678901');
            },
            null,
            'file_put_contents(): Only 10 of 11 bytes written, possibly out of free disk space',
        );

        self::assertSame('1234567890', $this->root->getChild('file.txt')->getContent());
    }

    #[Test]
    public function considersAllFilesForQuota(): void
    {
        VfsStream::newFile('foo.txt')
             ->withContent('foo')
             ->at(VfsStream::newDirectory('bar')->at($this->root));
        self::assertErrorTriggered(
            static function (): void {
                file_put_contents(VfsStream::url('root/file.txt'), '12345678901');
            },
            null,
            'file_put_contents(): Only 7 of 11 bytes written, possibly out of free disk space',
        );

        self::assertSame('1234567', $this->root->getChild('file.txt')->getContent());
    }

    #[Test]
    public function truncateToLessThanQuotaWritesEverything(): void
    {
        $fp = fopen(VfsStream::url('root/file.txt'), 'w+');
        self::assertTrue(ftruncate($fp, 9));
        fclose($fp);
        self::assertSame(9, $this->root->getChild('file.txt')->size());
        self::assertSame("\0\0\0\0\0\0\0\0\0", $this->root->getChild('file.txt')->getContent());
    }

    #[Test]
    public function truncateUpToQotaWritesEverything(): void
    {
        $fp = fopen(VfsStream::url('root/file.txt'), 'w+');
        self::assertTrue(ftruncate($fp, 10));
        fclose($fp);
        self::assertSame(10, $this->root->getChild('file.txt')->size());
        self::assertSame("\0\0\0\0\0\0\0\0\0\0", $this->root->getChild('file.txt')->getContent());
    }

    #[Test]
    public function truncateToMoreThanQotaWritesOnlyUpToQuota(): void
    {
        $fp = fopen(VfsStream::url('root/file.txt'), 'w+');
        self::assertTrue(ftruncate($fp, 11));
        fclose($fp);
        self::assertSame(10, $this->root->getChild('file.txt')->size());
        self::assertSame("\0\0\0\0\0\0\0\0\0\0", $this->root->getChild('file.txt')->getContent());
    }

    #[Test]
    public function truncateConsidersAllFilesForQuota(): void
    {
        VfsStream::newFile('bar.txt')
                 ->withContent('bar')
                 ->at(VfsStream::newDirectory('bar')
                               ->at($this->root));
        $fp = fopen(VfsStream::url('root/file.txt'), 'w+');
        self::assertTrue(ftruncate($fp, 11));
        fclose($fp);
        self::assertSame(7, $this->root->getChild('file.txt')->size());
        self::assertSame("\0\0\0\0\0\0\0", $this->root->getChild('file.txt')->getContent());
    }

    #[Test]
    public function canNotTruncateToGreaterLengthWhenDiscQuotaReached(): void
    {
        VfsStream::newFile('bar.txt')
                 ->withContent('1234567890')
                 ->at(VfsStream::newDirectory('bar')
                               ->at($this->root));
        $fp = fopen(VfsStream::url('root/file.txt'), 'w+');
        self::assertFalse(ftruncate($fp, 11));
        fclose($fp);
        self::assertSame(0, $this->root->getChild('file.txt')->size());
        self::assertSame('', $this->root->getChild('file.txt')->getContent());
    }
}
