<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\VfsStream;

use function array_pop;
use function count;
use function explode;
use function implode;
use function strcasecmp;
use function strlen;
use function strrpos;
use function substr;

/**
 * Turns vfs:// URLs into the paths used to look up contents.
 *
 * @internal
 */
final class Path
{
    /** whether two names or paths name the same entry, see VfsStream::setCaseSensitive() */
    public static function equal(string $path, string $other): bool
    {
        return VfsStream::isCaseSensitive() ? $path === $other : strcasecmp($path, $other) === 0;
    }

    public static function startsWith(string $path, string $prefix): bool
    {
        return self::equal(substr($path, 0, strlen($prefix)), $prefix);
    }

    /**
     * resolves . and .. segments, e.g. from /foo/bar/. to /foo/bar
     */
    public static function resolve(string $path): string
    {
        $newPath = [];
        foreach (explode('/', $path) as $pathPart) {
            if ($pathPart === '.') {
                continue;
            }

            if ($pathPart !== '..') {
                $newPath[] = $pathPart;
            } elseif (count($newPath) > 1) {
                array_pop($newPath);
            }
        }

        return implode('/', $newPath);
    }

    /**
     * splits path into its dirname and the basename
     *
     * @return array{dirname: string, basename: string}
     */
    public static function split(string $path): array
    {
        $lastSlashPos = strrpos($path, '/');
        if ($lastSlashPos === false) {
            return ['dirname' => '', 'basename' => $path];
        }

        return [
            'dirname' => substr($path, 0, $lastSlashPos),
            'basename' => substr($path, $lastSlashPos + 1),
        ];
    }
}
