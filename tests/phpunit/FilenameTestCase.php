<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use UnexpectedValueException;

use function file_put_contents;
use function mkdir;

use const DIRECTORY_SEPARATOR;

class FilenameTestCase extends TestCase
{
    private string $rootDir;

    private string $lostAndFound;

    protected function setUp(): void
    {
        VfsStream::setup('root');
        $this->rootDir = VfsStream::url('root');
        $this->lostAndFound = $this->rootDir . '/lost+found/';
        mkdir($this->lostAndFound);
    }

    #[Test]
    public function worksWithCorrectName(): void
    {
        $results = [];
        $it = new RecursiveDirectoryIterator($this->lostAndFound);
        foreach ($it as $f) {
            $results[] = $f->getPathname();
        }

        self::assertSame(
            [
                'vfs://root/lost+found' . DIRECTORY_SEPARATOR . '.',
                'vfs://root/lost+found' . DIRECTORY_SEPARATOR . '..',
            ],
            $results,
        );
    }

    #[Test]
    public function doesNotWorkWithInvalidName(): void
    {
        $this->expectException(UnexpectedValueException::class);
        // the message starts with "Failed" or "failed" depending on the PHP version
        $this->expectExceptionMessage('ailed to open dir');

        new RecursiveDirectoryIterator($this->rootDir . '/lost found/');
    }

    #[Test]
    public function returnsCorrectNames(): void
    {
        $results = [];
        $it = new RecursiveDirectoryIterator($this->rootDir);
        foreach ($it as $f) {
            $results[] = $f->getPathname();
        }

        self::assertSame(
            [
                'vfs://root' . DIRECTORY_SEPARATOR . '.',
                'vfs://root' . DIRECTORY_SEPARATOR . '..',
                'vfs://root' . DIRECTORY_SEPARATOR . 'lost+found',
            ],
            $results,
        );
    }

    #[Test]
    public function trailingSpaceBelongsToTheName(): void
    {
        file_put_contents($this->rootDir . '/name ', 'content');

        self::assertFileExists($this->rootDir . '/name ');
        self::assertFileDoesNotExist($this->rootDir . '/name');
    }

    #[Test]
    public function repeatedSlashesAreTreatedAsOne(): void
    {
        self::assertDirectoryExists('vfs://root///lost+found');
        self::assertDirectoryExists('vfs://root//lost+found////');
    }
}
