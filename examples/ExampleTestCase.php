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
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Without vfsStream this test would create the directory on disk and need to
 * remove it in setUp() and tearDown().
 */
class ExampleTestCase extends TestCase
{
    private Directory $root;

    protected function setUp(): void
    {
        $this->root = VfsStream::setup('exampleDir');
    }

    #[Test]
    public function directoryIsCreated(): void
    {
        $example = new Example('id');
        self::assertFalse($this->root->hasChild('id'));

        $example->setDirectory(VfsStream::url('exampleDir'));

        self::assertTrue($this->root->hasChild('id'));
    }
}
