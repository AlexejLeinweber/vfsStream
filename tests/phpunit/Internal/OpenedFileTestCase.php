<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Internal;

use Alein\VfsStream\File;
use Alein\VfsStream\Internal\OpenedFile;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use const SEEK_CUR;
use const SEEK_END;
use const SEEK_SET;

class OpenedFileTestCase extends TestCase
{
    protected File $file;
    protected OpenedFile $opened;

    protected function setUp(): void
    {
        $this->file = $this->newFile();
        $this->opened = new OpenedFile($this->file);
    }

    protected function newFile(): File
    {
        return VfsStream::newFile('foo');
    }

    /** reads the rest of the content without moving the position */
    private function readRest(): string
    {
        $position = $this->opened->position();
        $rest = $this->opened->read($this->file->size());
        $this->opened->seek($position, SEEK_SET);

        return $rest;
    }

    #[Test]
    public function fileReturnsBaseFile(): void
    {
        self::assertSame($this->file, $this->opened->file());
    }

    #[Test]
    public function handlesOfOneFileKeepTheirOwnPosition(): void
    {
        $this->file->setContent('foobarbaz');
        $other = new OpenedFile($this->file);

        $this->opened->read(3);

        self::assertSame('foo', $other->read(3));
        self::assertSame('bar', $this->opened->read(3));
        self::assertSame(3, $other->position());
    }

    #[Test]
    public function openRewinds(): void
    {
        $this->file->setContent('data');
        $this->opened->read(2);

        $this->opened->open();

        self::assertSame(0, $this->opened->position());
    }

    #[Test]
    public function openForAppendKeepsPositionAtStart(): void
    {
        $this->file->setContent('content');

        $this->opened->openForAppend();

        self::assertSame(0, $this->opened->position());
    }

    #[Test]
    public function appendingHandleWritesToEndWhereverItIsPositioned(): void
    {
        $this->file->setContent('foo');
        $this->opened->openForAppend();
        $this->opened->seek(1, SEEK_SET);

        $this->opened->write('bar');

        self::assertSame('foobar', $this->file->content());
    }

    #[Test]
    public function openWithTruncateRemovesContent(): void
    {
        $this->file->setContent('data');

        $this->opened->openWithTruncate();

        self::assertSame('', $this->file->content());
        self::assertSame(0, $this->opened->position());
    }

    #[Test]
    public function openingChangesOnlyTimeOfLastAccess(): void
    {
        $this->file->setLastAccessed(1)->setLastModified(1)->setLastAttributeModified(1);
        VfsStream::freezeTime(50);

        $this->opened->open();

        self::assertSame([50, 1, 1], $this->times());
    }

    #[Test]
    public function openingWithTruncateChangesAllTimes(): void
    {
        $this->file->setLastAccessed(1)->setLastModified(1)->setLastAttributeModified(1);
        VfsStream::freezeTime(50);

        $this->opened->openWithTruncate();

        self::assertSame([50, 50, 50], $this->times());
    }

    #[Test]
    public function readingChangesOnlyTimeOfLastAccess(): void
    {
        $this->file->setLastAccessed(1)->setLastModified(1)->setLastAttributeModified(1);
        VfsStream::freezeTime(50);

        $this->opened->read(1);

        self::assertSame([50, 1, 1], $this->times());
    }

    #[Test]
    public function writingChangesTimesOfModification(): void
    {
        $this->file->setLastAccessed(1)->setLastModified(1)->setLastAttributeModified(1);
        VfsStream::freezeTime(50);

        $this->opened->write('foo');

        self::assertSame([1, 50, 50], $this->times());
    }

    #[Test]
    public function truncatingChangesTimesOfModification(): void
    {
        $this->file->setLastAccessed(1)->setLastModified(1)->setLastAttributeModified(1);
        VfsStream::freezeTime(50);

        $this->opened->truncate(0);

        self::assertSame([1, 50, 50], $this->times());
    }

    #[Test]
    public function seekingChangesNoTime(): void
    {
        $this->file->setLastAccessed(1)->setLastModified(1)->setLastAttributeModified(1);
        VfsStream::freezeTime(50);

        $this->opened->seek(0, SEEK_END);

        self::assertSame([1, 1, 1], $this->times());
    }

    /** @return array{int, int, int} access, modification and attribute modification time */
    private function times(): array
    {
        return [$this->file->fileatime(), $this->file->filemtime(), $this->file->filectime()];
    }

    #[Test]
    public function isAtEofWhenEmpty(): void
    {
        self::assertTrue($this->opened->eof());
    }

    #[Test]
    public function readFromEmptyFileReturnsEmptyString(): void
    {
        self::assertSame('', $this->opened->read(5));
    }

    #[Test]
    public function readFromEmptyFileDoesNotMovePointer(): void
    {
        $this->opened->read(5);
        self::assertSame(0, $this->opened->position());
    }

    #[Test]
    public function readPastEndMovesPointerOnlyToEnd(): void
    {
        $this->file->setContent('foo');
        $this->opened->read(5);
        self::assertSame(3, $this->opened->position());
    }

