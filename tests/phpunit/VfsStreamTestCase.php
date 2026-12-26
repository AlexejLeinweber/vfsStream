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
use Alein\VfsStream\ContentType;
use Alein\VfsStream\Directory;
use Alein\VfsStream\Node;
use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStream;
use Alein\VfsStream\Visitor\Visitor;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function dirname;
use function file_exists;
use function file_get_contents;
use function filegroup;
use function filemtime;
use function fileowner;
use function fileperms;
use function mkdir;
use function realpath;

use const DIRECTORY_SEPARATOR;

class VfsStreamTestCase extends TestCase
{
    protected function setUp(): void
    {
        StreamWrapper::register();
    }

    /** @return string[][] */
    public static function pathes(): array
    {
        return [
            ['foo', 'vfs://foo'],
            ['foo/bar.baz', 'vfs://foo/bar.baz'],
            ['foo\bar.baz', 'vfs://foo/bar.baz'],
        ];
    }

    #[Test]
    #[DataProvider('pathes')]
    public function pathToUrlConversion(string $path, string $url): void
    {
        self::assertSame($url, VfsStream::url($path));
    }

    /** @return string[][] */
    public static function urls(): array
    {
        return [
            ['vfs://foo', 'foo'],
            ['vfs://foo/bar.baz', 'foo/bar.baz'],
            ['vfs://foo\bar.baz', 'foo/bar.baz'],
            ['vfs://foo\\bar', 'foo/bar'],
            ['vfs://foo/bar ', 'foo/bar '],
            ['vfs://foo/bar/', 'foo/bar'],
            ['vfs://foo/bar/ ', 'foo/bar/ '],
            ["vfs://foo/bar\n", "foo/bar\n"],
            ['vfs://foo//bar', 'foo/bar'],
            ['vfs://foo///bar', 'foo/bar'],
            ['vfs://foo////bar//baz//', 'foo/bar/baz'],
            ['vfs://foo/a%20b', 'foo/a b'],
        ];
    }

    #[Test]
    #[DataProvider('urls')]
    public function urlToPathConversion(string $url, string $path): void
    {
        self::assertSame($path, VfsStream::path($url));
    }

    /** @return mixed[][] */
    public static function createDirectories(): array
    {
        return [
            [VfsStream::newDirectory('foo/bar/baz'), 0777],
            [VfsStream::newDirectory('/foo/bar/baz', 0755), 0755],
        ];
    }

    #[Test]
    #[DataProvider('createDirectories')]
    public function newDirectoryCreatesStructureWhenNameContainsSlashes(
        Directory $root,
        int $permissions,
    ): void {
        self::assertSame($permissions, $root->getPermissions());

        self::assertTrue($root->hasChild('bar'));
        self::assertTrue($root->hasChild('bar/baz'));
        self::assertFalse($root->hasChild('baz'));

        $bar = $root->getChild('bar');
        self::assertSame($permissions, $bar->getPermissions());
        self::assertTrue($bar->hasChild('baz'));
        $baz1 = $bar->getChild('baz');

        self::assertSame($permissions, $baz1->getPermissions());
        $baz2 = $root->getChild('bar/baz');
        self::assertSame($baz2, $baz1);
    }

    #[Test]
    #[Group('setup')]
    public function setupRegistersStreamWrapper(): void
    {
        $root = VfsStream::setup();
        self::assertSame($root, StreamWrapper::getRoot());
    }

    #[Test]
    #[Group('setup')]
    public function setupCreatesRootDirectoryWithDefaultName(): void
    {
        $root = VfsStream::setup();
        self::assertSame('root', $root->getName());
    }

    #[Test]
    #[Group('setup')]
    public function setupCreatesRootDirectoryWithDefaultPermissions(): void
    {
        $root = VfsStream::setup();
        self::assertSame(0777, $root->getPermissions());
    }

    #[Test]
    #[Group('setup')]
    public function setupCreatesRootDirectoryWithGivenNameAn(): void
    {
        $root = VfsStream::setup('foo');
        self::assertSame('foo', $root->getName());
    }

