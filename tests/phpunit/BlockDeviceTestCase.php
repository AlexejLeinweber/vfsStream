<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\BlockDevice;
use Alein\VfsStream\ContentType;
use Alein\VfsStream\VfsStream;
use Alein\VfsStream\VfsStreamException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function filetype;

class BlockDeviceTestCase extends TestCase
{
    #[Test]
    public function isOfTypeBlock(): void
    {
        self::assertSame(ContentType::Block, (new BlockDevice('foo'))->getType());
    }

    #[Test]
    public function appliesForSelf(): void
    {
        self::assertTrue((new BlockDevice('foo'))->matchesPath('foo'));
    }

    #[Test]
    public function doesNotApplyForSubDirectories(): void
    {
        self::assertFalse((new BlockDevice('foo'))->matchesPath('foo/bar'));
    }

    #[Test]
    public function doesNotApplyForOtherNames(): void
    {
        self::assertFalse((new BlockDevice('foo'))->matchesPath('bar'));
    }

    #[Test]
    public function hasGivenName(): void
    {
        self::assertSame('foo', (new BlockDevice('foo'))->getName());
    }

    #[Test]
    public function filetypeOfBlockIsBlock(): void
    {
        $root = VfsStream::setup('root');
        $root->addChild(VfsStream::newBlock('foo'));
        self::assertSame('block', filetype(VfsStream::url('root/foo')));
    }

    #[Test]
    public function addStructure(): void
    {
        VfsStream::setup();
        VfsStream::create([
            'topLevel' => [
                'thisIsAFile' => 'file contents',
                '[blockDevice]' => 'block contents',
            ],
        ]);
        self::assertSame('block', filetype(VfsStream::url('root/topLevel/blockDevice')));
    }

    #[Test]
    public function createWithEmptyNameThrowsException(): void
    {
        VfsStream::setup();

        $this->expectException(VfsStreamException::class);

        VfsStream::create([
            'topLevel' => [
                'thisIsAFile' => 'file contents',
                '[]' => 'block contents',
            ],
        ]);
    }
}
