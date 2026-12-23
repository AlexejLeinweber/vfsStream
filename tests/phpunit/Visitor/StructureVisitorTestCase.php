<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Visitor;

use Alein\VfsStream\VfsStream;
use Alein\VfsStream\Visitor\StructureVisitor;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Test for Alein\VfsStream\Visitor\StructureVisitor.
 */
class StructureVisitorTestCase extends TestCase
{
    private StructureVisitor $structureVisitor;

    protected function setUp(): void
    {
        $this->structureVisitor = new StructureVisitor();
    }

    #[Test]
    public function visitFileCreatesStructureForFile(): void
    {
        self::assertSame(
            ['foo.txt' => 'test'],
            $this->structureVisitor->visitFile(
                VfsStream::newFile('foo.txt')->withContent('test'),
            )->getStructure(),
        );
    }

    #[Test]
    public function visitFileCreatesStructureForBlock(): void
    {
        self::assertSame(
            ['[foo]' => 'test'],
            $this->structureVisitor->visitBlockDevice(
                VfsStream::newBlock('foo')->withContent('test'),
            )->getStructure(),
        );
    }

    #[Test]
    public function visitDirectoryCreatesStructureForDirectory(): void
    {
        self::assertSame(
            ['baz' => []],
            $this->structureVisitor->visitDirectory(
                VfsStream::newDirectory('baz'),
            )->getStructure(),
        );
    }

    #[Test]
    public function visitRecursiveDirectoryStructure(): void
    {
        $structure = [
            'root' => [
                'test' => [
                    'foo' => ['test.txt' => 'hello'],
                    'baz.txt' => 'world',
                ],
                'foo.txt' => '',
            ],
        ];
        $root = VfsStream::setup('root', null, $structure['root']);
        self::assertSame($structure, $this->structureVisitor->visitDirectory($root)->getStructure());
    }
}
