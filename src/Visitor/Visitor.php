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

interface Visitor
{
    public function visit(Node $node): self;

    public function visitFile(File $file): self;

    public function visitDirectory(Directory $directory): self;

    public function visitBlockDevice(BlockDevice $block): self;
}
