<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Content;

use Alein\VfsStream\Content\LargeFileContent;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\assertThat;
use function bovigo\assert\assertTrue;
use function bovigo\assert\predicate\equals;
use function str_repeat;

use const SEEK_END;
use const SEEK_SET;

/**
 * Test for Alein\VfsStream\Content\LargeFileContent.
 */
class LargeFileContentTestCase extends TestCase
{
    /**
     * instance to test
     */
    private LargeFileContent $largeFileContent;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->largeFileContent = new LargeFileContent(100);
    }

    #[Test]
    public function hasSizeOriginallyGiven(): void
    {
        assertThat($this->largeFileContent->size(), equals(100));
    }

    #[Test]
    public function contentIsFilledUpWithSpacesIfNoDataWritten(): void
    {
        assertThat($this->largeFileContent->content(), equals(str_repeat(' ', 100)));
    }

    #[Test]
    public function readReturnsSpacesWhenNothingWrittenAtOffset(): void
    {
        assertThat($this->largeFileContent->read(10), equals(str_repeat(' ', 10)));
    }

    #[Test]
    public function readReturnsContentFilledWithSpaces(): void
    {
        $this->largeFileContent->write('foobarbaz');
        $this->largeFileContent->seek(0, SEEK_SET);
        assertThat($this->largeFileContent->read(10), equals('foobarbaz '));
    }

    #[Test]
    public function writeReturnsAmounfOfWrittenBytes(): void
    {
        assertThat($this->largeFileContent->write('foobarbaz'), equals(9));
    }

    #[Test]
    public function writesDataAtStartWhenOffsetNotMoved(): void
    {
        $this->largeFileContent->write('foobarbaz');
        assertThat(
            $this->largeFileContent->content(),
            equals('foobarbaz' . str_repeat(' ', 91)),
        );
    }

    #[Test]
    public function writeDataAtStartDoesNotIncreaseSize(): void
    {
        $this->largeFileContent->write('foobarbaz');
        assertThat($this->largeFileContent->size(), equals(100));
    }

    #[Test]
    public function writesDataAtOffsetWhenOffsetMoved(): void
    {
        $this->largeFileContent->seek(50, SEEK_SET);
        $this->largeFileContent->write('foobarbaz');
        assertThat(
            $this->largeFileContent->content(),
            equals(str_repeat(' ', 50) . 'foobarbaz' . str_repeat(' ', 41)),
        );
    }

    #[Test]
    public function writeDataInBetweenDoesNotIncreaseSize(): void
    {
        $this->largeFileContent->seek(50, SEEK_SET);
        $this->largeFileContent->write('foobarbaz');
        assertThat($this->largeFileContent->size(), equals(100));
    }

    #[Test]
    public function writesDataOverEndWhenOffsetAndDataLengthLargerThanSize(): void
    {
        $this->largeFileContent->seek(95, SEEK_SET);
        $this->largeFileContent->write('foobarbaz');
        assertThat(
            $this->largeFileContent->content(),
            equals(str_repeat(' ', 95) . 'foobarbaz'),
        );
    }

    #[Test]
    public function writeDataOverLastOffsetIncreasesSize(): void
    {
        $this->largeFileContent->seek(95, SEEK_SET);
        $this->largeFileContent->write('foobarbaz');
        assertThat($this->largeFileContent->size(), equals(104));
    }

    #[Test]
    public function writesDataAfterEndWhenOffsetAfterEnd(): void
    {
        $this->largeFileContent->seek(0, SEEK_END);
        $this->largeFileContent->write('foobarbaz');
        assertThat(
            $this->largeFileContent->content(),
            equals(str_repeat(' ', 100) . 'foobarbaz'),
        );
    }

    #[Test]
    public function writeDataAfterLastOffsetIncreasesSize(): void
    {
        $this->largeFileContent->seek(0, SEEK_END);
        $this->largeFileContent->write('foobarbaz');
        assertThat($this->largeFileContent->size(), equals(109));
    }

    #[Test]
    public function truncateReducesSize(): void
    {
        assertTrue($this->largeFileContent->truncate(50));
        assertThat($this->largeFileContent->size(), equals(50));
    }

    #[Test]
    public function truncateRemovesWrittenContentAfterOffset(): void
    {
        $this->largeFileContent->seek(45, SEEK_SET);
        $this->largeFileContent->write('foobarbaz');
        $this->largeFileContent->truncate(50);
        assertThat(
            $this->largeFileContent->content(),
            equals(str_repeat(' ', 45) . 'fooba'),
        );
    }

    #[Test]
    public function createInstanceWithKilobytes(): void
    {
        assertThat(LargeFileContent::withKilobytes(100)->size(), equals(100 * 1024));
    }

    #[Test]
    public function createInstanceWithMegabytes(): void
    {
        assertThat(LargeFileContent::withMegabytes(100)->size(), equals(100 * 1024 * 1024));
    }

    #[Test]
    public function createInstanceWithGigabytes(): void
    {
        assertThat(LargeFileContent::withGigabytes(100)->size(), equals(100 * 1024 * 1024 * 1024));
    }
}
