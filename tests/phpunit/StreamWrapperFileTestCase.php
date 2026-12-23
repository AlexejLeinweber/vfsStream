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
use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

use function bovigo\assert\assertEmptyString;
use function bovigo\assert\assertFalse;
use function bovigo\assert\assertThat;
use function bovigo\assert\assertTrue;
use function bovigo\assert\predicate\equals;
use function fclose;
use function feof;
use function file_get_contents;
use function file_put_contents;
use function fopen;
use function fread;
use function fseek;
use function ftell;
use function fwrite;
use function is_file;
use function rename;
use function unlink;

use const SEEK_CUR;
use const SEEK_END;
use const SEEK_SET;

/**
 * Test for Alein\VfsStream\StreamWrapper.
 */
class StreamWrapperFileTestCase extends StreamWrapperBaseTestCase
{
    #[Test]
    public function file_get_contentsReturnsFileContents(): void
    {
        assertThat(file_get_contents($this->fileInRoot->url()), equals('file 2'));
    }

    #[Test]
    public function file_get_contentsReturnsFalseForDirectories(): void
    {
        assertFalse(@file_get_contents($this->subdir->url()));
    }

    #[Test]
    #[Group('permissions')]
    public function file_get_contentsReturnsEmptyStringForNonReadableFile(): void
    {
        VfsStream::newFile('new.txt', 0000)->at($this->root)->withContent('content');
        assertEmptyString(@file_get_contents(VfsStream::url('root/new.txt')));
    }

    #[Test]
    public function file_put_contentsReturnsAmountOfWrittenBytes(): void
    {
        assertThat(
            file_put_contents($this->fileInRoot->url(), 'baz is not bar'),
            equals(14),
        );
    }

    #[Test]
    public function file_put_contentsExistingFile(): void
    {
        file_put_contents($this->fileInRoot->url(), 'baz is not bar');
        assertThat($this->fileInRoot->getContent(), equals('baz is not bar'));
    }

    #[Test]
    #[Group('permissions')]
    public function file_put_contentsExistingFileNonWritableDirectory(): void
    {
        $this->root->chmod(0000);
        file_put_contents($this->fileInRoot->url(), 'This does work.');
        assertThat($this->fileInRoot->getContent(), equals('This does work.'));
    }

    #[Test]
    #[Group('permissions')]
    public function file_put_contentsExistingNonWritableFile(): void
    {
        $this->fileInRoot->chmod(0400);
        assertFalse(@file_put_contents($this->fileInRoot->url(), 'This does not work.'));
        assertThat($this->fileInRoot->getContent(), equals('file 2'));
    }

    /**
     * assert that file_put_contents() delivers correct file contents
     */
    #[Test]
    public function file_put_contentsNonExistingFile(): void
    {
        file_put_contents($this->root->url() . '/baznot.bar', 'baz is not bar');
        assertThat($this->root->getChild('baznot.bar')->getContent(), equals('baz is not bar'));
    }

    #[Test]
    #[Group('permissions')]
    public function file_put_contentsNonExistingFileNonWritableDirectory(): void
    {
        $this->root->chmod(0000);
        assertFalse(@file_put_contents(VfsStream::url('root/new.txt'), 'This does not work.'));
    }

    #[Test]
    public function filePointerKnowsPositionInFile(): void
    {
        $fp = fopen($this->fileInSubdir->url(), 'r');
        assertThat(ftell($fp), equals(0));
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
        assertThat(fseek($fp, $where, $whence), equals(0));
        assertThat(ftell($fp), equals($pos));
        fclose($fp);
    }

    #[Test]
    public function recognizesEof(): void
    {
        $fp = fopen($this->fileInSubdir->url(), 'r');
        fseek($fp, 1, SEEK_END);
        assertTrue(feof($fp));
        fclose($fp);
    }

    #[Test]
    public function readsFromSeekedPosition(): void
    {
        $fp = fopen($this->fileInSubdir->url(), 'r');
        fseek($fp, 2);
        assertThat(fread($fp, 1), equals('l'));
        fclose($fp);
    }

