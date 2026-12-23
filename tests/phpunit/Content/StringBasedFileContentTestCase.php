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

use function bovigo\assert\assertEmptyString;
use function bovigo\assert\assertFalse;
use function bovigo\assert\assertThat;
use function bovigo\assert\assertTrue;
use function bovigo\assert\predicate\equals;

use const SEEK_CUR;
use const SEEK_END;
use const SEEK_SET;

/**
 * Test for Alein\VfsStream\Content\StringBasedFileContent.
 */
class StringBasedFileContentTestCase extends TestCase
{
    /**
     * instance to test
     */
    private StringBasedFileContent $stringBasedFileContent;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->stringBasedFileContent = new StringBasedFileContent('foobarbaz');
    }

    #[Test]
    public function hasContentOriginallySet(): void
    {
        assertThat($this->stringBasedFileContent->content(), equals('foobarbaz'));
    }

    #[Test]
    public function hasNotReachedEofAfterCreation(): void
    {
        assertFalse($this->stringBasedFileContent->eof());
    }

    #[Test]
    public function sizeEqualsLengthOfGivenString(): void
    {
        assertThat($this->stringBasedFileContent->size(), equals(9));
    }

    #[Test]
    public function readReturnsSubstringWithRequestedLength(): void
    {
        assertThat($this->stringBasedFileContent->read(3), equals('foo'));
    }

    #[Test]
    public function readMovesOffset(): void
    {
        assertThat($this->stringBasedFileContent->read(3), equals('foo'));
        assertThat($this->stringBasedFileContent->read(3), equals('bar'));
        assertThat($this->stringBasedFileContent->read(3), equals('baz'));
    }

    #[Test]
    public function readMoreThanSizeReturnsWholeContent(): void
    {
        assertThat($this->stringBasedFileContent->read(10), equals('foobarbaz'));
    }

    #[Test]
    public function readAfterEndReturnsEmptyString(): void
    {
        $this->stringBasedFileContent->read(9);
        assertEmptyString($this->stringBasedFileContent->read(3));
    }

    #[Test]
    public function readDoesNotChangeSize(): void
    {
        $this->stringBasedFileContent->read(3);
        assertThat($this->stringBasedFileContent->size(), equals(9));
    }

    #[Test]
    public function readLessThenSizeDoesNotReachEof(): void
    {
        $this->stringBasedFileContent->read(3);
        assertFalse($this->stringBasedFileContent->eof());
    }

    #[Test]
    public function readSizeReachesEof(): void
    {
        $this->stringBasedFileContent->read(9);
        assertTrue($this->stringBasedFileContent->eof());
    }

    #[Test]
    public function readMoreThanSizeReachesEof(): void
    {
        $this->stringBasedFileContent->read(10);
        assertTrue($this->stringBasedFileContent->eof());
    }

    #[Test]
    public function seekWithInvalidOptionReturnsFalse(): void
    {
        assertFalse($this->stringBasedFileContent->seek(0, 55));
    }

    #[Test]
    public function canSeekToGivenOffset(): void
    {
        assertTrue($this->stringBasedFileContent->seek(5, SEEK_SET));
        assertThat($this->stringBasedFileContent->read(10), equals('rbaz'));
    }

    #[Test]
    public function canSeekFromCurrentOffset(): void
    {
        $this->stringBasedFileContent->seek(5, SEEK_SET);
        assertTrue($this->stringBasedFileContent->seek(2, SEEK_CUR));
        assertThat($this->stringBasedFileContent->read(10), equals('az'));
    }

    #[Test]
    public function canSeekToEnd(): void
    {
        assertTrue($this->stringBasedFileContent->seek(0, SEEK_END));
        assertEmptyString($this->stringBasedFileContent->read(10));
    }

    #[Test]
    public function writeOverwritesExistingContentWhenOffsetNotAtEof(): void
    {
        assertThat($this->stringBasedFileContent->write('bar'), equals(3));
        assertThat($this->stringBasedFileContent->content(), equals('barbarbaz'));
    }

    #[Test]
    public function writeAppendsContentWhenOffsetAtEof(): void
    {
        $this->stringBasedFileContent->seek(0, SEEK_END);
        assertThat($this->stringBasedFileContent->write('bar'), equals(3));
        assertThat($this->stringBasedFileContent->content(), equals('foobarbazbar'));
    }

    #[Test]
    public function truncateRemovesSuperflouosContent(): void
    {
        assertTrue($this->stringBasedFileContent->truncate(6));
        assertThat($this->stringBasedFileContent->content(), equals('foobar'));
    }

    #[Test]
    public function truncateDecreasesSize(): void
    {
        assertTrue($this->stringBasedFileContent->truncate(6));
        assertThat($this->stringBasedFileContent->size(), equals(6));
    }

    #[Test]
    public function truncateToGreaterSizeAddsZeroBytes(): void
    {
        assertTrue($this->stringBasedFileContent->truncate(25));
        assertThat(
            $this->stringBasedFileContent->content(),
            equals("foobarbaz\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0"),
        );
    }

    #[Test]
    public function truncateToGreaterSizeIncreasesSize(): void
    {
        assertTrue($this->stringBasedFileContent->truncate(25));
        assertThat($this->stringBasedFileContent->size(), equals(25));
    }
}
