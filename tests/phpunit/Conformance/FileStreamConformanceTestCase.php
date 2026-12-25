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
use SplFileObject;

use function bin2hex;
use function clearstatcache;
use function copy;
use function fclose;
use function feof;
use function fgetc;
use function fgets;
use function file;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function filesize;
use function flock;
use function fopen;
use function fread;
use function fscanf;
use function fseek;
use function fstat;
use function ftell;
use function ftruncate;
use function fwrite;
use function implode;
use function md5;
use function md5_file;
use function mkdir;
use function range;
use function rewind;
use function str_repeat;
use function stream_get_contents;
use function stream_get_line;
use function strlen;
use function touch;
use function unlink;

use const FILE_APPEND;
use const LOCK_EX;
use const LOCK_NB;
use const LOCK_SH;
use const LOCK_UN;
use const SEEK_CUR;
use const SEEK_END;

class FileStreamConformanceTestCase extends RealFileSystemComparison
{
    /** @return iterable<string, array{Closure(string): mixed}> */
    public static function scenarios(): iterable
    {
        yield 'reading in chunks until the end' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abcdefghij');
                $handle = fopen($dir . '/file', 'r');
                $chunks = [];
                while (! feof($handle)) {
                    $chunks[] = fread($handle, 3);
                }

                return $chunks;
            },
        ];

        yield 'end of file is reported after a read found no more data' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abc');
                $handle = fopen($dir . '/file', 'r');
                $result = [feof($handle), fread($handle, 3), feof($handle), fread($handle, 1), feof($handle)];
                rewind($handle);
                $result[] = feof($handle);
                fseek($handle, 0, SEEK_END);
                $result[] = feof($handle);

                return $result;
            },
        ];

        yield 'end of an empty file' => [
            static function (string $dir): array {
                touch($dir . '/file');
                $handle = fopen($dir . '/file', 'r');

                return [feof($handle), fread($handle, 1), feof($handle)];
            },
        ];

        yield 'reading lines' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', "a\nb\nc");
                $handle = fopen($dir . '/file', 'r');
                $lines = [];
                while (($line = fgets($handle)) !== false) {
                    $lines[] = $line;
                }

                return [$lines, feof($handle), file($dir . '/file')];
            },
        ];

        yield 'iterating with SplFileObject' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', "a\nb\n");
                $lines = [];
                foreach (new SplFileObject($dir . '/file') as $line) {
                    $lines[] = $line;
                }

                return $lines;
            },
        ];

        yield 'seeking' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abcdef');
                $handle = fopen($dir . '/file', 'r');

                return [
                    fseek($handle, -2, SEEK_END),
                    fread($handle, 5),
                    fseek($handle, -100, SEEK_CUR),
                    ftell($handle),
                    fseek($handle, 100),
                    fread($handle, 1),
                    ftell($handle),
                    feof($handle),
                ];
            },
        ];

        yield 'reading helpers' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', "12 abc\nline2");
                $handle = fopen($dir . '/file', 'r');
                $result = [fgetc($handle), stream_get_contents($handle, 3, 3), ftell($handle)];
                rewind($handle);
                $result[] = fscanf($handle, '%d %s');
                $result[] = stream_get_line($handle, 100, "\n");

                return $result;
            },
        ];

        yield 'reading a large file' => [
            static function (string $dir): array {
                $data = str_repeat(implode('', range('a', 'z')), 3000);
                file_put_contents($dir . '/file', $data);
                $handle = fopen($dir . '/file', 'r');
                $read = '';
                while (! feof($handle)) {
                    $read .= fread($handle, 4096);
                }

                return [strlen($read), $read === $data, md5_file($dir . '/file') === md5($data)];
            },
        ];

        yield 'writing, seeking and reading through one handle' => [
            static function (string $dir): array {
                $handle = fopen($dir . '/file', 'w+');
                fwrite($handle, 'hello world');
                fseek($handle, 6);
                $result = [fread($handle, 5)];
                fseek($handle, 0);
                fwrite($handle, 'J');
                fseek($handle, 0);
                $result[] = fread($handle, 100);

                return $result;
            },
        ];

        yield 'writing after reading without seeking' => [
            static function (string $dir): string {
                file_put_contents($dir . '/file', 'abcdef');
                $handle = fopen($dir . '/file', 'r+');
                fread($handle, 2);
                fwrite($handle, 'XY');
                fclose($handle);

                return file_get_contents($dir . '/file');
            },
        ];

        yield 'mode w truncates' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abc');
                $handle = fopen($dir . '/file', 'w');
                $result = [file_get_contents($dir . '/file')];
                fwrite($handle, 'd');
                fclose($handle);
                $result[] = file_get_contents($dir . '/file');

                return $result;
            },
        ];

        yield 'mode c keeps content and writes from the start' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abc');
                $handle = fopen($dir . '/file', 'c');
                $result = [ftell($handle)];
                fwrite($handle, 'X');
                fclose($handle);
                $result[] = file_get_contents($dir . '/file');
                $handle = fopen($dir . '/new', 'c');
                $result[] = $handle !== false;
                $result[] = file_exists($dir . '/new');

                return $result;
            },
        ];

        yield 'mode x creates only new files' => [
            static function (string $dir): array {
                touch($dir . '/file');

                return [
                    self::tryOperation(static fn () => fopen($dir . '/file', 'x')),
                    fopen($dir . '/new', 'x') !== false,
                    file_exists($dir . '/new'),
                ];
            },
        ];

        yield 'reading a missing file' => [
            static function (string $dir): array {
                return [
                    self::tryOperation(static fn () => fopen($dir . '/missing', 'r')),
                    self::tryOperation(static fn () => file_get_contents($dir . '/missing')),
                    file_exists($dir . '/missing'),
                ];
            },
        ];

        yield 'appending writes at the end after seeking' => [
            static function (string $dir): string {
                file_put_contents($dir . '/file', 'abc');
                $handle = fopen($dir . '/file', 'a');
                fseek($handle, 0);
                fwrite($handle, 'X');
                fclose($handle);

                return file_get_contents($dir . '/file');
            },
        ];

        yield 'appending handles do not overwrite each other' => [
            static function (string $dir): string {
                $first = fopen($dir . '/file', 'a');
                $second = fopen($dir . '/file', 'a');
                fwrite($first, 'aaa');
                fwrite($second, 'ccc');
                fwrite($first, 'AAA');
                fclose($first);
                fclose($second);

                return file_get_contents($dir . '/file');
            },
        ];

        yield 'position of appending handles' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abc');
                $handle = fopen($dir . '/file', 'a');
                $result = [ftell($handle)];
                fwrite($handle, 'de');
                $result[] = ftell($handle);
                fclose($handle);
                $handle = fopen($dir . '/file', 'a+');
                $result[] = fread($handle, 2);
                fwrite($handle, 'X');
                $result[] = fread($handle, 9);
                fseek($handle, 1);
                $result[] = fread($handle, 9);

                return $result;
            },
        ];

        yield 'appending with file_put_contents' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'a');

                return [
                    file_put_contents($dir . '/file', 'b', FILE_APPEND),
                    file_put_contents($dir . '/file', 'c', FILE_APPEND | LOCK_EX),
                    file_get_contents($dir . '/file'),
                ];
            },
        ];

        yield 'writing behind the end fills the gap with null bytes' => [
            static function (string $dir): array {
                $handle = fopen($dir . '/file', 'w+');
                fseek($handle, 5);
                fwrite($handle, 'x');
                fclose($handle);
                clearstatcache();

                return [filesize($dir . '/file'), bin2hex(file_get_contents($dir . '/file'))];
            },
        ];

        yield 'truncating keeps the position' => [
            static function (string $dir): array {
                $handle = fopen($dir . '/file', 'w+');
                fwrite($handle, 'abcdef');
                $result = [ftruncate($handle, 2), ftell($handle)];
                fwrite($handle, 'X');
                $result[] = ftruncate($handle, 9);
                fclose($handle);
                $result[] = bin2hex(file_get_contents($dir . '/file'));

                return $result;
            },
        ];

        yield 'handles opened for one direction only' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abc');
                $reading = fopen($dir . '/file', 'r');
                $writing = fopen($dir . '/other', 'w');

                return [
                    self::tryOperation(static fn () => fwrite($reading, 'x')),
                    self::tryOperation(static fn () => fread($writing, 3)),
                    ftruncate($reading, 0),
                    file_get_contents($dir . '/file'),
                ];
            },
        ];

        yield 'one handle sees what another wrote' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abc');
                $reading = fopen($dir . '/file', 'r');
                $result = [fread($reading, 10), fstat($reading)['size']];
                file_put_contents($dir . '/file', 'abcdef', FILE_APPEND);
                $result[] = fread($reading, 10);
                $result[] = fstat($reading)['size'];

                return $result;
            },
        ];

        yield 'reading a file that was truncated through another handle' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abcdef');
                $reading = fopen($dir . '/file', 'r');
                fread($reading, 2);
                fclose(fopen($dir . '/file', 'w'));

                return [fread($reading, 10), feof($reading)];
            },
        ];

        yield 'unlinking an open file' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', 'abc');
                $handle = fopen($dir . '/file', 'r');

                return [unlink($dir . '/file'), fread($handle, 10), file_exists($dir . '/file')];
            },
        ];

        yield 'exclusive and shared locks of two handles' => [
            static function (string $dir): array {
                touch($dir . '/file');
                $first = fopen($dir . '/file', 'r+');
                $second = fopen($dir . '/file', 'r+');
                $result = [
                    flock($first, LOCK_EX | LOCK_NB),
                    flock($second, LOCK_EX | LOCK_NB),
                    flock($second, LOCK_SH | LOCK_NB),
                ];
                flock($first, LOCK_UN);
                $result[] = flock($second, LOCK_SH | LOCK_NB);
                $result[] = flock($first, LOCK_SH | LOCK_NB);
                $result[] = flock($first, LOCK_EX | LOCK_NB);

                return $result;
            },
        ];

        yield 'copying' => [
            static function (string $dir): array {
                file_put_contents($dir . '/file', str_repeat('x', 20000));
                $result = [copy($dir . '/file', $dir . '/copy')];
                clearstatcache();
                $result[] = filesize($dir . '/copy');
                $result[] = self::tryOperation(static fn () => copy($dir . '/missing', $dir . '/copy2'));

                return $result;
            },
        ];

        yield 'opening a directory as file' => [
            static function (string $dir): array {
                mkdir($dir . '/dir');

                return [
                    self::tryOperation(static fn () => fopen($dir . '/dir', 'w')),
                    self::tryOperation(static fn () => file_put_contents($dir . '/dir', 'x')),
                ];
            },
        ];

        yield 'including a file' => [
            static function (string $dir): mixed {
                file_put_contents($dir . '/file.php', '<?php return 42;');

                return include $dir . '/file.php';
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
