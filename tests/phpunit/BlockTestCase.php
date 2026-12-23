<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Block;
use Alein\VfsStream\ContentType;
use Alein\VfsStream\VfsStream;
use Alein\VfsStream\VfsStreamException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function filetype;

/**
 * Test for Alein\VfsStream\Block.
 */
class BlockTestCase extends TestCase
{
    #[Test]
    public function isOfTypeBlock(): void
    {
        self::assertSame(ContentType::Block, (new Block('foo'))->getType());
    }

    #[Test]
    public function appliesForSelf(): void
    {
        self::assertTrue((new Block('foo'))->appliesTo('foo'));
    }

    #[Test]
    public function doesNotApplyForSubDirectories(): void
    {
        self::assertFalse((new Block('foo'))->appliesTo('foo/bar'));
    }

    #[Test]
    public function doesNotApplyForOtherNames(): void
    {
        self::assertFalse((new Block('foo'))->appliesTo('bar'));
    }

    #[Test]
    public function hasGivenName(): void
    {
        self::assertSame('foo', (new Block('foo'))->getName());
    }

    /**
     * tests how external functions see this object
     */
    #[Test]
    public function external(): void
    {
        $root = VfsStream::setup('root');
        $root->addChild(VfsStream::newBlock('foo'));
        self::assertSame('block', filetype(VfsStream::url('root/foo')));
    }

    /**
     * tests adding a complex structure
     */
    #[Test]
    public function addStructure(): void
    {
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
        $this->expectException(VfsStreamException::class);

        VfsStream::create([
            'topLevel' => [
                'thisIsAFile' => 'file contents',
                '[]' => 'block contents',
            ],
        ]);
    }
}
