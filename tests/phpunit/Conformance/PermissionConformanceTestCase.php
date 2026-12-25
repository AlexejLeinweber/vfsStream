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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

use function array_map;
use function chgrp;
use function chmod;
use function chown;
use function clearstatcache;
use function decoct;
use function fclose;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function filegroup;
use function fileowner;
use function fileperms;
use function fopen;
use function fread;
use function ftruncate;
use function fwrite;
use function is_dir;
use function mkdir;
use function opendir;
use function rename;
use function rmdir;
use function scandir;
use function touch;
use function unlink;

/**
 * Scenarios restore permissions they took away before they return, so their results can still be read.
 */
#[Group('permissions')]
class PermissionConformanceTestCase extends RealFileSystemComparison
{
    protected function setUp(): void
    {
        parent::setUp();

        self::skipWhenRunAsRoot();
    }

    /** @return iterable<string, array{Closure(string): mixed}> */
    public static function scenarios(): iterable
    {
        yield 'permissions of created files and directories' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'x');
                touch($dir . '/touched');
                fclose(fopen($dir . '/opened', 'w'));
                mkdir($dir . '/dir');
                mkdir($dir . '/restricted', 0750);
                mkdir($dir . '/a/b', 0700, true);

                return array_map(
                    static fn (string $name): string => decoct(fileperms($dir . '/' . $name) & 07777),
                    ['file', 'touched', 'opened', 'dir', 'restricted', 'a', 'a/b'],
                );
            },
        ];

        yield 'changing permissions' => [
            static function (string $dir): array {
                touch($dir . '/file');
                $result = [chmod($dir . '/file', 0640)];
                clearstatcache();
                $result[] = decoct(fileperms($dir . '/file') & 07777);
                $result[] = self::tryOperation(static fn () => chmod($dir . '/missing', 0640));

                return $result;
            },
        ];

        yield 'changing permissions, owner and group in a read-only directory' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');
                touch($dir . '/dir/file');
                chmod($dir . '/dir', 0555);
                $result = [
                    chmod($dir . '/dir/file', 0600),
                    chown($dir . '/dir/file', fileowner($dir . '/dir/file')),
                    chgrp($dir . '/dir/file', filegroup($dir . '/dir/file')),
                ];
                chmod($dir . '/dir', 0755);
                clearstatcache();
                $result[] = decoct(fileperms($dir . '/dir/file') & 07777);

                return $result;
            },
        ];

        yield 'opening a file depends on its permissions and the mode' => [
            static function (string $dir): array {
                $result = [];
                foreach ([0400, 0200, 0600, 0000] as $permissions) {
                    foreach (['r', 'r+', 'w', 'w+', 'a', 'a+', 'c', 'c+', 'x'] as $mode) {
                        file_put_contents($dir . '/file', 'abc');
                        chmod($dir . '/file', $permissions);
                        [$opened, $warned] = self::tryOperation(static fn () => fopen($dir . '/file', $mode));
                        chmod($dir . '/file', 0600);
                        $result[] = decoct($permissions) . ' ' . $mode . ': ' . ($opened ? 'opened' : 'denied')
                            . ($warned ? ' with warning' : '') . ', ' . file_get_contents($dir . '/file');
                        unlink($dir . '/file');
                    }
                }

                return $result;
            },
        ];

        yield 'an open handle keeps its access when permissions are revoked' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abcdef');
                $handle = fopen($dir . '/file', 'r+');
                chmod($dir . '/file', 0000);
                $result = [fread($handle, 2), fwrite($handle, 'XY'), ftruncate($handle, 5)];
                fclose($handle);
                chmod($dir . '/file', 0600);
                $result[] = file_get_contents($dir . '/file');

                return $result;
            },
        ];

        yield 'reading and writing files without permission' => [
            static function (string $dir): array {
                file_put_contents($dir . '/unreadable', 'secret');
                chmod($dir . '/unreadable', 0200);
                file_put_contents($dir . '/unwritable', 'fixed');
                chmod($dir . '/unwritable', 0400);

                return [
                    self::tryOperation(static fn () => file_get_contents($dir . '/unreadable')),
                    self::tryOperation(static fn () => file_put_contents($dir . '/unwritable', 'changed')),
                    file_get_contents($dir . '/unwritable'),
                    file_put_contents($dir . '/unreadable', 'changed'),
                ];
            },
        ];

        yield 'changing entries of a non-writable directory' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');
                touch($dir . '/dir/file');
                mkdir($dir . '/dir/sub');
                touch($dir . '/outside');
                chmod($dir . '/dir', 0555);
                $result = [
                    self::tryOperation(static fn () => file_put_contents($dir . '/dir/new', 'x')),
                    self::tryOperation(static fn () => touch($dir . '/dir/touched')),
                    self::tryOperation(static fn () => mkdir($dir . '/dir/made')),
                    self::tryOperation(static fn () => unlink($dir . '/dir/file')),
                    self::tryOperation(static fn () => rmdir($dir . '/dir/sub')),
                    self::tryOperation(static fn () => rename($dir . '/outside', $dir . '/dir/moved')),
                    self::tryOperation(static fn () => rename($dir . '/dir/file', $dir . '/moved')),
                    file_put_contents($dir . '/dir/file', 'existing file stays writable'),
                    scandir($dir . '/dir'),
                ];
                chmod($dir . '/dir', 0755);

                return $result;
            },
        ];

        yield 'unlinking a read-only file from a writable directory' => [
            static function (string $dir): array {
                touch($dir . '/file');
                chmod($dir . '/file', 0444);

                return [unlink($dir . '/file'), file_exists($dir . '/file')];
            },
        ];

        yield 'entries of a directory without execute permission' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');
                mkdir($dir . '/dir/sub');
                file_put_contents($dir . '/dir/file', 'content');
                touch($dir . '/outside');
                chmod($dir . '/dir', 0600);
                $result = [
                    scandir($dir . '/dir'),
                    is_dir($dir . '/dir'),
                    file_exists($dir . '/dir/file'),
                    self::tryOperation(static fn () => file_get_contents($dir . '/dir/file')),
                    self::tryOperation(static fn () => file_put_contents($dir . '/dir/new', 'x')),
                    self::tryOperation(static fn () => unlink($dir . '/dir/file')),
                    self::tryOperation(static fn () => mkdir($dir . '/dir/made')),
                    self::tryOperation(static fn () => rmdir($dir . '/dir/sub')),
                    self::tryOperation(static fn () => rename($dir . '/outside', $dir . '/dir/moved')),
                    self::tryOperation(static fn () => rename($dir . '/dir/file', $dir . '/moved')),
                    self::tryOperation(static fn () => chmod($dir . '/dir/file', 0600)),
                ];
                chmod($dir . '/dir', 0300);
                $result[] = self::tryOperation(static fn () => scandir($dir . '/dir'));
                $result[] = file_get_contents($dir . '/dir/file');
                $result[] = file_put_contents($dir . '/dir/new', 'x');
                $result[] = unlink($dir . '/dir/new');
                chmod($dir . '/dir', 0700);

                return $result;
            },
        ];

        yield 'listing a directory without read permission' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');
                touch($dir . '/dir/file');
                chmod($dir . '/dir', 0300);
                $result = [
                    self::tryOperation(static fn () => opendir($dir . '/dir')),
                    self::tryOperation(static fn () => scandir($dir . '/dir')),
                    file_exists($dir . '/dir/file'),
                ];
                chmod($dir . '/dir', 0700);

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
