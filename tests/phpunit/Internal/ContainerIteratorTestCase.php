<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Internal;

use Alein\VfsStream\Directory;
use Alein\VfsStream\Node;
use Alein\VfsStream\VfsStream;
use Iterator;
use OutOfBoundsException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function is_string;

class ContainerIteratorTestCase extends TestCase
{
    private Directory $dir;
    private Node $child1;
    private Node $child2;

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
    }

    #[Test]
    public function currentFailsBehindLastChild(): void
    {
        $dirIterator = $this->exhaustedIterator();

        $this->expectException(OutOfBoundsException::class);

        $dirIterator->current();
    }

    #[Test]
    public function keyFailsBehindLastChild(): void
    {
        $dirIterator = $this->exhaustedIterator();

        $this->expectException(OutOfBoundsException::class);

        $dirIterator->key();
    }

    /** @return Iterator<string, Node> */
    private function exhaustedIterator(): Iterator
    {
        $dirIterator = $this->dir->getIterator();
        while ($dirIterator->valid()) {
            $dirIterator->next();
        }

        return $dirIterator;
    }
}
