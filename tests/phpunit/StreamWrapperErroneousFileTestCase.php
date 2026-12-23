<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\DataProvider;

use function fclose;
use function feof;
use function fileatime;
use function filectime;
use function filemtime;
use function flock;
use function fopen;
use function fread;
use function fseek;
use function fstat;
use function ftell;
use function ftruncate;
use function fwrite;
use function rand;
use function time;
use function uniqid;

use const E_USER_WARNING;
use const E_WARNING;
use const LOCK_SH;
use const SEEK_SET;

/**
 * Test for Alein\VfsStream\StreamWrapper.
 */
class StreamWrapperErroneousFileTestCase extends StreamWrapperBaseTestCase
{
    use CapturesErrors;

    /** @dataProvider sampleModes */
    #[DataProvider('sampleModes')]
    public function testOpenWithErrorMessageTriggersError(string $mode): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile(uniqid(), ['open' => $message])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file, $mode): void {
                fopen($file->url(), $mode);
            },
            E_USER_WARNING,
            $message,
        );
    }

    /** @return array<string, string[]> */
    public static function sampleModes(): array
    {
        return [
            'read' => ['r'],
            'read+write' => ['r+'],
            'write' => ['w'],
            'write+read' => ['w+'],
            'append' => ['a'],
            'append+read' => ['a+'],
            'create' => ['c'],
            'create+read' => ['c+'],
        ];
    }

    public function testReadWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['read' => $message])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $fh = fopen($file->url(), 'r');
                fread($fh, rand(1, 10000));
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testReadWithErrorMessageReturnsEmptyString(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['read' => uniqid()])->at($this->root);

        $fh = fopen($file->url(), 'r');
        $actual = @fread($fh, rand(1, 10000));

        self::assertSame('', $actual);
    }

    public function testWriteWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['write' => $message])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $fh = fopen($file->url(), 'a');
                fwrite($fh, uniqid());
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testWriteWithErrorMessageReturnsZero(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['write' => uniqid()])->at($this->root);

        $fh = fopen($file->url(), 'a');
        $actual = @fwrite($fh, uniqid());

        self::assertSame(0, $actual);
    }

    public function testTruncateWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['truncate' => $message])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $fh = fopen($file->url(), 'w+');
                ftruncate($fh, rand(1, 10000));
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testTruncateWithErrorMessageReturnsFalse(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['truncate' => uniqid()])->at($this->root);

        $fh = fopen($file->url(), 'w+');
        $actual = @ftruncate($fh, rand(1, 10000));

        self::assertFalse($actual);
    }

    public function testEofWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['eof' => $message])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $fh = fopen($file->url(), 'w+');
                feof($fh);
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testEofWithErrorMessageReturnsTrue(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['eof' => uniqid()])->at($this->root)->setContent(uniqid());

        $fh = fopen($file->url(), 'w+');
        $actual = @feof($fh);

        self::assertTrue($actual);
    }

    public function testTellWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['tell' => $message])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $fh = fopen($file->url(), 'w');
                fseek($fh, 0, SEEK_SET);
                ftell($fh);
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testTellWithErrorMessageReturnsZero(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['tell' => uniqid()])->at($this->root);

        $fh = fopen($file->url(), 'w');
        @fseek($fh, 1, SEEK_SET);

        $actual = @ftell($fh);

        self::assertSame(0, $actual);
    }

    public function testSeekWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['seek' => $message])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $fh = fopen($file->url(), 'w');
                fseek($fh, 0, SEEK_SET);
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testSeekWithErrorMessageReturnsNegativeOne(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['seek' => uniqid()])->at($this->root);

        $fh = fopen($file->url(), 'w');
        $actual = @fseek($fh, 1, SEEK_SET);

        self::assertSame(-1, $actual);
    }

    public function testStatWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['stat' => $message])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $fh = fopen($file->url(), 'w');
                fstat($fh);
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testStatWithErrorMessageReturnsFalse(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()])->at($this->root);

        $fh = fopen($file->url(), 'w');
        $actual = @fstat($fh);

        self::assertFalse($actual);
    }

    public function testLockWithErrorMessageTriggersError(): void
    {
        $message = uniqid();
        $file = VfsStream::newErroneousFile('foo', ['lock' => $message])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                $fh = fopen($file->url(), 'r');
                flock($fh, LOCK_SH);
            },
            E_USER_WARNING,
            $message,
        );
    }

    public function testLockWithErrorMessageReturnsFalse(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['lock' => uniqid()])->at($this->root);

        $fh = @fopen($file->url(), 'r');
        $actual = @flock($fh, LOCK_SH);
        @fclose($fh); // Close calls lock to unlock

        self::assertFalse($actual);
    }

    public function testFilemtimeWithErrorMessageTriggersError(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                filemtime($file->url());
            },
            E_WARNING,
            'filemtime(): stat failed for ' . $file->url(),
        );
    }

    public function testFilemtimeWithErrorMessageReturnsFalse(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()])->at($this->root);

        $actual = @filemtime($file->url());

        self::assertFalse($actual);
    }

    public function testFilemtimeWithoutError(): void
    {
        $file = VfsStream::newErroneousFile('foo', [])->at($this->root);

        $actual = filemtime($file->url());

        self::assertEqualsWithDelta(time(), $actual, 1);
    }

    public function testFileatimeWithErrorMessageTriggersError(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                fileatime($file->url());
            },
            E_WARNING,
            'fileatime(): stat failed for ' . $file->url(),
        );
    }

    public function testFileatimeWithErrorMessageReturnsFalse(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()])->at($this->root);

        $actual = @fileatime($file->url());

        self::assertFalse($actual);
    }

    public function testFileatimeWithoutError(): void
    {
        $file = VfsStream::newErroneousFile('foo', [])->at($this->root);

        $actual = fileatime($file->url());

        self::assertEqualsWithDelta(time(), $actual, 1);
    }

    public function testFilectimeWithErrorMessageTriggersError(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()])->at($this->root);

        self::assertErrorTriggered(
            static function () use ($file): void {
                filectime($file->url());
            },
            E_WARNING,
            'filectime(): stat failed for ' . $file->url(),
        );
    }

    public function testFilectimeWithErrorMessageReturnsFalse(): void
    {
        $file = VfsStream::newErroneousFile('foo', ['stat' => uniqid()])->at($this->root);

        $actual = @filectime($file->url());

        self::assertFalse($actual);
    }

    public function testFilectimeWithoutError(): void
    {
        $file = VfsStream::newErroneousFile('foo', [])->at($this->root);

        $actual = filectime($file->url());

        self::assertEqualsWithDelta(time(), $actual, 1);
    }
}