    #[Test]
    #[Group('setup')]
    public function setupCreatesRootDirectoryWithPermissions(): void
    {
        $root = VfsStream::setup('foo', 0444);
        self::assertSame(0444, $root->getPermissions());
    }

    #[Test]
    public function setupWithEmptyStructureIsEqualToSetup(): void
    {
        $root = VfsStream::setup('example', 0755, []);
        self::assertFalse($root->hasChildren());
    }

    #[Test]
    public function setupArraysAreTurnedIntoSubdirectories(): void
    {
        $root = VfsStream::setup('root', null, ['test' => []]);
        self::assertTrue($root->hasChildren());
        self::assertTrue($root->hasChild('test'));
        self::assertInstanceOf(Directory::class, $root->getChild('test'));
        self::assertFalse($root->getChild('test')->hasChildren());
    }

    #[Test]
    public function setupStringsAreTurnedIntoFilesWithContent(): void
    {
        $root = VfsStream::setup('root', null, ['test.txt' => 'some content']);
        self::assertTrue($root->hasChildren());
        self::assertTrue($root->hasChild('test.txt'));
        self::assertSame('some content', $root->getChild('test.txt')->content());
    }

    #[Test]
    public function setupWorksRecursively(): void
    {
        $root = VfsStream::setup(
            'root',
            null,
            [
                'test' => [
                    'foo' => ['test.txt' => 'hello'],
                    'baz.txt' => 'world',
                ],
            ],
        );
        self::assertTrue($root->hasChildren());
        self::assertTrue($root->hasChild('test'));
        $test = $root->getChild('test');
        self::assertTrue($test->hasChildren());
        self::assertTrue($test->hasChild('baz.txt'));
        self::assertSame('world', $test->getChild('baz.txt')->content());

        self::assertTrue($test->hasChild('foo'));
        $foo = $test->getChild('foo');
        self::assertTrue($foo->hasChildren());
        self::assertTrue($foo->hasChild('test.txt'));
        self::assertSame('hello', $foo->getChild('test.txt')->content());
    }

    #[Test]
    public function setupCastsNumericDirectoriesToStrings(): void
    {
        $root = VfsStream::setup(
            'root',
            null,
            [2011 => ['test.txt' => 'some content']],
        );
        self::assertTrue($root->hasChild('2011'));

        $directory = $root->getChild('2011');
        self::assertSame('some content', $directory->getChild('test.txt')->content());

        self::assertTrue(file_exists('vfs://root/2011/test.txt'));
    }

    #[Test]
    public function createArraysAreTurnedIntoSubdirectories(): void
    {
        $baseDir = VfsStream::create(['test' => []], VfsStream::newDirectory('baseDir'));
        self::assertTrue($baseDir->hasChildren());
        self::assertTrue($baseDir->hasChild('test'));
        self::assertInstanceOf(Directory::class, $baseDir->getChild('test'));
        self::assertFalse($baseDir->getChild('test')->hasChildren());
    }

    #[Test]
    public function createArraysAreTurnedIntoSubdirectoriesOfRoot(): void
    {
        $root = VfsStream::setup();
        self::assertSame($root, VfsStream::create(['test' => []]));
        self::assertTrue($root->hasChildren());
        self::assertTrue($root->hasChild('test'));
        self::assertInstanceOf(Directory::class, $root->getChild('test'));
        self::assertFalse($root->getChild('test')->hasChildren());
    }

    #[Test]
    public function createThrowsExceptionIfNoBaseDirGivenAndNoRootSet(): void
    {
        $this->expectException(InvalidArgumentException::class);

        VfsStream::create(['test' => []]);
    }

    #[Test]
    public function createWorksRecursively(): void
    {
        $baseDir = VfsStream::create(
            [
                'test' => [
                    'foo' => ['test.txt' => 'hello'],
                    'baz.txt' => 'world',
                ],
            ],
            VfsStream::newDirectory('baseDir'),
        );
        self::assertTrue($baseDir->hasChildren());
        self::assertTrue($baseDir->hasChild('test'));
        $test = $baseDir->getChild('test');

        self::assertTrue($test->hasChildren());
        self::assertTrue($test->hasChild('baz.txt'));
        self::assertSame('world', $test->getChild('baz.txt')->content());

        self::assertTrue($test->hasChild('foo'));
        $foo = $test->getChild('foo');

        self::assertTrue($foo->hasChildren());
        self::assertTrue($foo->hasChild('test.txt'));
        self::assertSame('hello', $foo->getChild('test.txt')->content());
    }

