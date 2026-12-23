<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

use Iterator;

use function array_unshift;
use function current;
use function next;
use function reset;

/** @implements Iterator<string, Node> */
final class ContainerIterator implements Iterator
{
    /** @param  Node[] $children */
    public function __construct(protected array $children)
    {
        if (VfsStream::useDotfiles()) {
            array_unshift($this->children, new DotDirectory('.'), new DotDirectory('..'));
        }

        reset($this->children);
    }

    public function rewind(): void
    {
        reset($this->children);
    }

    public function current(): Node|null
    {
        $child = current($this->children);
        if ($child === false) {
            return null;
        }

        return $child;
    }

    public function key(): string|null
    {
        $child = current($this->children);
        if ($child === false) {
            return null;
        }

        return $child->getName();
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
