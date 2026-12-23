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

use function bovigo\assert\assertFalse;
use function bovigo\assert\assertThat;
use function bovigo\assert\assertTrue;
use function bovigo\assert\expect;
use function bovigo\assert\predicate\equals;
use function filetype;

/**
 * Test for Alein\VfsStream\Block.
 */
class BlockTestCase extends TestCase
{
    #[Test]
    public function isOfTypeBlock(): void
    {
        assertThat((new Block('foo'))->getType(), equals(ContentType::Block));
    }

    #[Test]
    public function appliesForSelf(): void
    {
        assertTrue((new Block('foo'))->appliesTo('foo'));
    }

    #[Test]
    public function doesNotApplyForSubDirectories(): void
    {
        assertFalse((new Block('foo'))->appliesTo('foo/bar'));
    }

    #[Test]
    public function doesNotApplyForOtherNames(): void
    {
        assertFalse((new Block('foo'))->appliesTo('bar'));
    }

    #[Test]
    public function hasGivenName(): void
    {
        assertThat((new Block('foo'))->getName(), equals('foo'));
    }

    /**
     * tests how external functions see this object
     */
    #[Test]
    public function external(): void
    {
        $root = VfsStream::setup('root');
        $root->addChild(VfsStream::newBlock('foo'));
        assertThat(filetype(VfsStream::url('root/foo')), equals('block'));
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
        assertThat(
            filetype(VfsStream::url('root/topLevel/blockDevice')),
            equals('block'),
        );
    }

    #[Test]
    public function createWithEmptyNameThrowsException(): void
    {
        expect(static function (): void {
            VfsStream::create([
                'topLevel' => [
                    'thisIsAFile' => 'file contents',
                    '[]' => 'block contents',
                ],
            ]);
        })->throws(VfsStreamException::class);
    }
}
