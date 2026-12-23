<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Examples;

use Alein\VfsStream\Directory;
use Alein\VfsStream\File;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * A file without write permissions makes the write fail, which is hard to
 * arrange on a real file system.
 */
class FailureExampleTestCase extends TestCase
{
    private Directory $root;

    protected function setUp(): void
    {
        $this->root = VfsStream::setup('exampleDir');
    }

    #[Test]
    public function returnsOkOnNoFailure(): void
    {
        $example = new FailureExample(VfsStream::url('exampleDir/test.txt'));

        self::assertSame('ok', $example->writeData('testdata'));
        self::assertSame('testdata', $this->file()->getContent());
    }

    #[Test]
    public function returnsErrorMessageIfWritingToFileFails(): void
    {
        VfsStream::newFile('test.txt', 0000)
            ->withContent('notoverwritten')
            ->at($this->root);
        $example = new FailureExample(VfsStream::url('exampleDir/test.txt'));

        self::assertSame('could not write data', $example->writeData('testdata'));
        self::assertSame('notoverwritten', $this->file()->getContent());
    }

    private function file(): File
    {
        $file = $this->root->getChild('test.txt');
        self::assertInstanceOf(File::class, $file);

        return $file;
    }
}
