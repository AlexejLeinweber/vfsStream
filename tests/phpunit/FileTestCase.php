<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Content\FileContent;
use Alein\VfsStream\Content\StringBasedFileContent;
use Alein\VfsStream\ContentType;
use Alein\VfsStream\File;
use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStream;
use Alein\VfsStream\VfsStreamException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TypeError;

use function fopen;
use function uniqid;

use const LOCK_EX;
use const LOCK_NB;
use const SEEK_CUR;
use const SEEK_END;
use const SEEK_SET;

class FileTestCase extends TestCase
{
    use CapturesErrors;

    protected File $file;

    protected function setUp(): void
    {
        $this->file = VfsStream::newFile('foo');
    }

    #[Test]
    public function lockIgnoresNonBlockingFlag(): void
    {
        $owner = new StreamWrapper();

        self::assertTrue($this->file->lock($owner, LOCK_EX | LOCK_NB));
        self::assertTrue($this->file->hasExclusiveLock($owner));
    }

    #[Test]
    public function streamNotOpenedThroughVfsStreamCanNotHoldLock(): void
    {
        $this->expectException(VfsStreamException::class);

        $this->file->getResourceId(fopen('php://memory', 'rb'));
    }

    #[Test]
    public function streamNotOpenedThroughVfsStreamIsRejectedWithoutWarning(): void
    {
        $stream = fopen('php://memory', 'rb');

        $error = self::captureLastError(function () use ($stream): void {
            try {
                $this->file->getResourceId($stream);
            } catch (VfsStreamException) {
            }
        });

        self::assertNull($error);
    }

    #[Test]
    public function invalidCharacterInNameThrowsException(): void
    {
        $this->expectException(VfsStreamException::class);

        new File('foo/bar');
    }

    #[Test]
    public function isOfTypeFile(): void
    {
        self::assertSame(ContentType::File, $this->file->getType());
    }

    #[Test]
    public function appliesForSelf(): void
    {
        self::assertTrue($this->file->matchesPath('foo'));
    }

    #[Test]
    public function doesNotApplyForSubDirectories(): void
    {
        self::assertFalse($this->file->matchesPath('foo/bar'));
    }

    #[Test]
    public function doesNotApplyForOtherNames(): void
    {
        self::assertFalse($this->file->matchesPath('bar'));
    }

    #[Test]
    public function hasGivenName(): void
    {
        self::assertSame('foo', $this->file->getName());
    }

    #[Test]
    public function canBeRenamed(): void
    {
        $this->file->rename('bar');
        self::assertSame('bar', $this->file->getName());
        self::assertFalse($this->file->matchesPath('foo'));
        self::assertFalse($this->file->matchesPath('foo/bar'));
        self::assertTrue($this->file->matchesPath('bar'));
    }

    #[Test]
    public function emptyNameThrowsException(): void
    {
        $this->expectException(VfsStreamException::class);
        $this->expectExceptionMessage('Name of a file can not be empty.');

        VfsStream::newFile('');
    }

    #[Test]
    public function renameToEmptyNameThrowsException(): void
    {
        $this->expectException(VfsStreamException::class);
        $this->expectExceptionMessage('Name of a file can not be empty.');

        $this->file->rename('');
    }

    #[Test]
    public function renameToInvalidNameThrowsException(): void
    {
        $this->expectException(VfsStreamException::class);

        $this->file->rename('foo/baz');
    }

    #[Test]
    public function hasNoContentByDefault(): void
    {
        self::assertSame('', $this->file->content());
    }

    #[Test]
    public function contentCanBeChanged(): void
    {
        $this->file->setContent('bar');
        self::assertSame('bar', $this->file->content());
    }

    #[Test]
    public function isAtEofWhenEmpty(): void
    {
        self::assertTrue($this->file->eof());
    }

    #[Test]
    public function fileSizeIs0WhenEmpty(): void
    {
        self::assertSame(0, $this->file->size());
    }

