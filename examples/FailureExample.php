<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Examples;

use function file_put_contents;

/**
 * Reports whether writing its file succeeded.
 */
class FailureExample
{
    public function __construct(private readonly string $filename)
    {
    }

    public function writeData(string $data): string
    {
        if (@file_put_contents($this->filename, $data) === false) {
            return 'could not write data';
        }

        return 'ok';
    }
}
