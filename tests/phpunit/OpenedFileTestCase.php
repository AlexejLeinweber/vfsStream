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
use Alein\VfsStream\ContentType;
use Alein\VfsStream\File;
use Alein\VfsStream\OpenedFile;
use Alein\VfsStream\StreamWrapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

use function rand;
use function uniqid;

use const SEEK_CUR;
use const SEEK_END;
use const SEEK_SET;

/**
 * Test for Alein\VfsStream\OpenedFile.
 */
class OpenedFileTestCase extends TestCase
{
    /** @var list<array{int, int}> */
    private array $seeks = [];

    public function testGetBaseFile(): void
    {
        $base = $this->stubBase();

        self::assertSame($base, (new OpenedFile($base))->getBaseFile());
    }

    public function testOpenCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('open')->with();

        (new OpenedFile($base))->open();
    }

    public function testOpenForAppendCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('openForAppend')->with();

        (new OpenedFile($base))->openForAppend();
    }

    public function testOpenForAppendChecksPosition(): void
    {
        (new OpenedFile($this->stubBase($this->contentExpectingPositionCheck())))->openForAppend();
    }

    public function testOpenWithTruncateCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('openWithTruncate')->with();

        (new OpenedFile($base))->openWithTruncate();
    }

    public function testOpenWithTruncateChecksPosition(): void
    {
        (new OpenedFile($this->stubBase($this->contentExpectingPositionCheck())))->openWithTruncate();
    }

    public function testReadCallsBase(): void
    {
        $bytes = rand(1, 10);
        $base = $this->mockBase();
        $base->expects(self::once())->method('read')->with($bytes)->willReturn('');

        (new OpenedFile($base))->read($bytes);
    }

    public function testReadRestoresPreviousPosition(): void
    {
        $file = new OpenedFile($this->stubBase($this->contentRecordingSeeks(3)));

        $file->read(3);
        $file->read(6);

        self::assertSame([[0, SEEK_SET], [3, SEEK_SET]], $this->seeks);
    }

    public function testReadChecksPosition(): void
    {
        (new OpenedFile($this->stubBase($this->contentExpectingPositionCheck())))->read(rand(1, 10));
    }

    public function testReadResponse(): void
    {
        $data = uniqid();
        $base = $this->stubBase();
        $base->method('read')->willReturn($data);

        self::assertSame($data, (new OpenedFile($base))->read(3));
    }

    public function testReadUntilEndCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('readUntilEnd')->with()->willReturn('');

        (new OpenedFile($base))->readUntilEnd();
    }

    public function testReadUntilEndRestoresPreviousPosition(): void
    {
        $file = new OpenedFile($this->stubBase($this->contentRecordingSeeks(3)));

        $file->read(3);
        $file->readUntilEnd();

        self::assertSame([[0, SEEK_SET], [3, SEEK_SET]], $this->seeks);
    }

    public function testReadUntilEndChecksPosition(): void
    {
        (new OpenedFile($this->stubBase($this->contentExpectingPositionCheck())))->readUntilEnd();
    }

    public function testReadUntilEndResponse(): void
    {
        $data = uniqid();
        $base = $this->stubBase();
        $base->method('readUntilEnd')->willReturn($data);

        self::assertSame($data, (new OpenedFile($base))->readUntilEnd());
    }

    public function testWriteCallsBase(): void
    {
        $data = uniqid();
        $base = $this->mockBase();
        $base->expects(self::once())->method('write')->with($data)->willReturn(0);

        (new OpenedFile($base))->write($data);
    }

    public function testWriteRestoresPreviousPosition(): void
    {
        $file = new OpenedFile($this->stubBase($this->contentRecordingSeeks(6)));

        $file->write('foobar');
        $file->write(uniqid());

        self::assertSame([[0, SEEK_SET], [6, SEEK_SET]], $this->seeks);
    }

    public function testWriteChecksPosition(): void
    {
        (new OpenedFile($this->stubBase($this->contentExpectingPositionCheck())))->write(uniqid());
    }

    public function testWriteResponse(): void
    {
        $bytes = rand(1, 10);
        $base = $this->stubBase();
        $base->method('write')->willReturn($bytes);

        self::assertSame($bytes, (new OpenedFile($base))->write(uniqid()));
    }

    public function testTruncateCallsBase(): void
    {
        $bytes = rand(1, 10);
        $base = $this->mockBase();
        $base->expects(self::once())->method('truncate')->with($bytes)->willReturn(true);

        (new OpenedFile($base))->truncate($bytes);
    }

    public function testTruncateRestoresPreviousPosition(): void
    {
        $file = new OpenedFile($this->stubBase($this->contentRecordingSeeks(3)));

        $file->read(3);
        $file->truncate(6);

        self::assertSame([[0, SEEK_SET], [3, SEEK_SET]], $this->seeks);
    }

    public function testTruncateDoesNotCheckPosition(): void
    {
        // truncate does not move the pointer
        (new OpenedFile($this->stubBase($this->contentExpectingNoPositionCheck())))->truncate(rand(1, 10));
    }

    public function testTruncateResponse(): void
    {
        $response = (bool) rand(0, 1);
        $base = $this->stubBase();
        $base->method('truncate')->willReturn($response);

        self::assertSame($response, (new OpenedFile($base))->truncate(rand(1, 10)));
    }

    public function testEofCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('eof')->with()->willReturn(false);

        (new OpenedFile($base))->eof();
    }

    public function testEofRestoresPreviousPosition(): void
    {
        $file = new OpenedFile($this->stubBase($this->contentRecordingSeeks(3)));

        $file->read(3);
        $file->eof();

        self::assertSame([[0, SEEK_SET], [3, SEEK_SET]], $this->seeks);
    }

    public function testEofDoesNotCheckPosition(): void
    {
        // eof does not move the pointer
        (new OpenedFile($this->stubBase($this->contentExpectingNoPositionCheck())))->eof();
    }

    public function testEofResponse(): void
    {
        $response = (bool) rand(0, 1);
        $base = $this->stubBase();
        $base->method('eof')->willReturn($response);

        self::assertSame($response, (new OpenedFile($base))->eof());
    }

    public function testGetBytesReadCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('getBytesRead')->with()->willReturn(0);

        (new OpenedFile($base))->getBytesRead();
    }

    public function testGetBytesReadRestoresPreviousPosition(): void
    {
        $file = new OpenedFile($this->stubBase($this->contentRecordingSeeks(3)));

        $file->read(3);
        $file->getBytesRead();

        self::assertSame([[0, SEEK_SET], [3, SEEK_SET]], $this->seeks);
    }

    public function testGetBytesReadResponse(): void
    {
        $bytes = rand(1, 10);
        $base = $this->stubBase();
        $base->method('getBytesRead')->willReturn($bytes);

        self::assertSame($bytes, (new OpenedFile($base))->getBytesRead());
    }

    public function testSeekCallsBase(): void
    {
        $offset = rand(1, 10);
        $whence = rand(1, 10);
        $base = $this->mockBase();
        $base->expects(self::once())->method('seek')->with($offset, $whence)->willReturn(true);

        (new OpenedFile($base))->seek($offset, $whence);
    }

    /** @param array{int, int} $expected */
    #[DataProvider('sampleSeeks')]
    public function testSeekCallsContentSeek(int $offset, int $whence, array $expected): void
    {
        $content = $this->createMock(FileContent::class);
        $content->expects(self::once())->method('seek')->with(...$expected)->willReturn(true);
        $base = $this->stubBase($content);
        $base->method('seek')->willReturn((bool) rand(0, 1));

        (new OpenedFile($base))->seek($offset, $whence);
    }

    /** @return array<string, array{offset: int, whence: int, expected: array{int, int}}> */
    public static function sampleSeeks(): array
    {
        $offset = rand();

        return [
            'SEEK_CUR' => [
                'offset' => $offset,
                'whence' => SEEK_CUR,
                'expected' => [0, SEEK_SET],
            ],
            'SEEK_END' => [
                'offset' => $offset,
                'whence' => SEEK_END,
                'expected' => [0, SEEK_SET],
            ],
        ];
    }

    public function testSeekDoesNotCallContentSeek(): void
    {
        $content = $this->createMock(FileContent::class);
        $content->expects(self::never())->method('seek');
        $base = $this->stubBase($content);
        $base->method('seek')->willReturn((bool) rand(0, 1));

        (new OpenedFile($base))->seek(rand(1, 10), SEEK_SET);
    }

    public function testSeekChecksPosition(): void
    {
        (new OpenedFile($this->stubBase($this->contentExpectingPositionCheck())))->seek(rand(1, 10), SEEK_SET);
    }

    public function testSeekResponse(): void
    {
        $response = (bool) rand(0, 1);
        $base = $this->stubBase();
        $base->method('seek')->willReturn($response);

        self::assertSame($response, (new OpenedFile($base))->seek(rand(1, 10), SEEK_SET));
    }

    public function testSizeCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('size')->with()->willReturn(0);

        (new OpenedFile($base))->size();
    }

    public function testSizeResponse(): void
    {
        $size = rand(1, 10);
        $base = $this->stubBase();
        $base->method('size')->willReturn($size);

        self::assertSame($size, (new OpenedFile($base))->size());
    }

    public function testLockCallsBase(): void
    {
        $resource = new StreamWrapper();
        $operation = rand();
        $base = $this->mockBase();
        $base->expects(self::once())->method('lock')->with($resource, $operation)->willReturn(true);

        (new OpenedFile($base))->lock($resource, $operation);
    }

    public function testLockResponse(): void
    {
        $response = (bool) rand(0, 1);
        $base = $this->stubBase();
        $base->method('lock')->willReturn($response);

        self::assertSame($response, (new OpenedFile($base))->lock(new StreamWrapper(), rand()));
    }

    public function testGetTypeCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('getType')->with()->willReturn(ContentType::File);

        (new OpenedFile($base))->getType();
    }

    public function testGetTypeResponse(): void
    {
        $base = $this->stubBase();
        $base->method('getType')->willReturn(ContentType::Block);

        self::assertSame(ContentType::Block, (new OpenedFile($base))->getType());
    }

    public function testFilemtimeCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('filemtime')->with()->willReturn(0);

        (new OpenedFile($base))->filemtime();
    }

    public function testFilemtimeResponse(): void
    {
        $time = rand(1, 10);
        $base = $this->stubBase();
        $base->method('filemtime')->willReturn($time);

        self::assertSame($time, (new OpenedFile($base))->filemtime());
    }

    public function testFileatimeCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('fileatime')->with()->willReturn(0);

        (new OpenedFile($base))->fileatime();
    }

    public function testFileatimeResponse(): void
    {
        $time = rand(1, 10);
        $base = $this->stubBase();
        $base->method('fileatime')->willReturn($time);

        self::assertSame($time, (new OpenedFile($base))->fileatime());
    }

    public function testFilectimeCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('filectime')->with()->willReturn(0);

        (new OpenedFile($base))->filectime();
    }

    public function testFilectimeResponse(): void
    {
        $time = rand(1, 10);
        $base = $this->stubBase();
        $base->method('filectime')->willReturn($time);

        self::assertSame($time, (new OpenedFile($base))->filectime());
    }

    public function testGetPermissionsCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('getPermissions')->with()->willReturn(0);

        (new OpenedFile($base))->getPermissions();
    }

    public function testGetPermissionsResponse(): void
    {
        $response = rand(1, 10);
        $base = $this->stubBase();
        $base->method('getPermissions')->willReturn($response);

        self::assertSame($response, (new OpenedFile($base))->getPermissions());
    }

    public function testGetUserCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('getUser')->with()->willReturn(0);

        (new OpenedFile($base))->getUser();
    }

    public function testGetUserResponse(): void
    {
        $response = rand(1, 10);
        $base = $this->stubBase();
        $base->method('getUser')->willReturn($response);

        self::assertSame($response, (new OpenedFile($base))->getUser());
    }

    public function testGetGroupCallsBase(): void
    {
        $base = $this->mockBase();
        $base->expects(self::once())->method('getGroup')->with()->willReturn(0);

        (new OpenedFile($base))->getGroup();
    }

    public function testGetGroupResponse(): void
    {
        $response = rand(1, 10);
        $base = $this->stubBase();
        $base->method('getGroup')->willReturn($response);

        self::assertSame($response, (new OpenedFile($base))->getGroup());
    }

    public function testIsReadableCallsBase(): void
    {
        $user = rand();
        $group = rand();
        $base = $this->mockBase();
        $base->expects(self::once())->method('isReadable')->with($user, $group)->willReturn(true);

        (new OpenedFile($base))->isReadable($user, $group);
    }

    public function testIsReadableResponse(): void
    {
        $response = (bool) rand(0, 1);
        $base = $this->stubBase();
        $base->method('isReadable')->willReturn($response);

        self::assertSame($response, (new OpenedFile($base))->isReadable(rand(), rand()));
    }

    public function testIsWritableCallsBase(): void
    {
        $user = rand();
        $group = rand();
        $base = $this->mockBase();
        $base->expects(self::once())->method('isWritable')->with($user, $group)->willReturn(true);

        (new OpenedFile($base))->isWritable($user, $group);
    }

    public function testIsWritableResponse(): void
    {
        $response = (bool) rand(0, 1);
        $base = $this->stubBase();
        $base->method('isWritable')->willReturn($response);

        self::assertSame($response, (new OpenedFile($base))->isWritable(rand(), rand()));
    }

    public function testIsExecutableCallsBase(): void
    {
        $user = rand();
        $group = rand();
        $base = $this->mockBase();
        $base->expects(self::once())->method('isExecutable')->with($user, $group)->willReturn(true);

        (new OpenedFile($base))->isExecutable($user, $group);
    }

    public function testIsExecutableResponse(): void
    {
        $response = (bool) rand(0, 1);
        $base = $this->stubBase();
        $base->method('isExecutable')->willReturn($response);

        self::assertSame($response, (new OpenedFile($base))->isExecutable(rand(), rand()));
    }

    private function mockBase(FileContent|null $content = null): File&MockObject
    {
        $base = $this->createMock(File::class);
        $base->method('getContentObject')->willReturn($content ?? self::createStub(FileContent::class));

        return $base;
    }

    private function stubBase(FileContent|null $content = null): File&Stub
    {
        $base = self::createStub(File::class);
        $base->method('getContentObject')->willReturn($content ?? self::createStub(FileContent::class));

        return $base;
    }

    private function contentExpectingPositionCheck(): FileContent&MockObject
    {
        $content = $this->createMock(FileContent::class);
        $content->expects(self::once())->method('bytesRead')->with()->willReturn(0);

        return $content;
    }

    private function contentExpectingNoPositionCheck(): FileContent&MockObject
    {
        $content = $this->createMock(FileContent::class);
        $content->expects(self::never())->method('bytesRead');

        return $content;
    }

    /** Records every seek in $this->seeks and reports $bytesRead as position after each operation. */
    private function contentRecordingSeeks(int $bytesRead): FileContent&Stub
    {
        $content = self::createStub(FileContent::class);
        $content->method('seek')->willReturnCallback(function (int $offset, int $whence): bool {
            $this->seeks[] = [$offset, $whence];

            return true;
        });
        $content->method('bytesRead')->willReturn($bytesRead);

        return $content;
    }
}
