<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Visitor;

use Alein\VfsStream\BlockDevice;
use Alein\VfsStream\Directory;
use Alein\VfsStream\File;
use Alein\VfsStream\Node;
use InvalidArgumentException;

/**
 * Abstract base class providing an implementation for the visit() method.
 */
abstract class BaseVisitor implements Visitor
{
    /** @throws InvalidArgumentException */
    public function visit(Node $node): Visitor
    {
        if ($node instanceof BlockDevice) {
            $this->visitBlockDevice($node);
        } elseif ($node instanceof File) {
            $this->visitFile($node);
        } elseif ($node instanceof Directory) {
            if (! $node->isDot()) {
                $this->visitDirectory($node);
            }
        } else {
            throw new InvalidArgumentException(
                'Unknown content type ' . $node->getType()->name . ' for ' . $node->getName(),
            );
        }

        return $this;
    }

    public function visitBlockDevice(BlockDevice $block): Visitor
    {
        return $this->visitFile($block);
    }
}