    #[Test]
    public function readFromEmptyFileReturnsEmptyString(): void
    {
        self::assertSame('', $this->file->read(5));
    }

    #[Test]
    public function readFromEmptyFileDoesNotMovePointer(): void
    {
        $this->file->read(5);
        self::assertSame(0, $this->file->position());
    }

    #[Test]
    public function readPastEndMovesPointerOnlyToEnd(): void
    {
        $this->file->setContent('foo');
        $this->file->read(5);
        self::assertSame(3, $this->file->position());
    }

    #[Test]
    public function isNotAtEofWhenNotAllContentRead(): void
    {
        $this->file->setContent('foobarbaz');
        self::assertFalse($this->file->eof());
    }

    #[Test]
    public function fileSizeEqualsSizeOfContent(): void
    {
        $this->file->setContent('foobarbaz');
        self::assertSame(9, $this->file->size());
    }

    #[Test]
    public function readDoesNotChangeFileSize(): void
    {
        $this->file->setContent('foobarbaz');
        $this->file->read(3);
        self::assertSame(9, $this->file->size());
    }

    #[Test]
    public function partialReads(): void
    {
        $this->file->setContent('foobarbaz');
        self::assertSame('foo', $this->file->read(3));
        self::assertSame(3, $this->file->position());
        self::assertFalse($this->file->eof());

        self::assertSame('bar', $this->file->read(3));
        self::assertSame(6, $this->file->position());
        self::assertFalse($this->file->eof());

        self::assertSame('baz', $this->file->read(3));
        self::assertSame(9, $this->file->position());
        self::assertTrue($this->file->eof());
    }

    #[Test]
    public function readAfterEofReturnsEmptyString(): void
    {
        $this->file->setContent('foobarbaz');
        $this->file->read(9);
        self::assertSame('', $this->file->read(3));
    }

    #[Test]
    public function seekWithInvalidSeekCommandReturnsFalse(): void
    {
        self::assertFalse($this->file->seek(0, 55));
    }

    #[Test]
    public function seekWithoutWhenceDefaultsToSeekSet(): void
    {
        $this->file->setContent('foobarbaz');
        $this->file->seek(5, SEEK_SET);
        self::assertTrue($this->file->seek(3));
        self::assertSame('barbaz', $this->file->readUntilEnd());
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
        self::assertTrue($this->file->seek($offset, $whence));
        self::assertSame($expected, $this->file->position());
    }

    #[Test]
    public function seekEmptyFileWithSEEK_CUR(): void
    {
        $this->file->seek(5, SEEK_SET);
        self::assertTrue($this->file->seek(0, SEEK_CUR));
        self::assertSame(5, $this->file->position());
        self::assertTrue($this->file->seek(2, SEEK_CUR));
        self::assertSame(7, $this->file->position());
    }

    #[Test]
    public function seekEmptyFileBeforeBeginningDoesNotChangeOffset(): void
    {
        self::assertFalse($this->file->seek(-5, SEEK_SET), 'Seek before beginning of file');
        self::assertSame(0, $this->file->position());
    }

    #[Test]
    #[DataProvider('seeks')]
    public function seekRead(int $offset, int $whence, int $expected, string $remaining): void
    {
        $this->file->setContent('foobarbaz');
        if ($whence === SEEK_END) {
            $expected += 9;
        }

        self::assertTrue($this->file->seek($offset, $whence));
        self::assertSame($remaining, $this->file->readUntilEnd());
        self::assertSame($expected, $this->file->position());
    }

    #[Test]
    public function seekFileWithSEEK_CUR(): void
    {
        $this->file->setContent('foobarbaz');
        $this->file->seek(5, SEEK_SET);
        self::assertTrue($this->file->seek(0, SEEK_CUR));
        self::assertSame('rbaz', $this->file->readUntilEnd());
        self::assertSame(5, $this->file->position());
        self::assertTrue($this->file->seek(2, SEEK_CUR));
        self::assertSame('az', $this->file->readUntilEnd());
        self::assertSame(7, $this->file->position());
    }