    #[Test]
    public function createWorksRecursivelyWithRoot(): void
    {
        $root = VfsStream::setup();
        self::assertSame(
            $root,
            VfsStream::create([
                'test' => [
                    'foo' => ['test.txt' => 'hello'],
                    'baz.txt' => 'world',
                ],
            ]),
        );
        self::assertTrue($root->hasChildren());
        self::assertTrue($root->hasChild('test'));
        $test = $root->getChild('test');
        self::assertTrue($test->hasChildren());
        self::assertTrue($test->hasChild('baz.txt'));
        self::assertSame('world', $test->getChild('baz.txt')->content());

        self::assertTrue($test->hasChild('foo'));
        $foo = $test->getChild('foo');
        self::assertTrue($foo->hasChildren());
        self::assertTrue($foo->hasChild('test.txt'));
        self::assertSame('hello', $foo->getChild('test.txt')->content());
    }

    #[Test]
    public function createStringsAreTurnedIntoFilesWithContent(): void
    {
        $baseDir = VfsStream::create(
            ['test.txt' => 'some content'],
            VfsStream::newDirectory('baseDir'),
        );
        self::assertTrue($baseDir->hasChildren());
        self::assertTrue($baseDir->hasChild('test.txt'));
        self::assertSame('some content', $baseDir->getChild('test.txt')->content());
    }

    #[Test]
    public function createStringsAreTurnedIntoFilesWithContentWithRoot(): void
    {
        $root = VfsStream::setup();
        VfsStream::create(['test.txt' => 'some content']);
        self::assertTrue($root->hasChildren());
        self::assertTrue($root->hasChild('test.txt'));
        self::assertSame('some content', $root->getChild('test.txt')->content());
    }

    #[Test]
    public function createCastsNumericDirectoriesToStrings(): void
    {
        $baseDir = VfsStream::create(
            [2011 => ['test.txt' => 'some content']],
            VfsStream::newDirectory('baseDir'),
        );
        self::assertTrue($baseDir->hasChild('2011'));

        $directory = $baseDir->getChild('2011');
        self::assertSame('some content', $directory->getChild('test.txt')->content());
    }

    #[Test]
    public function createCastsNumericDirectoriesToStringsWithRoot(): void
    {
        $root = VfsStream::setup();
        VfsStream::create([2011 => ['test.txt' => 'some content']]);
        self::assertTrue($root->hasChild('2011'));

        $directory = $root->getChild('2011');
        self::assertSame('some content', $directory->getChild('test.txt')->content());
    }

    #[Test]
    public function inspectReturnsGivenVisitor(): void
    {
        $visitor = self::createStub(Visitor::class);
        $visitor->method('visit')->willReturnSelf();
        self::assertSame($visitor, VfsStream::inspect($visitor, self::createStub(Node::class)));
    }

    #[Test]
    public function inspectReturnsGivenVisitorWhateverVisitReturns(): void
    {
        $visitor = self::createStub(Visitor::class);
        $visitor->method('visit')->willReturn(self::createStub(Visitor::class));
        self::assertSame($visitor, VfsStream::inspect($visitor, self::createStub(Node::class)));
    }

    #[Test]
    public function inspectOfRootReturnsGivenVisitorWhateverVisitDirectoryReturns(): void
    {
        VfsStream::setup();
        $visitor = self::createStub(Visitor::class);
        $visitor->method('visitDirectory')->willReturn(self::createStub(Visitor::class));
        self::assertSame($visitor, VfsStream::inspect($visitor));
    }

    #[Test]
    public function inspectWithContentGivesContentToVisitor(): void
    {
        $content = self::createStub(Node::class);
        $visitor = $this->createMock(Visitor::class);
        $visitor->expects(self::once())->method('visit')->with($content)->willReturnSelf();
        VfsStream::inspect($visitor, $content);
    }

