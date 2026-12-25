<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Directory;
use Alein\VfsStream\ErroneousDirectory;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function closedir;
use function file_put_contents;
use function fopen;
use function mkdir;
use function opendir;
use function readdir;
use function rename;
use function rmdir;
use function scandir;
use function sort;
use function touch;
use function unlink;

use const E_USER_WARNING;

class StreamWrapperErroneousDirectoryTestCase extends TestCase
{
    use CapturesErrors;

    private Directory $root;

    protected function setUp(): void
    {
        $this->root = VfsStream::setup('root', null, ['outside.txt' => 'outside']);
    }

    /** @param array<string, string> $errorMessages */
    private function erroneousDirectory(array $errorMessages): ErroneousDirectory
    {
        $directory = VfsStream::newErroneousDirectory('dir', $errorMessages)->at($this->root);
        VfsStream::create(['file.txt' => 'content', 'sub' => []], $directory);

        return $directory;
    }

    #[Test]
    public function factoryCreatesErroneousDirectoryWithGivenNameAndPermissions(): void
    {
        $directory = VfsStream::newErroneousDirectory('name', ['open' => 'failure'], 0700);

        self::assertSame('name', $directory->getName());
        self::assertSame(0700, $directory->getPermissions());
    }

    /** @return iterable<string, array{callable(): mixed}> */
    public static function openingOperations(): iterable
    {
        yield 'opendir' => [static fn () => opendir('vfs://root/dir')];
        yield 'scandir' => [static fn () => scandir('vfs://root/dir')];
    }

    #[Test]
    #[DataProvider('openingOperations')]
    public function openFailsWithGivenMessage(callable $open): void
    {
        $this->erroneousDirectory(['open' => 'open failure']);

        $messages = self::captureErrorMessages(static function () use ($open): void {
            self::assertFalse($open());
        });

        self::assertContains('open failure', $messages);
    }

    #[Test]
    public function readFailsWithGivenMessage(): void
    {
        $this->erroneousDirectory(['read' => 'read failure']);
        $handle = opendir(VfsStream::url('root/dir'));
        self::assertNotFalse($handle);

        self::assertErrorTriggered(
            static function () use ($handle): void {
                self::assertFalse(readdir($handle));
            },
            E_USER_WARNING,
            'read failure',
        );
        closedir($handle);
    }

    /** @return iterable<string, array{callable(): mixed}> */
    public static function creatingOperations(): iterable
    {
        yield 'mkdir' => [static fn () => mkdir('vfs://root/dir/new')];
        yield 'mkdir recursive' => [static fn () => mkdir('vfs://root/dir/new/deeper', 0777, true)];
        yield 'file_put_contents' => [static fn () => file_put_contents('vfs://root/dir/new', 'x')];
        yield 'fopen' => [static fn () => fopen('vfs://root/dir/new', 'w')];
        yield 'touch' => [static fn () => touch('vfs://root/dir/new')];
        yield 'rename into' => [static fn () => rename('vfs://root/outside.txt', 'vfs://root/dir/new')];
    }

    #[Test]
    #[DataProvider('creatingOperations')]
    public function createFailsWithGivenMessage(callable $create): void
    {
        $directory = $this->erroneousDirectory(['create' => 'create failure']);

        $messages = self::captureErrorMessages(static function () use ($create): void {
            self::assertFalse($create());
        });

        // fopen() adds its own warning, like for a native file
        self::assertSame('create failure', $messages[0] ?? null);
        self::assertNotContains('Permission denied', $messages);
        self::assertFalse($directory->hasChild('new'));
        self::assertTrue($this->root->hasChild('outside.txt'));
    }

    #[Test]
    public function writingToExistingFileIsNoCreation(): void
    {
        $this->erroneousDirectory(['create' => 'create failure']);

        self::assertSame(3, file_put_contents(VfsStream::url('root/dir/file.txt'), 'new'));
    }

    /** @return iterable<string, array{callable(): mixed, string}> */
    public static function removingOperations(): iterable
    {
        yield 'unlink' => [static fn () => unlink('vfs://root/dir/file.txt'), 'file.txt'];
        yield 'rmdir' => [static fn () => rmdir('vfs://root/dir/sub'), 'sub'];
        yield 'rename out' => [static fn () => rename('vfs://root/dir/file.txt', 'vfs://root/moved'), 'file.txt'];
        yield 'rename within' => [static fn () => rename('vfs://root/dir/file.txt', 'vfs://root/dir/new'), 'file.txt'];
    }

    #[Test]
    #[DataProvider('removingOperations')]
    public function removeFailsWithGivenMessage(callable $remove, string $entry): void
    {
        $directory = $this->erroneousDirectory(['remove' => 'remove failure']);

        $messages = self::captureErrorMessages(static function () use ($remove): void {
            self::assertFalse($remove());
        });

        self::assertSame(['remove failure'], $messages);
        self::assertTrue($directory->hasChild($entry));
        self::assertFalse($this->root->hasChild('moved'));
    }

    #[Test]
    public function actionsWithoutMessageSucceed(): void
    {
        $directory = $this->erroneousDirectory(['open' => 'open failure']);

        self::assertTrue(mkdir(VfsStream::url('root/dir/new')));
        self::assertTrue(unlink(VfsStream::url('root/dir/file.txt')));
        self::assertTrue($directory->hasChild('new'));
        self::assertFalse($directory->hasChild('file.txt'));
    }

    #[Test]
    public function errorsDoNotAffectTheApi(): void
    {
        $directory = $this->erroneousDirectory(['open' => 'o', 'read' => 'r', 'create' => 'c', 'remove' => 'r']);

        VfsStream::newFile('added.txt')->at($directory);
        $directory->removeChild('file.txt');

        self::assertSame(['added.txt', 'sub'], $this->childNames($directory));
    }

    /** @return list<string> */
    private function childNames(Directory $directory): array
    {
        $names = [];
        foreach ($directory->getChildren() as $child) {
            $names[] = $child->getName();
        }

        sort($names);

        return $names;
    }
}
