<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use function chmod;
use function is_dir;
use function is_file;
use function rmdir;
use function scandir;
use function unlink;

use const DIRECTORY_SEPARATOR;
use const PHP_OS_FAMILY;

/** Helpers for tests that work in the real file system. */
trait TemporaryFiles
{
    private static function remove(string $path): void
    {
        if (is_file($path)) {
            unlink($path);

            return;
        }

        if (! is_dir($path)) {
            return;
        }

        chmod($path, 0700);
        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            self::remove($path . DIRECTORY_SEPARATOR . $entry);
        }

        rmdir($path);
    }

    private function skipOnWindows(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return;
        }

        self::markTestSkipped('Windows does not support Unix permissions.');
    }
}
