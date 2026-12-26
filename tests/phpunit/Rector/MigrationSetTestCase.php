<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Rector;

use Alein\VfsStream\Tests\TemporaryFiles;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bin2hex;
use function copy;
use function dirname;
use function escapeshellarg;
use function exec;
use function file_put_contents;
use function implode;
use function mkdir;
use function random_bytes;
use function sys_get_temp_dir;
use function var_export;

use const PHP_BINARY;

final class MigrationSetTestCase extends TestCase
{
    use TemporaryFiles;

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/vfsstream-rector-' . bin2hex(random_bytes(8));
        mkdir($this->directory . '/src', recursive: true);
    }

    protected function tearDown(): void
    {
        self::remove($this->directory);
    }

    #[Test]
    public function upgradesCodeWrittenForTheOriginal(): void
    {
        $project = dirname(__DIR__, 3);
        copy(__DIR__ . '/Fixture/before.php.inc', $this->directory . '/src/ExampleTest.php');
        file_put_contents($this->directory . '/rector.php', '<?php
            return Rector\Config\RectorConfig::configure()
                ->withPaths([' . var_export($this->directory . '/src', true) . '])
                ->withSets([' . var_export($project . '/rector/mikey179-vfsstream.php', true) . '])
                ->withImportNames(removeUnusedImports: true)
                ->withCache(' . var_export($this->directory . '/cache', true) . ')
                ->withoutParallel();
        ');

        exec(
            escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($project . '/vendor/rector/rector/bin/rector')
                . ' process --no-progress-bar --no-diffs --config '
                . escapeshellarg($this->directory . '/rector.php') . ' 2>&1',
            $output,
            $exitCode,
        );

        self::assertSame(0, $exitCode, implode("\n", $output));
        self::assertFileEquals(__DIR__ . '/Fixture/after.php.inc', $this->directory . '/src/ExampleTest.php');
    }
}