    #[Test]
    public function seekFileBeforeBeginningDoesNotChangeOffset(): void
    {
        $this->file->setContent('foobarbaz');
        self::assertFalse($this->file->seek(-5, SEEK_SET), 'Seek before beginning of file');
        self::assertSame(0, $this->file->position());
    }

    #[Test]
    public function writeReturnsAmountsOfBytesWritten(): void
    {
        self::assertSame(3, $this->file->write('foo'));
    }

    #[Test]
    public function writeEmptyFile(): void
    {
        $this->file->write('foo');
        $this->file->write('bar');
        self::assertSame('foobar', $this->file->content());
    }

    #[Test]
    public function write(): void
    {
        $this->file->setContent('foobarbaz');
        $this->file->seek(3, SEEK_SET);
        $this->file->write('foo');
        self::assertSame('foofoobaz', $this->file->content());
    }

    #[Test]
    #[Group('permissions')]
    public function defaultPermissions(): void
    {
        self::assertSame(0666, $this->file->getPermissions());
    }

    #[Test]
    #[Group('permissions')]
    public function permissionsCanBeChanged(): void
    {
        self::assertSame(0600, $this->file->chmod(0600)->getPermissions());
    }

    #[Test]
    #[Group('permissions')]
    public function permissionsCanBeSetOnCreation(): void
    {
        self::assertSame(0644, VfsStream::newFile('foo', 0644)->getPermissions());
    }

    #[Test]
    #[Group('permissions')]
    public function currentUserIsDefaultOwner(): void
    {
        self::assertSame(VfsStream::getCurrentUser(), $this->file->getOwner());
        self::assertTrue($this->file->isOwnedBy(VfsStream::getCurrentUser()));
    }

    #[Test]
    #[Group('permissions')]
    public function ownerCanBeChanged(): void
    {
        $this->file->chown(VfsStream::OWNER_USER_1);
        self::assertSame(VfsStream::OWNER_USER_1, $this->file->getOwner());
        self::assertTrue($this->file->isOwnedBy(VfsStream::OWNER_USER_1));
    }

    #[Test]
    #[Group('permissions')]
    public function currentGroupIsDefaultGroup(): void
    {
        self::assertSame(VfsStream::getCurrentGroup(), $this->file->getGroup());
        self::assertTrue($this->file->isOwnedByGroup(VfsStream::getCurrentGroup()));
    }

    #[Test]
    #[Group('permissions')]
    public function groupCanBeChanged(): void
    {
        $this->file->chgrp(VfsStream::GROUP_USER_1);
        self::assertSame(VfsStream::GROUP_USER_1, $this->file->getGroup());
        self::assertTrue($this->file->isOwnedByGroup(VfsStream::GROUP_USER_1));
    }

    #[Test]
    public function truncateRemovesSuperflouosContent(): void
    {
        $this->file->write('lorem ipsum');
        self::assertTrue($this->file->truncate(5));
        self::assertSame('lorem', $this->file->content());
    }

    #[Test]
    public function truncateToGreaterSizeAddsZeroBytes(): void
    {
        $this->file->write('lorem ipsum');
        self::assertTrue($this->file->truncate(25));
        self::assertSame("lorem ipsum\0\0\0\0\0\0\0\0\0\0\0\0\0\0", $this->file->content());
    }

    #[Test]
    public function setContentAcceptsAnyFileContentInstance(): void
    {
        $fileContent = self::createStub(FileContent::class);
        $fileContent->method('content')->willReturn('foobarbaz');
        self::assertSame('foobarbaz', $this->file->setContent($fileContent)->content());
    }

    #[Test]
    public function setContentThrowsTypeErrorWhenContentIsNoStringAndNoFileContent(): void
    {
        $this->expectException(TypeError::class);

        $this->file->setContent(313);
    }

    #[Test]
    public function fileContent(): void
    {
        $content = new StringBasedFileContent(uniqid());
        $this->file->setContent($content);

        $actual = $this->file->fileContent();

        self::assertSame($actual, $content);
    }
}