    #[Test]
    public function isNotAtEofWhenNotAllContentRead(): void
    {
        $this->file->setContent('foobarbaz');
        self::assertFalse($this->opened->eof());
    }

    #[Test]
    public function readDoesNotChangeFileSize(): void
    {
        $this->file->setContent('foobarbaz');
        $this->opened->read(3);
        self::assertSame(9, $this->file->size());
    }

    #[Test]
    public function partialReads(): void
    {
        $this->file->setContent('foobarbaz');
        self::assertSame('foo', $this->opened->read(3));
        self::assertSame(3, $this->opened->position());
        self::assertFalse($this->opened->eof());

        self::assertSame('bar', $this->opened->read(3));
        self::assertSame(6, $this->opened->position());
        self::assertFalse($this->opened->eof());

        self::assertSame('baz', $this->opened->read(3));
        self::assertSame(9, $this->opened->position());
        self::assertTrue($this->opened->eof());
    }

    #[Test]
    public function readAfterEofReturnsEmptyString(): void
    {
        $this->file->setContent('foobarbaz');
        $this->opened->read(9);
        self::assertSame('', $this->opened->read(3));
    }

    #[Test]
    public function seekWithInvalidSeekCommandReturnsFalse(): void
    {
        self::assertFalse($this->opened->seek(0, 55));
    }

    /** @return iterable<array{int, int, int}> */
    public static function seekPositions(): iterable
    {
        foreach (self::seeks() as [$offset, $whence, $expected]) {
            yield [$offset, $whence, $expected];
        }
    }

    /** @return mixed[][] */
    public static function seeks(): array
    {
        return [
            [0, SEEK_SET, 0, 'foobarbaz'],
            [5, SEEK_SET, 5, 'rbaz'],
            [0, SEEK_END, 0, ''],
            [2, SEEK_END, 2, ''],
        ];
    }

    #[Test]
    #[DataProvider('seekPositions')]
    public function seekEmptyFile(int $offset, int $whence, int $expected): void
    {
        self::assertTrue($this->opened->seek($offset, $whence));
        self::assertSame($expected, $this->opened->position());
    }

    #[Test]
    public function seekEmptyFileWithSEEK_CUR(): void
    {
        $this->opened->seek(5, SEEK_SET);
        self::assertTrue($this->opened->seek(0, SEEK_CUR));
        self::assertSame(5, $this->opened->position());
        self::assertTrue($this->opened->seek(2, SEEK_CUR));
        self::assertSame(7, $this->opened->position());
    }

    #[Test]
    public function seekEmptyFileBeforeBeginningDoesNotChangeOffset(): void
    {
        self::assertFalse($this->opened->seek(-5, SEEK_SET), 'Seek before beginning of file');
        self::assertSame(0, $this->opened->position());
    }

    #[Test]
    #[DataProvider('seeks')]
    public function seekRead(int $offset, int $whence, int $expected, string $remaining): void
    {
        $this->file->setContent('foobarbaz');
        if ($whence === SEEK_END) {
            $expected += 9;
        }

        self::assertTrue($this->opened->seek($offset, $whence));
        self::assertSame($remaining, $this->readRest());
        self::assertSame($expected, $this->opened->position());
    }

    #[Test]
    public function seekFileWithSEEK_CUR(): void
    {
        $this->file->setContent('foobarbaz');
        $this->opened->seek(5, SEEK_SET);
        self::assertTrue($this->opened->seek(0, SEEK_CUR));
        self::assertSame('rbaz', $this->readRest());
        self::assertSame(5, $this->opened->position());
        self::assertTrue($this->opened->seek(2, SEEK_CUR));
        self::assertSame('az', $this->readRest());
        self::assertSame(7, $this->opened->position());
    }

    #[Test]
    public function seekFileBeforeBeginningDoesNotChangeOffset(): void
    {
        $this->file->setContent('foobarbaz');
        self::assertFalse($this->opened->seek(-5, SEEK_SET), 'Seek before beginning of file');
        self::assertSame(0, $this->opened->position());
    }

    #[Test]
    public function writeReturnsAmountsOfBytesWritten(): void
    {
        self::assertSame(3, $this->opened->write('foo'));
    }

    #[Test]
    public function writeEmptyFile(): void
    {
        $this->opened->write('foo');
        $this->opened->write('bar');
        self::assertSame('foobar', $this->file->content());
    }

    #[Test]
    public function write(): void
    {
        $this->file->setContent('foobarbaz');
        $this->opened->seek(3, SEEK_SET);
        $this->opened->write('foo');
        self::assertSame('foofoobaz', $this->file->content());
    }

    #[Test]
    public function truncateRemovesSuperflouosContent(): void
    {
        $this->opened->write('lorem ipsum');
        self::assertTrue($this->opened->truncate(5));
        self::assertSame('lorem', $this->file->content());
    }

    #[Test]
    public function truncateToGreaterSizeAddsZeroBytes(): void
    {
        $this->opened->write('lorem ipsum');
        self::assertTrue($this->opened->truncate(25));
        self::assertSame("lorem ipsum\0\0\0\0\0\0\0\0\0\0\0\0\0\0", $this->file->content());
    }
}
