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
 * Mode a file is opened with, without the t, b and + modifiers.
 */
enum OpenMode: string
{
    /** open file for reading */
    case Read = 'r';

    /** truncate file */
    case Truncate = 'w';

    /** set file pointer to end, append new data */
    case Append = 'a';

    /** set file pointer to start, overwrite existing data; fail if the file exists */
    case Write = 'x';

    /** set file pointer to start, overwrite existing data; create the file if it does not exist */
    case WriteNew = 'c';
}
