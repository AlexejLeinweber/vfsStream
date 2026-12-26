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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

use function bin2hex;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function random_bytes;
use function rename;
use function rmdir;
use function scandir;
use function strtoupper;
use function sys_get_temp_dir;
use function touch;
use function unlink;

/**
 * Runs the scenarios with the case sensitivity of the real temporary directory: case-insensitive on macOS and
 * Windows by default, case-sensitive on Linux.
 */
class CaseSensitivityConformanceTestCase extends RealFileSystemComparison
{
    protected function setUp(): void
    {
        parent::setUp();

        $probe = 'vfsstream-case-' . bin2hex(random_bytes(8));
        touch(sys_get_temp_dir() . '/' . $probe);
        $caseSensitive = ! file_exists(sys_get_temp_dir() . '/' . strtoupper($probe));
        unlink(sys_get_temp_dir() . '/' . $probe);

        VfsStream::setCaseSensitive($caseSensitive);
    }

    /** @return iterable<string, array{Closure(string): mixed}> */
    public static function scenarios(): iterable
    {
        yield 'looking up a path in another case' => [
            static function (string $dir): array {
                mkdir($dir . '/Dir');
                file_put_contents($dir . '/Dir/File.txt', 'content');

                return [
                    file_exists($dir . '/dir/file.txt'),
                    is_dir($dir . '/DIR'),
                    self::tryOperation(static fn (): string|false => file_get_contents($dir . '/DIR/FILE.TXT')),
                ];
            },
        ];

        yield 'writing to a file in another case' => [
            static function (string $dir): array {
                file_put_contents($dir . '/readme.md', 'first');
                file_put_contents($dir . '/README.md', 'second');

                return [scandir($dir), file_get_contents($dir . '/readme.md')];
            },
        ];

        yield 'creating a directory in another case' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');

                return [self::tryOperation(static fn (): bool => mkdir($dir . '/DIR')), scandir($dir)];
            },
        ];

        yield 'renaming to another case' => [
            static function (string $dir): array {
                file_put_contents($dir . '/readme.md', 'content');
                mkdir($dir . '/dir');
                file_put_contents($dir . '/dir/file.txt', 'nested');

                return [
                    rename($dir . '/readme.md', $dir . '/README.md'),
                    rename($dir . '/dir', $dir . '/Dir'),
                    scandir($dir),
                    scandir($dir . '/Dir'),
                ];
            },
        ];

        yield 'renaming into the own subtree in another case' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');

                return [
                    self::tryOperation(static fn (): bool => rename($dir . '/dir', $dir . '/DIR/sub')),
                    scandir($dir),
                ];
            },
        ];

        yield 'removing in another case' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file.txt', 'content');
                mkdir($dir . '/dir');

                return [
                    self::tryOperation(static fn (): bool => unlink($dir . '/FILE.TXT')),
                    self::tryOperation(static fn (): bool => rmdir($dir . '/DIR')),
                    scandir($dir),
                ];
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
