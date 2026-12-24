<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Content;

use Alein\VfsStream\Content\StringBasedFileContent;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use const SEEK_CUR;
use const SEEK_END;
use const SEEK_SET;

class StringBasedFileContentTestCase extends TestCase
{
    private StringBasedFileContent $stringBasedFileContent;

    protected function setUp(): void
    {
        $this->stringBasedFileContent = new StringBasedFileContent('foobarbaz');
    }

    #[Test]
    public function hasContentOriginallySet(): void
    {
        self::assertSame('foobarbaz', $this->stringBasedFileContent->content());
    }

    #[Test]
    public function hasNotReachedEofAfterCreation(): void
    {
        self::assertFalse($this->stringBasedFileContent->eof());
    }

    #[Test]
    public function sizeEqualsLengthOfGivenString(): void
    {
        self::assertSame(9, $this->stringBasedFileContent->size());
    }

    #[Test]
    public function readReturnsSubstringWithRequestedLength(): void
    {
        self::assertSame('foo', $this->stringBasedFileContent->read(3));
    }

    #[Test]
    public function readMovesOffset(): void
    {
        self::assertSame('foo', $this->stringBasedFileContent->read(3));
        self::assertSame('bar', $this->stringBasedFileContent->read(3));
        self::assertSame('baz', $this->stringBasedFileContent->read(3));
    }

    #[Test]
    public function readMoreThanSizeReturnsWholeContent(): void
    {
        self::assertSame('foobarbaz', $this->stringBasedFileContent->read(10));
    }

    #[Test]
    public function readAfterEndReturnsEmptyString(): void
    {
        $this->stringBasedFileContent->read(9);
        self::assertSame('', $this->stringBasedFileContent->read(3));
    }

    #[Test]
    public function readDoesNotChangeSize(): void
    {
        $this->stringBasedFileContent->read(3);
        self::assertSame(9, $this->stringBasedFileContent->size());
    }

    #[Test]
    public function readLessThenSizeDoesNotReachEof(): void
    {
        $this->stringBasedFileContent->read(3);
        self::assertFalse($this->stringBasedFileContent->eof());
    }

    #[Test]
    public function readSizeReachesEof(): void
    {
        $this->stringBasedFileContent->read(9);
        self::assertTrue($this->stringBasedFileContent->eof());
    }

    #[Test]
    public function readMoreThanSizeReachesEof(): void
    {
        $this->stringBasedFileContent->read(10);
        self::assertTrue($this->stringBasedFileContent->eof());
    }

    #[Test]
    public function seekWithInvalidOptionReturnsFalse(): void
    {
        self::assertFalse($this->stringBasedFileContent->seek(0, 55));
    }

    #[Test]
    public function canSeekToGivenOffset(): void
    {
        self::assertTrue($this->stringBasedFileContent->seek(5, SEEK_SET));
        self::assertSame('rbaz', $this->stringBasedFileContent->read(10));
    }

    #[Test]
    public function canSeekFromCurrentOffset(): void
    {
        $this->stringBasedFileContent->seek(5, SEEK_SET);
        self::assertTrue($this->stringBasedFileContent->seek(2, SEEK_CUR));
        self::assertSame('az', $this->stringBasedFileContent->read(10));
    }

    #[Test]
    public function canSeekToEnd(): void
    {
        self::assertTrue($this->stringBasedFileContent->seek(0, SEEK_END));
        self::assertSame('', $this->stringBasedFileContent->read(10));
    }

    #[Test]
    public function writeOverwritesExistingContentWhenOffsetNotAtEof(): void
    {
        self::assertSame(3, $this->stringBasedFileContent->write('bar'));
        self::assertSame('barbarbaz', $this->stringBasedFileContent->content());
    }

    #[Test]
    public function writeAppendsContentWhenOffsetAtEof(): void
    {
        $this->stringBasedFileContent->seek(0, SEEK_END);
        self::assertSame(3, $this->stringBasedFileContent->write('bar'));
        self::assertSame('foobarbazbar', $this->stringBasedFileContent->content());
    }

    #[Test]
    public function truncateRemovesSuperflouosContent(): void
    {
        self::assertTrue($this->stringBasedFileContent->truncate(6));
        self::assertSame('foobar', $this->stringBasedFileContent->content());
    }

    #[Test]
    public function truncateDecreasesSize(): void
    {
        self::assertTrue($this->stringBasedFileContent->truncate(6));
        self::assertSame(6, $this->stringBasedFileContent->size());
    }

    #[Test]
    public function truncateToGreaterSizeAddsZeroBytes(): void
    {
        self::assertTrue($this->stringBasedFileContent->truncate(25));
        self::assertSame("foobarbaz\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0", $this->stringBasedFileContent->content());
    }

    #[Test]
    public function truncateToGreaterSizeIncreasesSize(): void
    {
        self::assertTrue($this->stringBasedFileContent->truncate(25));
        self::assertSame(25, $this->stringBasedFileContent->size());
    }

    #[Test]
    public function writeBehindEndFillsGapWithNullBytes(): void
    {
        $this->stringBasedFileContent->seek(3, SEEK_END);
        $this->stringBasedFileContent->write('x');

        self::assertSame("foobarbaz\0\0\0x", $this->stringBasedFileContent->content());
    }

    #[Test]
    public function writingNothingBehindEndDoesNotChangeContent(): void
    {
        $this->stringBasedFileContent->seek(3, SEEK_END);

        self::assertSame(0, $this->stringBasedFileContent->write(''));
        self::assertSame('foobarbaz', $this->stringBasedFileContent->content());
    }
}
