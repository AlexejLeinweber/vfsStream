<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

/** @api */
final class BlockDevice extends File
{
    public function __construct(string $name, int|null $permissions = null)
    {
        if ($name === '') {
            throw new VfsStreamException('Name of block device was empty');
        }

        parent::__construct($name, $permissions);
    }

    public function getType(): ContentType
    {
        return ContentType::Block;
    }
}
