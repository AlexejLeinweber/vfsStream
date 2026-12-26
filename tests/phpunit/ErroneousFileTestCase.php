<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\ErroneousFile;
use Alein\VfsStream\File;
use Alein\VfsStream\Internal\OpenedFile;
use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStream;

use function rand;
use function uniqid;

use const E_USER_WARNING;

class ErroneousFileTestCase extends FileTestCase
{
    use CapturesErrors;

    /** @var ErroneousFile */
    protected File $file;

    protected function setUp(): void
    {
        $this->file = VfsStream::newErroneousFile('foo', []);
    }

    public function testOpenWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['open' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                (new OpenedFile($file))->open();
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testOpenForAppendWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['open' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                (new OpenedFile($file))->openForAppend();
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testOpenWithTruncateWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['open' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                (new OpenedFile($file))->openWithTruncate();
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testReadWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['read' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                (new OpenedFile($file))->read(rand());
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testReadWithErrorMessageReturnsEmptyString(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['read' => uniqid()]);

        $actual = @(new OpenedFile($file))->read(rand());

        self::assertSame('', $actual);
    }

    public function testWriteWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['write' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                (new OpenedFile($file))->write(uniqid());
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testWriteWithErrorMessageReturnsZero(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['write' => uniqid()]);

        $actual = @(new OpenedFile($file))->write(uniqid());

        self::assertSame(0, $actual);
    }

    public function testTruncateWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['truncate' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                (new OpenedFile($file))->truncate(rand());
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testTruncateWithErrorMessageReturnsFalse(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['truncate' => uniqid()]);

        $actual = @(new OpenedFile($file))->truncate(rand());

        self::assertFalse($actual);
    }

    public function testEofWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['eof' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                (new OpenedFile($file))->eof();
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testEofWithErrorMessageReturnsTrue(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['eof' => uniqid()]);

        $actual = @(new OpenedFile($file))->eof();

        self::assertTrue($actual);
    }

    public function testPositionWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['tell' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                (new OpenedFile($file))->position();
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testPositionWithErrorMessageReturnsZero(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['tell' => uniqid()]);

        $actual = @(new OpenedFile($file))->position();

        self::assertSame(0, $actual);
    }

    public function testSeekWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['seek' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                (new OpenedFile($file))->seek(rand(), rand());
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testSeekWithErrorMessageReturnsFalse(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['seek' => uniqid()]);

        $actual = @(new OpenedFile($file))->seek(rand(), rand());

        self::assertFalse($actual);
    }

    public function testSizeWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['stat' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $file->size();
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testSizeWithErrorMessageReturnsNegativeOne(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()]);

        $actual = @$file->size();

        self::assertSame(-1, $actual);
    }

    public function testLockWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['lock' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                (new OpenedFile($file))->lock(new StreamWrapper(), rand());
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testLockWithErrorMessageReturnsFalse(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['lock' => uniqid()]);

        $actual = @(new OpenedFile($file))->lock(new StreamWrapper(), rand());

        self::assertFalse($actual);
    }

    public function testFilemtimeWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['stat' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $file->filemtime();
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testFilemtimeWithErrorMessageReturnsNegativeOne(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()]);

        $actual = @$file->filemtime();

        self::assertSame(-1, $actual);
    }

    public function testFileatimeWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['stat' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $file->fileatime();
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testFileatimeWithErrorMessageReturnsNegativeOne(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()]);

        $actual = @$file->fileatime();

        self::assertSame(-1, $actual);
    }

    public function testFilectimeWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['stat' => $message]);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $file->filectime();
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testFilectimeWithErrorMessageReturnsNegativeOne(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()]);

        $actual = @$file->filectime();

        self::assertSame(-1, $actual);
    }

    public function testOpenWithErrorMessageKeepsPosition(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['open' => 'failure'])->setContent('data');
        $opened = new OpenedFile($file);
        $opened->read(2);

        @$opened->open();

        self::assertSame(2, $opened->position());
    }

    public function testOpenForAppendWithErrorMessageKeepsPosition(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['open' => 'failure'])->setContent('data');

        $opened = new OpenedFile($file);
        $opened->read(2);

        @$opened->openForAppend();

        self::assertSame(2, $opened->position());
    }

    public function testOpenForAppendWithErrorMessageKeepsTimeOfLastAccess(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['open' => 'failure'])->setLastAccessed(1);

        @(new OpenedFile($file))->openForAppend();

        self::assertSame(1, $file->fileatime());
    }

    public function testOpenWithTruncateWithErrorMessageKeepsContent(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['open' => 'failure'])->setContent('data');

        @(new OpenedFile($file))->openWithTruncate();

        self::assertSame('data', $file->content());
    }

    public function testReadWithErrorMessageReturnsNoContent(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['read' => 'failure'])->setContent('data');

        self::assertSame('', @(new OpenedFile($file))->read(4));
    }
}
