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
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\assertThat;
use function bovigo\assert\predicate\equals;

/**
 * Test for Alein\VfsStream\Visitor\StructureVisitor.
 *
 * @see    https://github.com/mikey179/vfsStream/issues/10
 *
 * @since  0.10.0
 * @group  issue_10
 */
#[Group('issue_10')]
class StructureVisitorTestCase extends TestCase
{
    private StructureVisitor $structureVisitor;

    protected function setUp(): void
    {
        $this->structureVisitor = new StructureVisitor();
    }

    /** @test */
    #[Test]
    public function visitFileCreatesStructureForFile(): void
    {
        assertThat(
            $this->structureVisitor->visitFile(
                VfsStream::newFile('foo.txt')->withContent('test'),
            )->getStructure(),
            equals(['foo.txt' => 'test']),
        );
    }

    /** @test */
    #[Test]
    public function visitFileCreatesStructureForBlock(): void
    {
        assertThat(
            $this->structureVisitor->visitBlockDevice(
                VfsStream::newBlock('foo')->withContent('test'),
            )->getStructure(),
            equals(['[foo]' => 'test']),
        );
    }

    /** @test */
    #[Test]
    public function visitDirectoryCreatesStructureForDirectory(): void
    {
        assertThat(
            $this->structureVisitor->visitDirectory(
                VfsStream::newDirectory('baz'),
            )->getStructure(),
            equals(['baz' => []]),
        );
    }

    /** @test */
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
        assertThat(
            $this->structureVisitor->visitDirectory($root)->getStructure(),
            equals($structure),
        );
    }
}
