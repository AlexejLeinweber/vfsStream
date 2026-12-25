<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Content\LargeFileContent;
use Alein\VfsStream\Directory;
use Alein\VfsStream\PHPUnit\StructureAssertions;
use Alein\VfsStream\VfsStream;
use Alein\VfsStream\VfsStreamException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bin2hex;
use function chmod;
use function clearstatcache;
use function file_get_contents;
use function file_put_contents;
use function fileatime;
use function filemtime;
use function fileperms;
use function filesize;
use function is_dir;
use function is_file;
use function mkdir;
use function posix_geteuid;
use function random_bytes;
use function rmdir;
use function scandir;
use function str_repeat;
use function sys_get_temp_dir;
use function unlink;

use const DIRECTORY_SEPARATOR;
use const PHP_OS_FAMILY;

class CopyToFileSystemTestCase extends TestCase
{
    use StructureAssertions;

    private string $target;

    protected function setUp(): void
    {
        $this->target = sys_get_temp_dir() . '/vfsstream-export-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        self::remove($this->target);
    }

    private static function remove(string $path): void
    {
        if (is_file($path)) {
            unlink($path);

            return;
        }

        if (! is_dir($path)) {
            return;
        }

        chmod($path, 0700);
        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            self::remove($path . DIRECTORY_SEPARATOR . $entry);
        }

