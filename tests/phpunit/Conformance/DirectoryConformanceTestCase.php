<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Conformance;

use Closure;
use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function chmod;
use function clearstatcache;
use function closedir;
use function decoct;
use function fclose;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function fileatime;
use function filemtime;
use function fileperms;
use function filesize;
use function filetype;
use function fopen;
use function ftruncate;
use function is_dir;
use function is_file;
use function is_link;
use function mkdir;
use function opendir;
use function readdir;
use function rename;
use function rewinddir;
use function rmdir;
use function scandir;
use function sort;
use function stat;
use function strlen;
use function substr;
use function touch;
use function unlink;

use const SCANDIR_SORT_DESCENDING;

class DirectoryConformanceTestCase extends RealFileSystemComparison
{
    /** @return iterable<string, array{Closure(string): mixed}> */
    public static function scenarios(): iterable
    {
        yield 'creating directories' => [
            static function (string $dir): array {
                return [
                    mkdir($dir . '/dir'),
                    self::tryOperation(static fn () => mkdir($dir . '/dir')),
                    self::tryOperation(static fn () => mkdir($dir . '/a/b')),
                    is_dir($dir . '/a'),
                    mkdir($dir . '/a/b/c', 0777, true),
                    is_dir($dir . '/a/b/c'),
                    mkdir($dir . '/trailing/'),
                    is_dir($dir . '/trailing'),
                ];
            },
        ];

        yield 'creating a directory below a file' => [
            static function (string $dir): array {
                touch($dir . '/file');

                return [
                    self::tryOperation(static fn () => mkdir($dir . '/file/sub')),
                    self::tryOperation(static fn () => mkdir($dir . '/file/a/b', 0777, true)),
                ];
            },
        ];

        yield 'removing directories' => [
            static function (string $dir): array {
                mkdir($dir . '/empty');
                mkdir($dir . '/full');
                touch($dir . '/full/file');
                touch($dir . '/file');

                return [
                    rmdir($dir . '/empty'),
                    is_dir($dir . '/empty'),
                    self::tryOperation(static fn () => rmdir($dir . '/full')),
                    is_dir($dir . '/full'),
                    self::tryOperation(static fn () => rmdir($dir . '/file')),
                    self::tryOperation(static fn () => rmdir($dir . '/missing')),
                ];
            },
        ];

        yield 'unlinking' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');
                touch($dir . '/file');

                return [
                    self::tryOperation(static fn () => unlink($dir . '/dir')),
                    is_dir($dir . '/dir'),
                    unlink($dir . '/file'),
                    file_exists($dir . '/file'),
                    self::tryOperation(static fn () => unlink($dir . '/missing')),
                ];
            },
        ];

        yield 'renaming a file onto a file replaces it' => [
            static function (string $dir): array {
                file_put_contents($dir . '/a', 'A');
                file_put_contents($dir . '/b', 'B');

                return [rename($dir . '/a', $dir . '/b'), file_exists($dir . '/a'), file_get_contents($dir . '/b')];
            },
        ];

        yield 'renaming a directory onto an empty directory replaces it' => [
            static function (string $dir): array {
                mkdir($dir . '/source');
                touch($dir . '/source/file');
                mkdir($dir . '/target');

                return [
                    rename($dir . '/source', $dir . '/target'),
                    is_dir($dir . '/source'),
                    is_file($dir . '/target/file'),
                ];
            },
        ];

        yield 'renaming onto a node it can not replace' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');
                mkdir($dir . '/full');
                touch($dir . '/full/keep');
                touch($dir . '/file');

                return [
                    self::tryOperation(static fn () => rename($dir . '/dir', $dir . '/file')),
                    self::tryOperation(static fn () => rename($dir . '/file', $dir . '/dir')),
                    self::tryOperation(static fn () => rename($dir . '/dir', $dir . '/full')),
                    is_dir($dir . '/dir'),
                    is_file($dir . '/file'),
                    is_file($dir . '/full/keep'),
                ];
            },
        ];

        yield 'renaming onto itself' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');
                touch($dir . '/dir/file');

                return [
                    rename($dir . '/dir', $dir . '/dir'),
                    rename($dir . '/dir/file', $dir . '/dir/file'),
                    is_file($dir . '/dir/file'),
                ];
            },
        ];

        yield 'renaming a directory into its own subtree' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');
                mkdir($dir . '/dir/sub');

                return [
                    self::tryOperation(static fn () => rename($dir . '/dir', $dir . '/dir/sub/moved')),
                    is_dir($dir . '/dir/sub'),
                ];
            },
        ];

        yield 'renaming moves the subtree' => [
            static function (string $dir): array {
                mkdir($dir . '/a/b', 0777, true);
                file_put_contents($dir . '/a/b/file', 'x');
                mkdir($dir . '/target');

                return [
                    rename($dir . '/a', $dir . '/target/moved'),
                    file_get_contents($dir . '/target/moved/b/file'),
                    file_exists($dir . '/a'),
                ];
            },
        ];

        yield 'renaming missing nodes or into missing directories' => [
            static function (string $dir): array {
                touch($dir . '/file');

                return [
                    self::tryOperation(static fn () => rename($dir . '/missing', $dir . '/new')),
                    self::tryOperation(static fn () => rename($dir . '/file', $dir . '/missing/file')),
                    self::tryOperation(static fn () => rename($dir . '/file', $dir . '/file/inside')),
                    is_file($dir . '/file'),
                ];
            },
        ];

        yield 'listing a directory' => [
            static function (string $dir): array {
                foreach (['b', 'a', '10', '2', '.hidden'] as $name) {
                    touch($dir . '/' . $name);
                }

                mkdir($dir . '/sub');
                touch($dir . '/sub/file');
                $result = [scandir($dir), scandir($dir, SCANDIR_SORT_DESCENDING)];
                unlink($dir . '/a');
                $result[] = scandir($dir);
                $result[] = self::tryOperation(static fn () => scandir($dir . '/b'));
                $result[] = self::tryOperation(static fn () => scandir($dir . '/missing'));

                return $result;
            },
        ];

        yield 'iterating recursively' => [
            static function (string $dir): array {
                mkdir($dir . '/a/b', 0777, true);
                touch($dir . '/a/b/file');
                touch($dir . '/a/other');
                $paths = [];
                foreach (
                    new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
                        RecursiveIteratorIterator::SELF_FIRST,
                    ) as $path => $info
                ) {
                    $paths[] = substr($path, strlen($dir)) . ($info->isDir() ? '/' : '');
                }

                sort($paths);

                return $paths;
            },
        ];

        yield 'reading a directory handle' => [
            static function (string $dir): array {
                touch($dir . '/file');
                $handle = opendir($dir);
                $names = [];
                while (($name = readdir($handle)) !== false) {
                    $names[] = $name;
                }

                rewinddir($handle);
                $names[] = readdir($handle) !== false;
                closedir($handle);
                sort($names);

                return [
                    $names,
                    self::tryOperation(static fn () => opendir($dir . '/file')),
                    self::tryOperation(static fn () => opendir($dir . '/missing')),
                ];
            },
        ];

        yield 'repeated slashes' => [
            static function (string $dir): array {
                mkdir($dir . '/sub');
                touch($dir . '/sub/file');

                return [is_dir($dir . '//sub'), file_exists($dir . '///sub///file')];
            },
        ];

        yield 'a trailing slash or dot requires a directory' => [
            static function (string $dir): array {
                mkdir($dir . '/sub');
                touch($dir . '/sub/file');
                touch($dir . '/file');

                return [
                    is_dir($dir . '/sub/'),
                    is_dir($dir . '/sub/.'),
                    scandir($dir . '/sub/.'),
                    is_file($dir . '/sub/file/'),
                    file_exists($dir . '/sub/file/.'),
                    self::tryOperation(static fn () => fopen($dir . '/file/', 'r')),
                    self::tryOperation(static fn () => file_put_contents($dir . '/new/', 'x')),
                    file_exists($dir . '/new'),
                    self::tryOperation(static fn () => unlink($dir . '/file/')),
                    self::tryOperation(static fn () => touch($dir . '/file/')),
                    self::tryOperation(static fn () => rename($dir . '/file', $dir . '/moved/')),
                    is_file($dir . '/file'),
                    rename($dir . '/sub/', $dir . '/renamed/'),
                    mkdir($dir . '/made/'),
                    rmdir($dir . '/made/'),
                ];
            },
        ];

        yield 'names with spaces and special characters' => [
            static function (string $dir): array {
                file_put_contents($dir . '/name ', 'trailing space');
                file_put_contents($dir . '/a b+c#d', 'special');

                return [
                    file_get_contents($dir . '/name '),
                    file_exists($dir . '/name'),
                    file_get_contents($dir . '/a b+c#d'),
                    scandir($dir),
                ];
            },
        ];

        yield 'dot segments' => [
            static function (string $dir): array {
                mkdir($dir . '/a');
                touch($dir . '/a/file');
                touch($dir . '/top');

                return [
                    file_exists($dir . '/a/../top'),
                    file_exists($dir . '/a/./file'),
                    file_exists($dir . '/a/../a/file'),
                    is_dir($dir . '/a/..'),
                    file_exists($dir . '/a/file/..'),
                    file_exists($dir . '/missing/..'),
                    file_exists($dir . '/missing/../top'),
                    self::tryOperation(static fn () => file_put_contents($dir . '/top/../new', 'x')),
                    self::tryOperation(static fn () => touch($dir . '/top/../touched')),
                    self::tryOperation(static fn () => mkdir($dir . '/missing/../made')),
                    mkdir($dir . '/missing/../made', 0777, true),
                    is_dir($dir . '/made'),
                    is_dir($dir . '/missing'),
                ];
            },
        ];

        yield 'touching' => [
            static function (string $dir): array {
                $result = [touch($dir . '/file', 1000, 2000)];
                clearstatcache();
                $result[] = filemtime($dir . '/file');
                $result[] = fileatime($dir . '/file');
                $result[] = touch($dir . '/file', 3000);
                clearstatcache();
                $result[] = filemtime($dir . '/file');
                $result[] = fileatime($dir . '/file');
                $result[] = self::tryOperation(static fn () => touch($dir . '/missing/file'));

                return $result;
            },
        ];

        yield 'types of nodes' => [
            static function (string $dir): array {
                touch($dir . '/file');
                mkdir($dir . '/dir');

                return [
                    filetype($dir . '/file'),
                    filetype($dir . '/dir'),
                    is_file($dir . '/dir'),
                    is_dir($dir . '/file'),
                    is_link($dir . '/file'),
                    stat($dir . '/file')['nlink'],
                    decoct(stat($dir . '/file')['mode'] & 0170000),
                    decoct(stat($dir . '/dir')['mode'] & 0170000),
                    self::tryOperation(static fn () => filetype($dir . '/missing')),
                    self::tryOperation(static fn () => stat($dir . '/missing')),
                ];
            },
        ];

        yield 'sizes' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abc');
                touch($dir . '/empty');

                return [
                    filesize($dir . '/file'),
                    filesize($dir . '/empty'),
                    self::tryOperation(static fn () => filesize($dir . '/missing')),
                ];
            },
        ];

        yield 'stat cache after changes through the file functions' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abc');
                $result = [filemtime($dir . '/file') > 0];
                touch($dir . '/file', 1000);
                $result[] = filemtime($dir . '/file');
                filesize($dir . '/file');
                file_put_contents($dir . '/file', 'abcdef');
                $result[] = filesize($dir . '/file');
                $handle = fopen($dir . '/file', 'r+');
                ftruncate($handle, 1);
                fclose($handle);
                $result[] = filesize($dir . '/file');
                fileperms($dir . '/file');
                chmod($dir . '/file', 0600);
                $result[] = decoct(fileperms($dir . '/file') & 0777);
                file_exists($dir . '/new');
                touch($dir . '/new');
                $result[] = file_exists($dir . '/new');
                unlink($dir . '/new');
                $result[] = file_exists($dir . '/new');

                return $result;
            },
        ];
    }

    /** @param Closure(string): mixed $scenario */
    #[Test]
    #[DataProvider('scenarios')]
    public function behavesLikeRealFileSystem(Closure $scenario): void
    {
        $this->assertSameAsRealFileSystem($scenario);
    }
}
