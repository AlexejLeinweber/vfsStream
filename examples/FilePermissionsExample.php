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
use function serialize;

/**
 * Writes a configuration to a file.
 */
class FilePermissionsExample
{
    /** @param array<string, mixed> $config */
    public function writeConfig(array $config, string $configFile): bool
    {
        return @file_put_contents($configFile, serialize($config)) !== false;
    }
}
