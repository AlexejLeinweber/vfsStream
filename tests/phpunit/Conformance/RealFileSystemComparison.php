<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Conformance;

use Alein\VfsStream\VfsStream;
use Closure;
use PHPUnit\Framework\TestCase;

use function bin2hex;
use function chmod;
use function clearstatcache;
use function function_exists;
use function is_dir;
use function is_link;
use function is_resource;
use function mkdir;
use function posix_geteuid;
use function random_bytes;
use function restore_error_handler;
use function rmdir;
use function scandir;
use function set_error_handler;
use function sys_get_temp_dir;
use function umask;
use function unlink;

use const PHP_OS_FAMILY;

/**
 * Runs each scenario once in a directory of the real file system and once below vfs:// and expects the same
 * outcome: the scenario's return value and whether it triggered a warning or notice outside of tryOperation().
 *
 * Both runs use an umask of 0, so permissions of created files and directories are comparable.
 */
abstract class RealFileSystemComparison extends TestCase
{
    private string $realDirectory;
    private int $umask;

    protected function setUp(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('The scenarios expect the semantics of a POSIX file system.');
        }

        $this->umask = umask(0);
        $this->realDirectory = sys_get_temp_dir() . '/vfsstream-conformance-' . bin2hex(random_bytes(8));
        mkdir($this->realDirectory);
        VfsStream::setup();
    }

    protected function tearDown(): void
    {
        // setUp() skips the test before it sets the properties
        if (! isset($this->umask)) {
            return;
        }

        umask($this->umask);
        self::remove($this->realDirectory);
    }

    /** @param Closure(string): mixed $scenario receives the directory to work in, without trailing slash */
    protected function assertSameAsRealFileSystem(Closure $scenario): void
    {
        self::assertSame(
            self::outcome($scenario, $this->realDirectory),
            self::outcome($scenario, VfsStream::url('root')),
            'vfs:// behaves differently than the real file system.',
        );
    }

    /**
     * Runs an operation that may fail, so each failure is checked for its warning or notice.
     *
     * @param Closure(): mixed $operation
     *
     * @return array{mixed, bool} the result, an opened resource as true, and whether an error was triggered
     */
    protected static function tryOperation(Closure $operation): array
    {
        $triggered = false;
        set_error_handler(static function () use (&$triggered): bool {
            $triggered = true;

            return true;
        });

        try {
            $result = $operation();
        } finally {
            restore_error_handler();
        }

        return [is_resource($result) ? true : $result, $triggered];
    }

    /** Root bypasses permission checks of the real file system, which vfsStream does not. */
    protected static function skipWhenRunAsRoot(): void
    {
        if (! function_exists('posix_geteuid') || posix_geteuid() !== 0) {
            return;
        }

        self::markTestSkipped('Permissions are not checked for root.');
    }

    /**
     * @param Closure(string): mixed $scenario
     *
     * @return array{result: mixed, warned: bool}
     */
    private static function outcome(Closure $scenario, string $directory): array
    {
        clearstatcache();
        $warned = false;
        set_error_handler(static function () use (&$warned): bool {
            $warned = true;

            return true;
        });

        try {
            $result = $scenario($directory);
        } finally {
            restore_error_handler();
        }

        return ['result' => $result, 'warned' => $warned];
    }

    private static function remove(string $path): void
    {
        if (! is_dir($path) || is_link($path)) {
            unlink($path);

            return;
        }

        chmod($path, 0700);
        foreach (scandir($path) ?: [] as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            self::remove($path . '/' . $name);
        }

        rmdir($path);
    }
}
