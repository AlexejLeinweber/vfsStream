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

use function str_repeat;

use const SEEK_END;
use const SEEK_SET;

class LargeFileContentTestCase extends TestCase
{
    private LargeFileContent $largeFileContent;

    protected function setUp(): void
    {
        $this->largeFileContent = new LargeFileContent(100);
    }

    #[Test]
    public function readAtEndReturnsOnlyRemainingBytes(): void
    {
        $this->largeFileContent->seek(98, SEEK_SET);

        self::assertSame('  ', $this->largeFileContent->read(5));
        self::assertTrue($this->largeFileContent->eof());
    }

    #[Test]
    public function hasSizeOriginallyGiven(): void
    {
        self::assertSame(100, $this->largeFileContent->size());
    }

    #[Test]
    public function contentIsFilledUpWithSpacesIfNoDataWritten(): void
    {
        self::assertSame(str_repeat(' ', 100), $this->largeFileContent->content());
    }

    #[Test]
    public function readReturnsSpacesWhenNothingWrittenAtOffset(): void
    {
        self::assertSame(str_repeat(' ', 10), $this->largeFileContent->read(10));
    }

    #[Test]
    public function readReturnsContentFilledWithSpaces(): void
    {
        $this->largeFileContent->write('foobarbaz');
        $this->largeFileContent->seek(0, SEEK_SET);
        self::assertSame('foobarbaz ', $this->largeFileContent->read(10));
    }

    #[Test]
    public function writeReturnsAmounfOfWrittenBytes(): void
    {
        self::assertSame(9, $this->largeFileContent->write('foobarbaz'));
    }

    #[Test]
    public function writesDataAtStartWhenOffsetNotMoved(): void
    {
        $this->largeFileContent->write('foobarbaz');
        self::assertSame('foobarbaz' . str_repeat(' ', 91), $this->largeFileContent->content());
    }

    #[Test]
    public function writeDataAtStartDoesNotIncreaseSize(): void
    {
        $this->largeFileContent->write('foobarbaz');
        self::assertSame(100, $this->largeFileContent->size());
    }

    #[Test]
    public function writesDataAtOffsetWhenOffsetMoved(): void
    {
        $this->largeFileContent->seek(50, SEEK_SET);
        $this->largeFileContent->write('foobarbaz');
        self::assertSame(str_repeat(' ', 50) . 'foobarbaz' . str_repeat(' ', 41), $this->largeFileContent->content());
    }

    #[Test]
    public function writeDataInBetweenDoesNotIncreaseSize(): void
    {
        $this->largeFileContent->seek(50, SEEK_SET);
        $this->largeFileContent->write('foobarbaz');
        self::assertSame(100, $this->largeFileContent->size());
    }

    #[Test]
    public function writesDataOverEndWhenOffsetAndDataLengthLargerThanSize(): void
    {
        $this->largeFileContent->seek(95, SEEK_SET);
        $this->largeFileContent->write('foobarbaz');
        self::assertSame(str_repeat(' ', 95) . 'foobarbaz', $this->largeFileContent->content());
    }

    #[Test]
    public function writeDataOverLastOffsetIncreasesSize(): void
    {
        $this->largeFileContent->seek(95, SEEK_SET);
        $this->largeFileContent->write('foobarbaz');
        self::assertSame(104, $this->largeFileContent->size());
    }

    #[Test]
    public function writesDataAfterEndWhenOffsetAfterEnd(): void
    {
        $this->largeFileContent->seek(0, SEEK_END);
        $this->largeFileContent->write('foobarbaz');
        self::assertSame(str_repeat(' ', 100) . 'foobarbaz', $this->largeFileContent->content());
    }

    #[Test]
    public function writeDataAfterLastOffsetIncreasesSize(): void
    {
        $this->largeFileContent->seek(0, SEEK_END);
        $this->largeFileContent->write('foobarbaz');
        self::assertSame(109, $this->largeFileContent->size());
    }

    #[Test]
    public function truncateReducesSize(): void
    {
        self::assertTrue($this->largeFileContent->truncate(50));
        self::assertSame(50, $this->largeFileContent->size());
    }

    #[Test]
    public function truncateRemovesWrittenContentAfterOffset(): void
    {
        $this->largeFileContent->seek(45, SEEK_SET);
        $this->largeFileContent->write('foobarbaz');
        $this->largeFileContent->truncate(50);
        self::assertSame(str_repeat(' ', 45) . 'fooba', $this->largeFileContent->content());
    }

    #[Test]
    public function createInstanceWithKilobytes(): void
    {
        self::assertSame(100 * 1024, LargeFileContent::withKilobytes(100)->size());
    }

    #[Test]
    public function createInstanceWithMegabytes(): void
    {
        self::assertSame(100 * 1024 * 1024, LargeFileContent::withMegabytes(100)->size());
    }

    #[Test]
    public function createInstanceWithGigabytes(): void
    {
        self::assertSame(100 * 1024 * 1024 * 1024, LargeFileContent::withGigabytes(100)->size());
    }

    #[Test]
    public function writeBehindEndIncreasesSizeUpToEndOfWrittenData(): void
    {
        $this->largeFileContent->seek(10, SEEK_END);
        $this->largeFileContent->write('abc');

        self::assertSame(113, $this->largeFileContent->size());
        self::assertSame(str_repeat(' ', 110) . 'abc', $this->largeFileContent->content());
    }

    #[Test]
    public function truncateRemovesDataFromNewSizeOn(): void
    {
        $content = new LargeFileContent(10);
        $content->seek(5, SEEK_SET);
        $content->write('x');

        $content->truncate(5);
        $content->truncate(10);

        self::assertSame(str_repeat(' ', 10), $content->content());
    }
}
