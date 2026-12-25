<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStream;
use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

use function fclose;
use function feof;
use function fgets;
use function file_get_contents;
use function file_put_contents;
use function fopen;
use function fread;
use function fseek;
use function ftell;
use function ftruncate;
use function fwrite;
use function in_array;
use function is_file;
use function rename;
use function sprintf;
use function touch;
use function unlink;

use const E_USER_NOTICE;
use const E_USER_WARNING;
use const SEEK_CUR;
use const SEEK_END;
use const SEEK_SET;
use const STREAM_REPORT_ERRORS;

class StreamWrapperFileTestCase extends StreamWrapperBaseTestCase
{
    use CapturesErrors;

    #[Test]
    public function file_get_contentsReturnsFileContents(): void
    {
        self::assertSame('file 2', file_get_contents($this->fileInRoot->url()));
    }

    #[Test]
    public function file_get_contentsReturnsFalseForDirectories(): void
    {
        self::assertFalse(@file_get_contents($this->subdir->url()));
    }

    #[Test]
    #[Group('permissions')]
    public function file_get_contentsReturnsFalseForNonReadableFile(): void
    {
        VfsStream::newFile('new.txt', 0000)->at($this->root)->setContent('content');
        self::assertFalse(@file_get_contents(VfsStream::url('root/new.txt')));
    }

    #[Test]
    public function file_put_contentsReturnsAmountOfWrittenBytes(): void
    {
        self::assertSame(14, file_put_contents($this->fileInRoot->url(), 'baz is not bar'));
    }

    #[Test]
    public function file_put_contentsExistingFile(): void
    {
        file_put_contents($this->fileInRoot->url(), 'baz is not bar');
        self::assertSame('baz is not bar', $this->fileInRoot->content());
    }

    #[Test]
    #[Group('permissions')]
    public function file_put_contentsExistingFileNonWritableDirectory(): void
    {
        $this->root->chmod(0555);
        file_put_contents($this->fileInRoot->url(), 'This does work.');
        self::assertSame('This does work.', $this->fileInRoot->content());
    }

    #[Test]
    #[Group('permissions')]
    public function file_put_contentsExistingNonWritableFile(): void
    {
        $this->fileInRoot->chmod(0400);
        self::assertFalse(@file_put_contents($this->fileInRoot->url(), 'This does not work.'));
        self::assertSame('file 2', $this->fileInRoot->content());
    }

    #[Test]
    public function file_put_contentsNonExistingFile(): void
    {
        file_put_contents($this->root->url() . '/baznot.bar', 'baz is not bar');
        self::assertSame('baz is not bar', $this->root->getChild('baznot.bar')->content());
    }

    #[Test]
    #[Group('permissions')]
    public function file_put_contentsNonExistingFileNonWritableDirectory(): void
    {
        $this->root->chmod(0000);
        self::assertFalse(@file_put_contents(VfsStream::url('root/new.txt'), 'This does not work.'));
    }

    #[Test]
    public function filePointerKnowsPositionInFile(): void
    {
        $fp = fopen($this->fileInSubdir->url(), 'r');
        self::assertSame(0, ftell($fp));
        fclose($fp);
    }

    /** @return int[][] */
    public static function seekArgs(): array
    {
        return [
            [2, SEEK_SET, 2],
            [1, SEEK_CUR, 1],
            [1, SEEK_END, 7],
        ];
    }

    #[Test]
    #[DataProvider('seekArgs')]
    public function canSeekInFile(int $where, int $whence, int $pos): void
    {
        $fp = fopen($this->fileInSubdir->url(), 'r');
        self::assertSame(0, fseek($fp, $where, $whence));
        self::assertSame($pos, ftell($fp));
        fclose($fp);
    }

    #[Test]
    public function recognizesEof(): void
    {
        $fp = fopen($this->fileInSubdir->url(), 'r');
        fseek($fp, 0, SEEK_END);
        self::assertFalse(feof($fp));
        self::assertSame('', fread($fp, 1));
        self::assertTrue(feof($fp));
        fclose($fp);
    }

