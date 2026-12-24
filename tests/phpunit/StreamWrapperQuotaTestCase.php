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
use function fopen;
use function fseek;
use function ftruncate;
use function fwrite;

class StreamWrapperQuotaTestCase extends TestCase
{
    use CapturesErrors;

    private Directory $root;

    protected function setUp(): void
    {
        $this->root = VfsStream::setup();
        VfsStream::setQuota(10);
    }

    #[Test]
    public function writeLessThanQuotaWritesEverything(): void
    {
        self::assertSame(9, file_put_contents(VfsStream::url('root/file.txt'), '123456789'));
        self::assertSame('123456789', $this->root->getChild('file.txt')->content());
    }

    #[Test]
    public function writeUpToQotaWritesEverything(): void
    {
        self::assertSame(10, file_put_contents(VfsStream::url('root/file.txt'), '1234567890'));
        self::assertSame('1234567890', $this->root->getChild('file.txt')->content());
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

        self::assertSame('1234567890', $this->root->getChild('file.txt')->content());
    }

    #[Test]
    public function considersAllFilesForQuota(): void
    {
        VfsStream::newFile('foo.txt')
             ->setContent('foo')
             ->at(VfsStream::newDirectory('bar')->at($this->root));
        self::assertErrorTriggered(
            static function (): void {
                file_put_contents(VfsStream::url('root/file.txt'), '12345678901');
            },
            null,
            'file_put_contents(): Only 7 of 11 bytes written, possibly out of free disk space',
        );

        self::assertSame('1234567', $this->root->getChild('file.txt')->content());
    }

    #[Test]
    public function truncateToLessThanQuotaWritesEverything(): void
    {
        $fp = fopen(VfsStream::url('root/file.txt'), 'w+');
        self::assertTrue(ftruncate($fp, 9));
        fclose($fp);
        self::assertSame(9, $this->root->getChild('file.txt')->size());
        self::assertSame("\0\0\0\0\0\0\0\0\0", $this->root->getChild('file.txt')->content());
    }

    #[Test]
    public function truncateUpToQotaWritesEverything(): void
    {
        $fp = fopen(VfsStream::url('root/file.txt'), 'w+');
        self::assertTrue(ftruncate($fp, 10));
        fclose($fp);
        self::assertSame(10, $this->root->getChild('file.txt')->size());
        self::assertSame("\0\0\0\0\0\0\0\0\0\0", $this->root->getChild('file.txt')->content());
    }

    #[Test]
    public function truncateToMoreThanQotaWritesOnlyUpToQuota(): void
    {
        $fp = fopen(VfsStream::url('root/file.txt'), 'w+');
        self::assertTrue(ftruncate($fp, 11));
        fclose($fp);
        self::assertSame(10, $this->root->getChild('file.txt')->size());
        self::assertSame("\0\0\0\0\0\0\0\0\0\0", $this->root->getChild('file.txt')->content());
    }

    #[Test]
    public function truncateConsidersAllFilesForQuota(): void
    {
        VfsStream::newFile('bar.txt')
                 ->setContent('bar')
                 ->at(VfsStream::newDirectory('bar')
                               ->at($this->root));
        $fp = fopen(VfsStream::url('root/file.txt'), 'w+');
        self::assertTrue(ftruncate($fp, 11));
        fclose($fp);
        self::assertSame(7, $this->root->getChild('file.txt')->size());
        self::assertSame("\0\0\0\0\0\0\0", $this->root->getChild('file.txt')->content());
    }

    #[Test]
    public function canNotTruncateToGreaterLengthWhenDiscQuotaReached(): void
    {
        VfsStream::newFile('bar.txt')
                 ->setContent('1234567890')
                 ->at(VfsStream::newDirectory('bar')
                               ->at($this->root));
        $fp = fopen(VfsStream::url('root/file.txt'), 'w+');
        self::assertFalse(ftruncate($fp, 11));
        fclose($fp);
        self::assertSame(0, $this->root->getChild('file.txt')->size());
        self::assertSame('', $this->root->getChild('file.txt')->content());
    }

    #[Test]
    public function truncateOfNonEmptyFileCanGrowByRemainingQuota(): void
    {
        $url = VfsStream::url('root/file.txt');
        file_put_contents($url, '12345');
        $fp = fopen($url, 'r+');
        self::assertTrue(ftruncate($fp, 9));
        fclose($fp);

        self::assertSame("12345\0\0\0\0", file_get_contents($url));
    }

    #[Test]
    public function truncateOfNonEmptyFileBeyondQuotaStopsAtQuota(): void
    {
        $url = VfsStream::url('root/file.txt');
        file_put_contents($url, '12345');
        $fp = fopen($url, 'r+');
        self::assertTrue(ftruncate($fp, 20));
        fclose($fp);

        self::assertSame(10, $this->root->getChild('file.txt')->size());
    }

    #[Test]
    public function overwritingExistingBytesIsPossibleWhenQuotaIsReached(): void
    {
        $url = VfsStream::url('root/file.txt');
        file_put_contents($url, '1234567890');
        $fp = fopen($url, 'r+');
        self::assertSame(2, fwrite($fp, 'ab'));
        fclose($fp);

        self::assertSame('ab34567890', file_get_contents($url));
    }

    #[Test]
    public function writeCrossingEndOfFileGrowsOnlyByRemainingQuota(): void
    {
        $url = VfsStream::url('root/file.txt');
        file_put_contents($url, '12345678');
        $fp = fopen($url, 'r+');
        fseek($fp, 6);
        self::assertSame(4, @fwrite($fp, 'abcdef'));
        fclose($fp);

        self::assertSame('123456abcd', file_get_contents($url));
    }

    #[Test]
    public function writeBehindEndCountsGapAgainstQuota(): void
    {
        $url = VfsStream::url('root/file.txt');
        $fp = fopen($url, 'w');
        fseek($fp, 8);
        self::assertSame(2, @fwrite($fp, 'abcd'));
        fclose($fp);

        self::assertSame(10, $this->root->getChild('file.txt')->size());
    }

    #[Test]
    public function writeBehindQuotaWritesNothing(): void
    {
        $url = VfsStream::url('root/file.txt');
        $fp = fopen($url, 'w');
        fseek($fp, 12);
        self::assertSame(0, @fwrite($fp, 'abcd'));
        fclose($fp);

        self::assertSame(0, $this->root->getChild('file.txt')->size());
    }

    #[Test]
    public function appendingIsLimitedByRemainingQuota(): void
    {
        $url = VfsStream::url('root/file.txt');
        file_put_contents($url, '12345678');
        $fp = fopen($url, 'a');
        fseek($fp, 0);
        self::assertSame(2, @fwrite($fp, 'abcd'));
        fclose($fp);

        self::assertSame('12345678ab', file_get_contents($url));
    }
}
