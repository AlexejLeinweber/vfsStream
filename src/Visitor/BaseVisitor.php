<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Visitor;

use Alein\VfsStream\Block;
use Alein\VfsStream\Directory;
use Alein\VfsStream\File;
use Alein\VfsStream\Node;
use InvalidArgumentException;

/**
 * Abstract base class providing an implementation for the visit() method.
 *
 * @see    https://github.com/mikey179/vfsStream/issues/10
 *
 * @since  0.10.0
 */
abstract class BaseVisitor implements Visitor
{
    /**
     * visit a content and process it
     *
     * @throws InvalidArgumentException
     */
    public function visit(Node $content): Visitor
    {
        if ($content instanceof Block) {
            $this->visitBlockDevice($content);
        } elseif ($content instanceof File) {
            $this->visitFile($content);
        } elseif ($content instanceof Directory) {
            if (! $content->isDot()) {
                $this->visitDirectory($content);
            }
        } else {
            throw new InvalidArgumentException(
                'Unknown content type ' . $content->getType()->name . ' for ' . $content->getName(),
            );
        }

        return $this;
    }

    /**
     * visit a block device and process it
     */
    public function visitBlockDevice(Block $block): Visitor
    {
        return $this->visitFile($block);
    }
}