        rmdir($path);
    }

    private function skipOnWindows(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return;
        }

        self::markTestSkipped('Windows does not support Unix permissions.');
    }

    #[Test]
    public function writesFilesAndDirectoriesOfRoot(): void
    {
        VfsStream::setup('root', null, ['dir' => ['file.txt' => 'content', 'empty' => []], 'top.txt' => '']);

        VfsStream::copyToFileSystem($this->target);

        self::assertSame('content', file_get_contents($this->target . '/dir/file.txt'));
        self::assertDirectoryExists($this->target . '/dir/empty');
        self::assertSame('', file_get_contents($this->target . '/top.txt'));
    }

    #[Test]
    public function writesEntriesBelowGivenDirectory(): void
    {
        $root = VfsStream::setup('root', null, ['dir' => ['file.txt' => 'content'], 'other.txt' => '']);
        $directory = $root->getChild('dir');
        self::assertInstanceOf(Directory::class, $directory);

        VfsStream::copyToFileSystem($this->target, $directory);

        self::assertSame(['.', '..', 'file.txt'], scandir($this->target));
    }

    #[Test]
    public function createsMissingTargetDirectories(): void
    {
        VfsStream::setup('root', null, ['file.txt' => 'content']);

        VfsStream::copyToFileSystem($this->target . '/missing/deeper');

        self::assertFileExists($this->target . '/missing/deeper/file.txt');
    }

    #[Test]
    public function writesIntoEmptyExistingDirectory(): void
    {
        VfsStream::setup('root', null, ['file.txt' => 'content']);
        mkdir($this->target);

        VfsStream::copyToFileSystem($this->target);

        self::assertFileExists($this->target . '/file.txt');
    }

    #[Test]
    public function rejectsNonEmptyTarget(): void
    {
        VfsStream::setup('root', null, ['file.txt' => 'content']);
        mkdir($this->target);
        file_put_contents($this->target . '/existing.txt', 'keep');

        try {
            VfsStream::copyToFileSystem($this->target);
            self::fail('Expected export into a non-empty directory to fail.');
        } catch (InvalidArgumentException $e) {
            self::assertSame('Can not export to ' . $this->target . ': not an empty directory.', $e->getMessage());
        }

        self::assertSame(['.', '..', 'existing.txt'], scandir($this->target));
    }

    #[Test]
    public function rejectsFileAsTarget(): void
    {
        VfsStream::setup();
        file_put_contents($this->target, 'keep');

        $this->expectException(InvalidArgumentException::class);

        VfsStream::copyToFileSystem($this->target);
    }

    #[Test]
    public function rejectsMissingRoot(): void
    {
        VfsStream::reset();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No directory given and no root directory set.');

        VfsStream::copyToFileSystem($this->target);
    }

    #[Test]
    #[Group('permissions')]
    public function failsWhenTargetCanNotBeCreated(): void
    {
        $this->skipOnWindows();
        if (posix_geteuid() === 0) {
            self::markTestSkipped('Root can create directories everywhere.');
        }

        VfsStream::setup();
        mkdir($this->target, 0500);

        $this->expectException(VfsStreamException::class);
        $this->expectExceptionMessage('Can not create ' . $this->target . '/new.');

        VfsStream::copyToFileSystem($this->target . '/new');
    }

    /** @return iterable<string, array{string, string}> */
    public static function nodesWithTooLongName(): iterable
    {
        yield 'directory' => ['directory', 'create'];
        yield 'file' => ['file', 'write'];
        yield 'file above maximum size' => ['large file', 'write'];
    }

    #[Test]
    #[DataProvider('nodesWithTooLongName')]
    public function failsForNameTheFileSystemRejects(string $node, string $operation): void
    {
        $root = VfsStream::setup();
        $name = str_repeat('x', 300);
        match ($node) {
            'directory' => VfsStream::newDirectory($name)->at($root),
            'file' => VfsStream::newFile($name)->at($root),
            default => VfsStream::newFile($name)->setContent(LargeFileContent::withKilobytes(2000))->at($root),
        };

        $this->expectException(VfsStreamException::class);
        $this->expectExceptionMessage('Can not ' . $operation . ' ' . $this->target . '/' . $name . '.');

        VfsStream::copyToFileSystem($this->target);
    }

    #[Test]
    #[Group('permissions')]
    public function copiesPermissions(): void
    {
        $this->skipOnWindows();
        $root = VfsStream::setup();
        VfsStream::newFile('file.txt', 0640)->at($root);
        VfsStream::newDirectory('dir', 0750)->at($root);

        VfsStream::copyToFileSystem($this->target);

        clearstatcache();
        self::assertSame(0100640, fileperms($this->target . '/file.txt'));
        self::assertSame(040750, fileperms($this->target . '/dir'));
    }

    #[Test]
    #[Group('permissions')]
    public function keepsFilesReadableAndDirectoriesAccessibleForOwner(): void
    {
        $this->skipOnWindows();
        $root = VfsStream::setup();
        VfsStream::newFile('file.txt', 0000)->setContent('content')->at($root);
        $directory = VfsStream::newDirectory('dir', 0000)->at($root);
        VfsStream::newFile('inner.txt')->at($directory);

        VfsStream::copyToFileSystem($this->target);

        clearstatcache();
        self::assertSame(0100400, fileperms($this->target . '/file.txt'));
        self::assertSame(040700, fileperms($this->target . '/dir'));
        self::assertFileExists($this->target . '/dir/inner.txt');
    }

    #[Test]
    public function copiesModificationAndAccessTimes(): void
    {
        $root = VfsStream::setup();
        $directory = VfsStream::newDirectory('dir')->at($root);
        VfsStream::newFile('file.txt')->at($directory)->setLastModified(1000000000)->setLastAccessed(1100000000);
        $directory->setLastModified(1200000000)->setLastAccessed(1300000000);

        VfsStream::copyToFileSystem($this->target);

        clearstatcache();
        self::assertSame(1000000000, filemtime($this->target . '/dir/file.txt'));
        self::assertSame(1100000000, fileatime($this->target . '/dir/file.txt'));
        self::assertSame(1200000000, filemtime($this->target . '/dir'));
    }

    #[Test]
    public function writesFilesAboveMaximumSizeWithoutContent(): void
    {
        VfsStream::setup('root', null, ['small.txt' => 'abc', 'big.txt' => 'abcdef']);

        VfsStream::copyToFileSystem($this->target, null, 3);

        self::assertSame('abc', file_get_contents($this->target . '/small.txt'));
        self::assertSame(str_repeat("\0", 6), file_get_contents($this->target . '/big.txt'));
    }

    #[Test]
    public function writesLargeFileContentWithoutContent(): void
    {
        $root = VfsStream::setup();
        VfsStream::newFile('large.bin')->setContent(LargeFileContent::withGigabytes(2))->at($root);

        VfsStream::copyToFileSystem($this->target);

        clearstatcache();
        self::assertSame(2 * 1024 ** 3, filesize($this->target . '/large.bin'));
    }

    #[Test]
    public function writesBlockDevicesAsFiles(): void
    {
        VfsStream::setup('root', null, ['[device]' => 'data']);

        VfsStream::copyToFileSystem($this->target);

        self::assertSame('data', file_get_contents($this->target . '/device'));
    }

    #[Test]
    public function exportCanBeCopiedBack(): void
    {
        $structure = ['dir' => ['file.txt' => 'content', 'empty' => [], 'deeper' => ['a' => 'b']], 'top.txt' => 'x'];
        VfsStream::setup('root', null, $structure);
        VfsStream::copyToFileSystem($this->target);

        $copy = VfsStream::copyFromFileSystem($this->target, VfsStream::setup('copy'));

        self::assertDirectoryHasStructure($structure, $copy);
    }
}
