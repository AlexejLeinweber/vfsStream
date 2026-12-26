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
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function chmod;
use function file_get_contents;
use function file_put_contents;
use function fileatime;
use function filectime;
use function filemtime;
use function mkdir;
use function rename;
use function time;
use function touch;
use function unlink;

class FreezeTimeTestCase extends TestCase
{
    private const int FROZEN = 1_000_000_000;

    protected function tearDown(): void
    {
        VfsStream::reset();
    }

    #[Test]
    public function timeIsCurrentTimeByDefault(): void
    {
        self::assertEqualsWithDelta(time(), VfsStream::time(), 1);
    }

    #[Test]
    public function timeIsFrozenTime(): void
    {
        VfsStream::freezeTime(self::FROZEN);

        self::assertSame(self::FROZEN, VfsStream::time());
    }

    #[Test]
    public function createdNodesGetFrozenTime(): void
    {
        VfsStream::freezeTime(self::FROZEN);

        $file = VfsStream::newFile('file.txt');
        $directory = VfsStream::newDirectory('directory');

        self::assertSame(
            [self::FROZEN, self::FROZEN, self::FROZEN, self::FROZEN, self::FROZEN, self::FROZEN],
            [
                $file->filemtime(),
                $file->fileatime(),
                $file->filectime(),
                $directory->filemtime(),
                $directory->fileatime(),
                $directory->filectime(),
            ],
        );
    }

    #[Test]
    public function writingThroughUrlUsesFrozenTime(): void
    {
        $root = VfsStream::setup();
        VfsStream::freezeTime(self::FROZEN);

        file_put_contents($root->url() . '/file.txt', 'content');

        self::assertSame(
            [self::FROZEN, self::FROZEN, self::FROZEN],
            [
                filemtime($root->url() . '/file.txt'),
                filectime($root->url() . '/file.txt'),
                filemtime($root->url()),
            ],
        );
    }

    #[Test]
    public function readingThroughUrlUsesFrozenTime(): void
    {
        $root = VfsStream::setup('root', null, ['file.txt' => 'content']);
        VfsStream::freezeTime(self::FROZEN);

        file_get_contents($root->url() . '/file.txt');

        self::assertSame(self::FROZEN, fileatime($root->url() . '/file.txt'));
    }

    #[Test]
    public function touchWithoutTimeUsesFrozenTime(): void
    {
        $root = VfsStream::setup('root', null, ['file.txt' => 'content']);
        VfsStream::freezeTime(self::FROZEN);

        touch($root->url() . '/file.txt');

        self::assertSame(
            [self::FROZEN, self::FROZEN],
            [filemtime($root->url() . '/file.txt'), fileatime($root->url() . '/file.txt')],
        );
    }

    #[Test]
    public function changingAttributesUsesFrozenTime(): void
    {
        $root = VfsStream::setup('root', null, ['file.txt' => 'content']);
        VfsStream::freezeTime(self::FROZEN);

        chmod($root->url() . '/file.txt', 0600);

        self::assertSame(self::FROZEN, filectime($root->url() . '/file.txt'));
    }

    #[Test]
    public function changingEntriesOfDirectoryUsesFrozenTime(): void
    {
        $root = VfsStream::setup('root', null, ['file.txt' => 'content']);
        VfsStream::freezeTime(self::FROZEN);

        mkdir($root->url() . '/directory');
        $afterCreate = filemtime($root->url());
        VfsStream::freezeTime(self::FROZEN + 60);
        unlink($root->url() . '/file.txt');

        self::assertSame([self::FROZEN, self::FROZEN + 60], [$afterCreate, filemtime($root->url())]);
    }

    #[Test]
    public function renameOntoItselfKeepsModificationTimeOfDirectory(): void
    {
        VfsStream::freezeTime(self::FROZEN);
        $root = VfsStream::setup('root', null, ['file.txt' => 'content']);
        VfsStream::freezeTime(self::FROZEN + 60);

        rename($root->url() . '/file.txt', $root->url() . '/file.txt');

        self::assertSame(self::FROZEN, filemtime($root->url()));
    }

    #[Test]
    public function unfreezeTimeReturnsToCurrentTime(): void
    {
        VfsStream::freezeTime(self::FROZEN);

        VfsStream::unfreezeTime();

        self::assertEqualsWithDelta(time(), VfsStream::newFile('file.txt')->filemtime(), 1);
    }

    #[Test]
    public function resetUnfreezesTime(): void
    {
        VfsStream::freezeTime(self::FROZEN);

        VfsStream::reset();

        self::assertEqualsWithDelta(time(), VfsStream::time(), 1);
    }
}
