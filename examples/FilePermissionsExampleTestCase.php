<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Examples;

use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * vfsStream enforces the permissions of its directories, so a read-only
 * directory can be set up without touching the real file system.
 */
class FilePermissionsExampleTestCase extends TestCase
{
    #[Test]
    public function configIsWrittenToWritableDirectory(): void
    {
        $root = VfsStream::setup('exampleDir');
        $example = new FilePermissionsExample();

        self::assertTrue($example->writeConfig(['foo' => 'bar'], VfsStream::url('exampleDir/writable.ini')));
        self::assertTrue($root->hasChild('writable.ini'));
    }

    #[Test]
    public function configIsNotWrittenToReadOnlyDirectory(): void
    {
        $root = VfsStream::setup('exampleDir', 0444);
        $example = new FilePermissionsExample();

        self::assertFalse($example->writeConfig(['foo' => 'bar'], VfsStream::url('exampleDir/notWritable.ini')));
        self::assertFalse($root->hasChild('notWritable.ini'));
    }
}