    #[Test]
    public function readsFromSeekedPosition(): void
    {
        $fp = fopen($this->fileInSubdir->url(), 'r');
        fseek($fp, 2);
        self::assertSame('l', fread($fp, 1));
        fclose($fp);
    }

    #[Test]
    public function readingMovesPosition(): void
    {
        $fp = fopen($this->fileInSubdir->url(), 'r');
        fread($fp, 8092);
        self::assertSame(6, ftell($fp));
        fclose($fp);
    }

    #[Test]
    public function is_fileReturnsFalseForDirectory(): void
    {
        self::assertFalse(is_file($this->root->url()));
    }

    #[Test]
    public function is_fileReturnsTrueForFile(): void
    {
        self::assertTrue(is_file($this->fileInSubdir->url()));
    }

    #[Test]
    public function is_fileReturnsFalseForNonExisting(): void
    {
        self::assertFalse(is_file($this->root->url() . '/doesNotExist'));
    }

    #[Test]
    public function existingFileIsOverwritten(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        file_put_contents($vfsFile, 'd');
        self::assertSame('d', file_get_contents($vfsFile));
    }

    #[Test]
    public function appendContentIfOpenedWithModeA(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'ab');
        fwrite($fp, 'd');
        fclose($fp);
        self::assertSame('testd', file_get_contents($vfsFile));
    }

    #[Test]
    public function canOverwriteNonExistingFileWithModeX(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        $fp = fopen($vfsFile, 'xb');
        fwrite($fp, 'test');
        fclose($fp);
        self::assertSame('test', file_get_contents($vfsFile));
    }

    #[Test]
    public function canNotOverwriteExistingFileWithModeX(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        self::assertFalse(@fopen($vfsFile, 'xb'));
        self::assertSame('test', file_get_contents($vfsFile));
    }

    #[Test]
    public function canNotOpenNonExistingFileReadonly(): void
    {
        self::assertFalse(@fopen(VfsStream::url('root/doesNotExist.txt'), 'rb'));
    }

    #[Test]
    public function canNotOpenNonExistingFileReadAndWrite(): void
    {
        self::assertFalse(@fopen(VfsStream::url('root/doesNotExist.txt'), 'rb+'));
    }

    #[Test]
    public function readHandleSeesDataWrittenThroughOtherHandleAfterReachingEnd(): void
    {
        $url = VfsStream::url('root/shared.txt');
        $writer = fopen($url, 'w');
        $reader = fopen($url, 'r');

        fwrite($writer, "hello\n");
        self::assertSame("hello\n", fgets($reader));

        fwrite($writer, "hello again\n");
        self::assertSame("hello again\n", fgets($reader));

        fclose($writer);
        fclose($reader);
    }

    #[Test]
    public function canNotOpenWithIllegalMode(): void
    {
        self::assertFalse(@fopen($this->fileInRoot->url(), 'invalid'));
    }

    #[Test]
    public function openWithIllegalModeReportsErrorWhenRequested(): void
    {
        self::assertErrorTriggered(
            function (): void {
                $opened = (new StreamWrapper())->stream_open($this->fileInRoot->url(), 'invalid', STREAM_REPORT_ERRORS);
                self::assertFalse($opened);
            },
            E_USER_WARNING,
            'Illegal mode invalid, use r, w, a, x or c, flavoured with t, b and/or +',
        );
    }

    #[Test]
    public function createFileInMissingDirectoryReportsErrorWhenRequested(): void
    {
        self::assertErrorTriggered(
            static function (): void {
                $url = VfsStream::url('root/missing/new.txt');
                self::assertFalse((new StreamWrapper())->stream_open($url, 'w', STREAM_REPORT_ERRORS));
            },
            E_USER_WARNING,
            'Directory root/missing does not exist',
        );
    }

    #[Test]
    public function canNotWriteToReadOnlyFile(): void
    {
        $fp = fopen($this->fileInRoot->url(), 'rb');
        self::assertSame('file 2', fread($fp, 4096));
        self::assertErrorTriggered(
            static function () use ($fp): void {
                self::assertFalse(fwrite($fp, 'foo'));
            },
            E_USER_NOTICE,
            'fwrite(): Write of 3 bytes failed with errno=9 Bad file descriptor',
        );
        fclose($fp);
        self::assertSame('file 2', $this->fileInRoot->content());
    }

    #[Test]
    public function canNotReadFromWriteOnlyFileWithModeW(): void
    {
        $fp = fopen($this->fileInRoot->url(), 'wb');
        self::assertErrorTriggered(
            static function () use ($fp): void {
                self::assertFalse(fread($fp, 4096));
            },
            E_USER_NOTICE,
            'fread(): Read of 8192 bytes failed with errno=9 Bad file descriptor',
        );
        self::assertSame(3, fwrite($fp, 'foo'));
        fseek($fp, 0);
        self::assertErrorTriggered(
            static function () use ($fp): void {
                self::assertFalse(fread($fp, 4096));
            },
            E_USER_NOTICE,
            'fread(): Read of 8192 bytes failed with errno=9 Bad file descriptor',
        );
        fclose($fp);
        self::assertSame('foo', $this->fileInRoot->content());
    }

    #[Test]
    public function canNotReadFromWriteOnlyFileWithModeA(): void
    {
        $fp = fopen($this->fileInRoot->url(), 'ab');
        self::assertErrorTriggered(
            static function () use ($fp): void {
                self::assertFalse(fread($fp, 4096));
            },
            E_USER_NOTICE,
            'fread(): Read of 8192 bytes failed with errno=9 Bad file descriptor',
        );
        self::assertSame(3, fwrite($fp, 'foo'));
        fseek($fp, 0);
        self::assertErrorTriggered(
            static function () use ($fp): void {
                self::assertFalse(fread($fp, 4096));
            },
            E_USER_NOTICE,
            'fread(): Read of 8192 bytes failed with errno=9 Bad file descriptor',
        );
        fclose($fp);
        self::assertSame('file 2foo', $this->fileInRoot->content());
    }

    #[Test]
    public function canNotReadFromWriteOnlyFileWithModeX(): void
    {
        $vfsFile = VfsStream::url('root/modeXtest.txt');
        $fp = fopen($vfsFile, 'xb');
        self::assertErrorTriggered(
            static function () use ($fp): void {
                self::assertFalse(fread($fp, 4096));
            },
            E_USER_NOTICE,
            'fread(): Read of 8192 bytes failed with errno=9 Bad file descriptor',
        );
        self::assertSame(3, fwrite($fp, 'foo'));
        fseek($fp, 0);
        self::assertErrorTriggered(
            static function () use ($fp): void {
                self::assertFalse(fread($fp, 4096));
            },
            E_USER_NOTICE,
            'fread(): Read of 8192 bytes failed with errno=9 Bad file descriptor',
        );
        fclose($fp);
        self::assertSame('foo', file_get_contents($vfsFile));
    }

    #[Test]
    #[Group('permissions')]
    public function canNotRemoveFileFromDirectoryWithoutWritePermissions(): void
    {
        $this->root->chmod(0000);
        self::assertFalse(@unlink($this->fileInRoot->url()));
        self::assertTrue($this->root->hasChild('file2'));
    }

    #[Test]
    public function truncatesFileWhenOpenedWithModeW(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'wb');
        self::assertSame('', file_get_contents($vfsFile));
        fclose($fp);
    }

    #[Test]
    public function createsNonExistingFileWhenOpenedWithModeC(): void
    {
        $vfsFile = VfsStream::url('root/tobecreated.txt');
        $fp = fopen($vfsFile, 'cb');
        fwrite($fp, 'some content');
        self::assertTrue($this->root->hasChild('tobecreated.txt'));
        fclose($fp);
        self::assertSame('some content', file_get_contents($vfsFile));
    }

    #[Test]
    public function createsNonExistingFileWhenOpenedWithModeCplus(): void
    {
        $vfsFile = VfsStream::url('root/tobecreated.txt');
        $fp = fopen($vfsFile, 'cb+');
        fwrite($fp, 'some content');
        self::assertTrue($this->root->hasChild('tobecreated.txt'));
        fclose($fp);
        self::assertSame('some content', file_get_contents($vfsFile));
    }

    #[Test]
    public function doesNotTruncateFileWhenOpenedWithModeC(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'cb');
        fclose($fp);
        self::assertSame('test', file_get_contents($vfsFile));
    }

    #[Test]
    public function setsPointerToStartWhenOpenedWithModeC(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'cb');
        self::assertSame(0, ftell($fp));
        fclose($fp);
    }

    #[Test]
    public function doesNotTruncateFileWhenOpenedWithModeCplus(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'cb+');
        fclose($fp);
        self::assertSame('test', file_get_contents($vfsFile));
    }

    #[Test]
    public function setsPointerToStartWhenOpenedWithModeCplus(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'cb+');
        self::assertSame(0, ftell($fp));
        fclose($fp);
    }

    #[Test]
    public function cannotOpenExistingNonwritableFileWithModeA(): void
    {
        $this->fileInSubdir->chmod(0400);
        self::assertFalse(@fopen($this->fileInSubdir->url(), 'a'));
    }

    #[Test]
    public function cannotOpenExistingNonwritableFileWithModeW(): void
    {
        $this->fileInSubdir->chmod(0400);
        self::assertFalse(@fopen($this->fileInSubdir->url(), 'w'));
    }

    #[Test]
    public function cannotOpenNonReadableFileWithModeR(): void
    {
        $this->fileInSubdir->chmod(0000);
        self::assertFalse(@fopen($this->fileInSubdir->url(), 'r'));
    }

    #[Test]
    public function cannotRenameToNonWritableDir(): void
    {
        $this->subdir->chmod(0000);
        self::assertFalse(@rename($this->fileInRoot->url(), VfsStream::url('root/bar/baz3')));
    }

    #[Test]
    public function fileInDirectoryWithSpaceInNameCanBeRead(): void
    {
        VfsStream::setup('root', null, ['foo bar' => ['baz.txt' => 'content']]);

        self::assertSame('content', file_get_contents(VfsStream::url('root/foo bar/baz.txt')));
    }

    #[Test]
    public function fileInDirectoryWithSpaceInNameCanBeLoadedByLibxml(): void
    {
        VfsStream::setup('root', null, [
            'foo bar' => ['schema.xsd' => '<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"/>'],
        ]);

        // libxml passes the URL to the stream wrapper with the space encoded as %20
        self::assertTrue((new DOMDocument())->load(VfsStream::url('root/foo bar/schema.xsd')));
    }

    #[Test]
    public function appendModeWritesAtEndEvenAfterSeeking(): void
    {
        $url = $this->fileInRoot->url();
        $fp = fopen($url, 'a');
        fseek($fp, 0);
        fwrite($fp, 'X');
        fclose($fp);

        self::assertSame('file 2X', file_get_contents($url));
    }

    #[Test]
    public function appendModeHandlesDoNotOverwriteEachOther(): void
    {
        $url = VfsStream::url('root/log.txt');
        $first = fopen($url, 'a');
        $second = fopen($url, 'a');
        fwrite($first, 'aaa');
        fwrite($second, 'ccc');
        fwrite($first, 'AAA');
        fclose($first);
        fclose($second);

        self::assertSame('aaacccAAA', file_get_contents($url));
    }

    #[Test]
    public function writeBehindEndFillsGapWithNullBytes(): void
    {
        $url = VfsStream::url('root/sparse.txt');
        $fp = fopen($url, 'w');
        fseek($fp, 5);
        fwrite($fp, 'x');
        fclose($fp);

        self::assertSame("\0\0\0\0\0x", file_get_contents($url));
    }

    #[Test]
    public function writeAfterTruncateBelowPositionFillsGapWithNullBytes(): void
    {
        $url = VfsStream::url('root/sparse.txt');
        $fp = fopen($url, 'w');
        fwrite($fp, 'abcdef');
        ftruncate($fp, 2);
        fwrite($fp, 'X');
        fclose($fp);

        self::assertSame("ab\0\0\0\0X", file_get_contents($url));
    }

    /** @return array<string, array{int, string, bool}> */
    public static function permissionsAndModes(): array
    {
        $modes = ['r', 'r+', 'w', 'w+', 'a', 'a+', 'c', 'c+'];
        $cases = [];
        foreach ([0400 => ['r'], 0200 => ['w', 'a', 'c'], 0600 => $modes] as $permissions => $opening) {
            foreach ($modes as $mode) {
                $cases[sprintf('%04o with %s', $permissions, $mode)] = [
                    $permissions,
                    $mode,
                    in_array($mode, $opening, true),
                ];
            }
        }

        return $cases;
    }

    #[Test]
    #[Group('permissions')]
    #[DataProvider('permissionsAndModes')]
    public function openingExistingFileRequiresPermissionsForRequestedAccess(
        int $permissions,
        string $mode,
        bool $opens,
    ): void {
        $this->fileInRoot->chmod($permissions);

        self::assertSame($opens, @fopen($this->fileInRoot->url(), $mode) !== false);
    }

    #[Test]
    #[Group('permissions')]
    public function deniedOpenDoesNotTruncateFile(): void
    {
        $this->fileInRoot->chmod(0200);

        self::assertFalse(@fopen($this->fileInRoot->url(), 'w+'));
        self::assertSame('file 2', $this->fileInRoot->content());
    }

    #[Test]
    public function emptyFileIsNotAtEndBeforeFirstRead(): void
    {
        $fp = fopen(VfsStream::newFile('empty.txt')->at($this->root)->url(), 'r');

        self::assertFalse(feof($fp));
        self::assertSame('', fread($fp, 1));
        self::assertTrue(feof($fp));
        fclose($fp);
    }

    #[Test]
    public function positionOfAppendingStreamStartsAtZero(): void
    {
        $fp = fopen($this->fileInRoot->url(), 'a');

        self::assertSame(0, ftell($fp));
        fclose($fp);
    }

    #[Test]
    public function appendAndReadModeReadsFromStart(): void
    {
        $fp = fopen($this->fileInRoot->url(), 'a+');

        self::assertSame('file 2', fread($fp, 4096));
        fclose($fp);
    }

    #[Test]
    public function appendAndReadModeContinuesReadingBehindAppendedData(): void
    {
        $fp = fopen($this->fileInRoot->url(), 'a+');

        self::assertSame('fi', fread($fp, 2));
        fwrite($fp, 'XY');
        self::assertSame('', fread($fp, 4096));
        fseek($fp, 2);
        self::assertSame('le 2XY', fread($fp, 4096));
        fclose($fp);
    }

    #[Test]
    public function illegalModeIsNotReportedWithoutReportErrorsOption(): void
    {
        $url = $this->fileInRoot->url();

        self::assertNull(self::captureLastError(static function () use ($url): void {
            self::assertFalse((new StreamWrapper())->stream_open($url, 'invalid', 0));
        }));
    }

    #[Test]
    public function illegalModeIsReportedWithoutItsFlavours(): void
    {
        $url = $this->fileInRoot->url();

        self::assertErrorTriggered(
            static function () use ($url): void {
                (new StreamWrapper())->stream_open($url, 'zbt+', STREAM_REPORT_ERRORS);
            },
            E_USER_WARNING,
            'Illegal mode z, use r, w, a, x or c, flavoured with t, b and/or +',
        );
    }

    #[Test]
    #[Group('permissions')]
    public function deniedOpenIsReportedWithReportErrorsOption(): void
    {
        $this->fileInRoot->chmod(0000);
        $url = $this->fileInRoot->url();

        self::assertErrorTriggered(
            static function () use ($url): void {
                self::assertFalse((new StreamWrapper())->stream_open($url, 'r', STREAM_REPORT_ERRORS));
            },
            E_USER_WARNING,
            'Permission denied',
        );
    }

    #[Test]
    public function touchOfPathOutsideRootReportsMissingFile(): void
    {
        $messages = self::captureErrorMessages(static function (): void {
            self::assertFalse(touch(VfsStream::url('missing')));
        });

        self::assertSame(['File missing does not exist'], $messages);
    }
}