    #[Test]
    public function readingMovesPosition(): void
    {
        $fp = fopen($this->fileInSubdir->url(), 'r');
        fread($fp, 8092);
        assertThat(ftell($fp), equals(6));
        fclose($fp);
    }

    #[Test]
    public function is_fileReturnsFalseForDirectory(): void
    {
        assertFalse(is_file($this->root->url()));
    }

    #[Test]
    public function is_fileReturnsTrueForFile(): void
    {
        assertTrue(is_file($this->fileInSubdir->url()));
    }

    #[Test]
    public function is_fileReturnsFalseForNonExisting(): void
    {
        assertFalse(is_file($this->root->url() . '/doesNotExist'));
    }

    #[Test]
    public function existingFileIsOverwritten(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        file_put_contents($vfsFile, 'd');
        assertThat(file_get_contents($vfsFile), equals('d'));
    }

    #[Test]
    public function appendContentIfOpenedWithModeA(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'ab');
        fwrite($fp, 'd');
        fclose($fp);
        assertThat(file_get_contents($vfsFile), equals('testd'));
    }

    #[Test]
    public function canOverwriteNonExistingFileWithModeX(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        $fp = fopen($vfsFile, 'xb');
        fwrite($fp, 'test');
        fclose($fp);
        assertThat(file_get_contents($vfsFile), equals('test'));
    }

    #[Test]
    public function canNotOverwriteExistingFileWithModeX(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        assertFalse(@fopen($vfsFile, 'xb'));
        assertThat(file_get_contents($vfsFile), equals('test'));
    }

    #[Test]
    public function canNotOpenNonExistingFileReadonly(): void
    {
        assertFalse(@fopen(VfsStream::url('root/doesNotExist.txt'), 'rb'));
    }

    #[Test]
    public function canNotOpenNonExistingFileReadAndWrite(): void
    {
        assertFalse(@fopen(VfsStream::url('root/doesNotExist.txt'), 'rb+'));
    }

    #[Test]
    public function canNotOpenWithIllegalMode(): void
    {
        assertFalse(@fopen($this->fileInRoot->url(), 'invalid'));
    }

    #[Test]
    public function canNotWriteToReadOnlyFile(): void
    {
        $fp = fopen($this->fileInRoot->url(), 'rb');
        assertThat(fread($fp, 4096), equals('file 2'));
        assertThat(fwrite($fp, 'foo'), equals(0));
        fclose($fp);
        assertThat($this->fileInRoot->getContent(), equals('file 2'));
    }

    #[Test]
    public function canNotReadFromWriteOnlyFileWithModeW(): void
    {
        $fp = fopen($this->fileInRoot->url(), 'wb');
        assertEmptyString(fread($fp, 4096));
        assertThat(fwrite($fp, 'foo'), equals(3));
        fseek($fp, 0);
        assertEmptyString(fread($fp, 4096));
        fclose($fp);
        assertThat($this->fileInRoot->getContent(), equals('foo'));
    }

    #[Test]
    public function canNotReadFromWriteOnlyFileWithModeA(): void
    {
        $fp = fopen($this->fileInRoot->url(), 'ab');
        assertEmptyString(fread($fp, 4096));
        assertThat(fwrite($fp, 'foo'), equals(3));
        fseek($fp, 0);
        assertEmptyString(fread($fp, 4096));
        fclose($fp);
        assertThat($this->fileInRoot->getContent(), equals('file 2foo'));
    }

    #[Test]
    public function canNotReadFromWriteOnlyFileWithModeX(): void
    {
        $vfsFile = VfsStream::url('root/modeXtest.txt');
        $fp = fopen($vfsFile, 'xb');
        assertEmptyString(fread($fp, 4096));
        assertThat(fwrite($fp, 'foo'), equals(3));
        fseek($fp, 0);
        assertEmptyString(fread($fp, 4096));
        fclose($fp);
        assertThat(file_get_contents($vfsFile), equals('foo'));
    }

    #[Test]
    #[Group('permissions')]
    public function canNotRemoveFileFromDirectoryWithoutWritePermissions(): void
    {
        $this->root->chmod(0000);
        assertFalse(@unlink($this->fileInRoot->url()));
        assertTrue($this->root->hasChild('file2'));
    }

    #[Test]
    public function truncatesFileWhenOpenedWithModeW(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'wb');
        assertEmptyString(file_get_contents($vfsFile));
        fclose($fp);
    }

    #[Test]
    public function createsNonExistingFileWhenOpenedWithModeC(): void
    {
        $vfsFile = VfsStream::url('root/tobecreated.txt');
        $fp = fopen($vfsFile, 'cb');
        fwrite($fp, 'some content');
        assertTrue($this->root->hasChild('tobecreated.txt'));
        fclose($fp);
        assertThat(file_get_contents($vfsFile), equals('some content'));
    }

    #[Test]
    public function createsNonExistingFileWhenOpenedWithModeCplus(): void
    {
        $vfsFile = VfsStream::url('root/tobecreated.txt');
        $fp = fopen($vfsFile, 'cb+');
        fwrite($fp, 'some content');
        assertTrue($this->root->hasChild('tobecreated.txt'));
        fclose($fp);
        assertThat(file_get_contents($vfsFile), equals('some content'));
    }

    #[Test]
    public function doesNotTruncateFileWhenOpenedWithModeC(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'cb');
        fclose($fp);
        assertThat(file_get_contents($vfsFile), equals('test'));
    }

    #[Test]
    public function setsPointerToStartWhenOpenedWithModeC(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'cb');
        assertThat(ftell($fp), equals(0));
        fclose($fp);
    }

    #[Test]
    public function doesNotTruncateFileWhenOpenedWithModeCplus(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'cb+');
        fclose($fp);
        assertThat(file_get_contents($vfsFile), equals('test'));
    }

    #[Test]
    public function setsPointerToStartWhenOpenedWithModeCplus(): void
    {
        $vfsFile = VfsStream::url('root/overwrite.txt');
        file_put_contents($vfsFile, 'test');
        $fp = fopen($vfsFile, 'cb+');
        assertThat(ftell($fp), equals(0));
        fclose($fp);
    }

    #[Test]
    public function cannotOpenExistingNonwritableFileWithModeA(): void
    {
        $this->fileInSubdir->chmod(0400);
        assertFalse(@fopen($this->fileInSubdir->url(), 'a'));
    }

    #[Test]
    public function cannotOpenExistingNonwritableFileWithModeW(): void
    {
        $this->fileInSubdir->chmod(0400);
        assertFalse(@fopen($this->fileInSubdir->url(), 'w'));
    }

    #[Test]
    public function cannotOpenNonReadableFileWithModeR(): void
    {
        $this->fileInSubdir->chmod(0000);
        assertFalse(@fopen($this->fileInSubdir->url(), 'r'));
    }

    #[Test]
    public function cannotRenameToNonWritableDir(): void
    {
        $this->subdir->chmod(0000);
        assertFalse(@rename($this->fileInRoot->url(), VfsStream::url('root/bar/baz3')));
    }

    #[Test]
    public function fileInDirectoryWithSpaceInNameCanBeRead(): void
    {
        VfsStream::setup('root', null, ['foo bar' => ['baz.txt' => 'content']]);

        assertThat(file_get_contents(VfsStream::url('root/foo bar/baz.txt')), equals('content'));
    }

    #[Test]
    public function fileInDirectoryWithSpaceInNameCanBeLoadedByLibxml(): void
    {
        VfsStream::setup('root', null, [
            'foo bar' => ['schema.xsd' => '<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"/>'],
        ]);

        // libxml passes the URL to the stream wrapper with the space encoded as %20
        assertTrue((new DOMDocument())->load(VfsStream::url('root/foo bar/schema.xsd')));
    }
}
