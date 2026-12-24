<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\Node;
use Alein\VfsStream\VfsStream;
use Iterator;
use OutOfBoundsException;

use function array_unshift;
use function current;
use function next;
use function reset;

/**
 * @internal
 *
 * @implements Iterator<string, Node>
 */
final class ContainerIterator implements Iterator
{
    /** @param  Node[] $children */
    public function __construct(protected array $children)
    {
        if (VfsStream::dotfilesEnabled()) {
            array_unshift($this->children, new DotDirectory('.'), new DotDirectory('..'));
        }

        reset($this->children);
    }

    public function rewind(): void
    {
        reset($this->children);
    }

    /** @throws OutOfBoundsException behind the last child. */
    public function current(): Node
    {
        $child = current($this->children);
        if ($child === false) {
            throw new OutOfBoundsException('The iterator is behind the last child.');
        }

        return $child;
    }

    /** @throws OutOfBoundsException behind the last child. */
    public function key(): string
    {
        return $this->current()->getName();
    }

    public function next(): void
    {
        next($this->children);
    }

    public function valid(): bool
    {
        return current($this->children) !== false;
    }
}
