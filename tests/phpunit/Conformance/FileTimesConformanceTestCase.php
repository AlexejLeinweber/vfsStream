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
use PHPUnit\Framework\Attributes\Test;

use function array_map;
use function chmod;
use function clearstatcache;
use function fclose;
use function file_get_contents;
use function file_put_contents;
use function filectime;
use function filemtime;
use function fopen;
use function fread;
use function ftruncate;
use function mkdir;
use function rename;
use function sleep;
use function time;
use function touch;
use function unlink;

use const FILE_APPEND;

class FileTimesConformanceTestCase extends RealFileSystemComparison
{
    /** @return iterable<string, array{Closure(string): mixed}> */
    public static function scenarios(): iterable
    {
        yield 'operations that keep the modification time' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abc');
                touch($dir . '/file', 1000, 1000);
                file_get_contents($dir . '/file');
                $handle = fopen($dir . '/file', 'r');
                fread($handle, 1);
                fclose($handle);
                chmod($dir . '/file', 0600);
                clearstatcache();

                return [filemtime($dir . '/file')];
            },
        ];

        yield 'operations that update modification and change time' => [
            // one pause per run, which all checked operations share
            static function (string $dir): array {
                foreach (['written', 'truncated', 'opened', 'chmodded', 'unchanged'] as $name) {
                    file_put_contents($dir . '/' . $name, 'abc');
                }

                foreach (['created', 'removed', 'source', 'target'] as $name) {
                    mkdir($dir . '/' . $name);
                }

                touch($dir . '/removed/file');
                touch($dir . '/source/file');
                clearstatcache();
                $before = time();
                sleep(1);

                file_put_contents($dir . '/written', 'more', FILE_APPEND);
                $handle = fopen($dir . '/truncated', 'r+');
                ftruncate($handle, 1);
                fclose($handle);
                fclose(fopen($dir . '/opened', 'w'));
                chmod($dir . '/chmodded', 0600);
                touch($dir . '/created/file');
                unlink($dir . '/removed/file');
                rename($dir . '/source/file', $dir . '/target/file');
                clearstatcache();

                $changed = static fn (string $name): array => [
                    $name,
                    filemtime($dir . '/' . $name) > $before,
                    filectime($dir . '/' . $name) > $before,
                ];

                $names = ['written', 'truncated', 'opened', 'chmodded', 'unchanged'];

                return array_map($changed, [...$names, 'created', 'removed', 'source', 'target']);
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
