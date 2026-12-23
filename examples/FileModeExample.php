<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Examples;

use function file_exists;
use function mkdir;

use const DIRECTORY_SEPARATOR;

/**
 * Creates a working directory named after its id with the given file mode.
 */
class FileModeExample
{
    public function __construct(private readonly string $id, private readonly int $fileMode = 0700)
    {
    }

    public function setDirectory(string $directory): void
    {
        $path = $directory . DIRECTORY_SEPARATOR . $this->id;
        if (file_exists($path)) {
            return;
        }

        mkdir($path, $this->fileMode, true);
    }
}
