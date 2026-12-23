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
use Alein\VfsStream\Node;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function is_string;

/**
 * Test for Alein\VfsStream\ContainerIterator.
 */
class ContainerIteratorTestCase extends TestCase
{
    /**
     * instance to test
     */
    private Directory $dir;
    /**
     * child one
     */
    private Node $child1;
    /**
     * child two
     */
    private Node $child2;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->dir = new Directory('foo');
        $this->child1 = self::createStub(Node::class);
        $this->child1->method('getName')->willReturn('bar');

        $this->dir->addChild($this->child1);
        $this->child2 = self::createStub(Node::class);
        $this->child2->method('getName')->willReturn('baz');
        $this->dir->addChild($this->child2);
    }

    /**
     * clean up test environment
     */
    protected function tearDown(): void
    {
        VfsStream::enableDotfiles();
    }

    /** @return string[][] */
    public static function provideSwitchWithExpectations(): array
    {
        return [
            [[VfsStream::class, 'disableDotfiles'], []],
            [[VfsStream::class, 'enableDotfiles'], ['.', '..']],
        ];
    }

    private function nameOf(string|Node $dir): string
    {
        if (is_string($dir)) {
            return $dir;
        }

        return $dir->getName();
    }

    /** @param  mixed[] $dirs */
    #[Test]
    #[DataProvider('provideSwitchWithExpectations')]
    public function iteration(callable $switchDotFiles, array $dirs): void
    {
        $dirs[] = $this->child1;
        $dirs[] = $this->child2;
        $switchDotFiles();
        $dirIterator = $this->dir->getIterator();
        foreach ($dirs as $dir) {
            self::assertSame($this->nameOf($dir), $dirIterator->key());
            self::assertTrue($dirIterator->valid());
            if (! is_string($dir)) {
                self::assertSame($dir, $dirIterator->current());
            }

            $dirIterator->next();
        }

        self::assertFalse($dirIterator->valid());
        self::assertNull($dirIterator->key());
        self::assertNull($dirIterator->current());
    }
}
