<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

/**
 * Type of a stream content; the value is the file type part of a stat mode.
 */
enum ContentType: int
{
    case File = 0100000;
    case Directory = 0040000;
    case Block = 0060000;
}
