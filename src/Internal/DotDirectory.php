<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\Directory;
use Alein\VfsStream\Node;
use ArrayIterator;
use Iterator;

/** @internal */
final class DotDirectory extends Directory
{
    /** @return Iterator<string, Node> */
    public function getIterator(): Iterator
    {
        return new ArrayIterator([]);
    }

    public function isDot(): bool
    {
        return true;
    }
}
