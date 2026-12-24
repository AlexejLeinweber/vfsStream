<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

use IteratorAggregate;

/**
 * Interface for stream contents that are able to store other stream contents.
 *
 * @extends IteratorAggregate<string, Node>
 */
interface Container extends IteratorAggregate
{
    public function addChild(Node $child): void;

    public function removeChild(string $name): bool;

    public function hasChild(string $name): bool;

    public function getChild(string $name): Node|null;

    public function hasChildren(): bool;

    /** @return list<Node> */
    public function getChildren(): array;
}
