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
use function mkdir;

/**
 * Creates the directories and files of a new project.
 */
class ScaffoldExample
{
    public function __construct(private readonly string $name)
    {
    }

    public function createIn(string $directory): void
    {
        $project = $directory . '/' . $this->name;
        mkdir($project . '/src', 0755, true);
        mkdir($project . '/tests');
        file_put_contents($project . '/README.md', '# ' . $this->name . "\n");
    }
}
