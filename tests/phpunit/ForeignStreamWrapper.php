<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

/**
 * A stream wrapper other than vfsStream's own, to occupy its scheme.
 */
final class ForeignStreamWrapper
{
    /** @var resource|null */
    public $context;
}
