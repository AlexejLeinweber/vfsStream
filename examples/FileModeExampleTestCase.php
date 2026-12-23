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
 * vfsStream applies the file mode given to mkdir() on every platform, whereas
 * a real file system on Windows ignores it.
 */
class FileModeExampleTestCase extends TestCase
{
    private Directory $root;

    protected function setUp(): void
    {
        $this->root = VfsStream::setup('exampleDir');
    }

    #[Test]
    public function directoryIsCreatedWithDefaultPermissions(): void
    {
        $example = new FileModeExample('id');

        $example->setDirectory(VfsStream::url('exampleDir'));

        self::assertSame(0700, $this->root->getChild('id')?->getPermissions());
    }

    #[Test]
    public function directoryIsCreatedWithGivenPermissions(): void
    {
        $example = new FileModeExample('id', 0755);

        $example->setDirectory(VfsStream::url('exampleDir'));

        self::assertSame(0755, $this->root->getChild('id')?->getPermissions());
    }
}
