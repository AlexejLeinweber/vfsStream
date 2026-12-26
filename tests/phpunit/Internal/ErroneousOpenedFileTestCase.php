<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Internal;

use Alein\VfsStream\File;
use Alein\VfsStream\VfsStream;

/**
 * An ErroneousFile without error messages behaves like any other file.
 */
class ErroneousOpenedFileTestCase extends OpenedFileTestCase
{
    protected function newFile(): File
    {
        return VfsStream::newErroneousFile('foo', []);
    }
}