    #[Test]
    public function inspectWithoutContentGivesRootToVisitor(): void
    {
        $root = VfsStream::setup();
        $visitor = $this->createMock(Visitor::class);
        $visitor->expects(self::once())->method('visitDirectory')->with($root)->willReturnSelf();
        VfsStream::inspect($visitor);
    }

    #[Test]
    public function inspectWithoutContentAndWithoutRootThrowsInvalidArgumentException(): void
    {
        $visitor = $this->createMock(Visitor::class);
        $visitor->expects(self::never())->method('visit');
        $visitor->expects(self::never())->method('visitDirectory');
        $this->expectException(InvalidArgumentException::class);

        VfsStream::inspect($visitor);
    }

    private function fileSystemCopyDir(): string
    {
        return realpath(dirname(__FILE__) . '/../resources/filesystemcopy');
    }

    #[Test]
    public function copyFromFileSystemThrowsExceptionIfNoBaseDirGivenAndNoRootSet(): void
    {
        $this->expectException(InvalidArgumentException::class);

        VfsStream::copyFromFileSystem($this->fileSystemCopyDir());
    }

    #[Test]
    public function copyFromEmptyFolder(): void
    {
        $baseDir = VfsStream::copyFromFileSystem(
            $this->fileSystemCopyDir() . '/emptyFolder',
            VfsStream::newDirectory('test'),
        );
        $baseDir->removeChild('.gitignore');
        self::assertFalse($baseDir->hasChildren());
    }

    #[Test]
    public function copyFromEmptyFolderWithRoot(): void
    {
        $root = VfsStream::setup();
        self::assertSame($root, VfsStream::copyFromFileSystem($this->fileSystemCopyDir() . '/emptyFolder'));
        $root->removeChild('.gitignore');
        self::assertFalse($root->hasChildren());
    }

    #[Test]
    public function copyFromWithSubFolders(): void
    {
        $baseDir = VfsStream::copyFromFileSystem(
            $this->fileSystemCopyDir(),
            VfsStream::newDirectory('test'),
            3,
        );
        $this->assertFileSystemCopy($baseDir);
    }

    #[Test]
    public function copyFromWithSubFoldersWithRoot(): void
    {
        $root = VfsStream::setup();
        VfsStream::copyFromFileSystem($this->fileSystemCopyDir(), null, 3);
        $this->assertFileSystemCopy($root);
    }

    private function assertFileSystemCopy(Directory $baseDir): void
    {
        self::assertTrue($baseDir->hasChildren());
        self::assertTrue($baseDir->hasChild('emptyFolder'));
        self::assertTrue($baseDir->hasChild('withSubfolders'));
        $subfolderDir = $baseDir->getChild('withSubfolders');
        self::assertTrue($subfolderDir->hasChild('subfolder1'));
        self::assertTrue($subfolderDir->getChild('subfolder1')->hasChild('file1.txt'));
        self::assertSame('      ', $subfolderDir->getChild('subfolder1/file1.txt')->content());
        self::assertTrue($subfolderDir->hasChild('subfolder2'));
        self::assertTrue($subfolderDir->hasChild('aFile.txt'));
        self::assertSame('foo', $subfolderDir->getChild('aFile.txt')->content());
    }

    #[Test]
    public function copyFromPreservesFilePermissions(): void
    {
        if (DIRECTORY_SEPARATOR !== '/') {
            $this->markTestSkipped('Only applicable on Linux style systems.');
        }

        $copyDir = $this->fileSystemCopyDir();
        $root = VfsStream::setup();
        VfsStream::copyFromFileSystem($copyDir);
        self::assertSame(
            fileperms($copyDir . '/withSubfolders') - ContentType::Directory->value,
            $root->getChild('withSubfolders')->getPermissions(),
        );
        self::assertSame(
            fileperms($copyDir . '/withSubfolders/aFile.txt') - ContentType::File->value,
            $root->getChild('withSubfolders/aFile.txt')->getPermissions(),
        );
    }

    /**
     * To test this the max file size is reduced to something reproduceable.
     */
    #[Test]
    public function copyFromFileSystemMocksLargeFiles(): void
    {
        if (DIRECTORY_SEPARATOR !== '/') {
            $this->markTestSkipped('Only applicable on Linux style systems.');
        }

        $copyDir = $this->fileSystemCopyDir();
        $root = VfsStream::setup();
        VfsStream::copyFromFileSystem($copyDir, $root, 3);
        self::assertSame('      ', $root->getChild('withSubfolders/subfolder1/file1.txt')->content());
    }

    #[Test]
    public function createDirectoryWithTrailingSlashShouldNotCreateSubdirectoryWithEmptyName(): void
    {
        $directory = VfsStream::newDirectory('foo/');
        self::assertFalse($directory->hasChildren());
    }

    #[Test]
    public function addStructureHandlesVfsStreamFileObjects(): void
    {
        $structure = [
            'topLevel' => [
                'thisIsAFile' => 'file contents',
                //phpcs:ignore Squiz.Arrays.ArrayDeclaration.NoKeySpecified
                VfsStream::newFile('anotherFile'),
            ],
        ];

        VfsStream::setup();
        $root = VfsStream::create($structure);
        self::assertTrue($root->hasChild('topLevel/anotherFile'));
    }

    #[Test]
    public function createAddsDirectoryObjectsWithTheirPermissions(): void
    {
        $root = VfsStream::setup('root', null, ['private' => VfsStream::newDirectory('private', 0700)]);

        self::assertSame(0700, $root->getChild('private')?->getPermissions());
    }

    #[Test]
    public function createAddsStructureBelowDirectoryObjects(): void
    {
        $root = VfsStream::setup('root', null, [
            'private' => VfsStream::create(['key.pem' => 'secret'], VfsStream::newDirectory('private', 0700)),
        ]);

        self::assertSame('secret', file_get_contents($root->url() . '/private/key.pem'));
    }

    #[Test]
    public function createKeepsMetadataOfNodeObjects(): void
    {
        $root = VfsStream::setup('root', null, [
            'config.php' => VfsStream::newFile('config.php', 0400)
                ->chown(VfsStream::OWNER_USER_1)
                ->chgrp(VfsStream::GROUP_USER_1)
                ->setLastModified(100)
                ->setContent('<?php return [];'),
        ]);
        $url = $root->url() . '/config.php';

        self::assertSame(
            [0100400, VfsStream::OWNER_USER_1, VfsStream::GROUP_USER_1, 100, '<?php return [];'],
            [
                fileperms($url),
                fileowner($url),
                filegroup($url),
                filemtime($url),
                $root->getChild('config.php')?->content(),
            ],
        );
    }

    #[Test]
    public function createAddsErroneousNodes(): void
    {
        $root = VfsStream::setup('root', null, [
            'broken' => VfsStream::newErroneousDirectory('broken', ['create' => 'No space left on device']),
        ]);

        self::assertFalse(@mkdir($root->url() . '/broken/sub'));
    }

    #[Test]
    public function createThrowsExceptionWhenKeyDiffersFromNameOfNodeObject(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Can not create "config.php" from a node named "other.php": '
                . 'the key of a node must be its name or an integer.',
        );

        VfsStream::setup('root', null, ['config.php' => VfsStream::newFile('other.php')]);
    }

    #[Test]
    public function createHandlesLargeFileContentObjects(): void
    {
        $structure = [
            'topLevel' => [
                'thisIsAFile' => 'file contents',
                'anotherFile' => LargeFileContent::withMegabytes(2),
            ],
        ];

        VfsStream::setup();
        $root = VfsStream::create($structure);
        self::assertTrue($root->hasChild('topLevel/anotherFile'));
    }

    #[Test]
    public function createThrowsExceptionForContentItCanNotTurnIntoANode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Can not create "count.txt": expected an array, a string, a FileContent or a Node, got int.',
        );

        VfsStream::setup('root', null, ['dir' => ['count.txt' => 123]]);
    }

    #[Test]
    public function onlyNamesEnclosedInBracketsCreateBlockDevices(): void
    {
        $root = VfsStream::setup('root', null, ['a[b]' => 'x', '[c]d' => 'y']);

        self::assertSame(ContentType::File, $root->getChild('a[b]')?->getType());
        self::assertSame(ContentType::File, $root->getChild('[c]d')?->getType());
    }
}
