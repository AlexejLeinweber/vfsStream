<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\File;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bin2hex;
use function chmod;
use function file_put_contents;
use function mkdir;
use function random_bytes;
use function str_repeat;
use function sys_get_temp_dir;

class CopyFromFileSystemTestCase extends TestCase
{
    use TemporaryFiles;

    private string $source;

    protected function setUp(): void
    {
        $this->source = sys_get_temp_dir() . '/vfsstream-import-' . bin2hex(random_bytes(8));
        mkdir($this->source);
    }

    protected function tearDown(): void
    {
        self::remove($this->source);
    }

    private function copiedFile(string $name): File
    {
        $file = VfsStream::copyFromFileSystem($this->source, VfsStream::setup())->getChild($name);
        self::assertInstanceOf(File::class, $file);

        return $file;
    }

    #[Test]
    public function copiesContentUpToMaximumSize(): void
    {
        file_put_contents($this->source . '/file', str_repeat('a', 1048576));

        self::assertSame(str_repeat('a', 1048576), $this->copiedFile('file')->content());
    }

    #[Test]
    public function mocksContentAboveMaximumSize(): void
    {
        file_put_contents($this->source . '/file', str_repeat('a', 1048577));

        self::assertSame(str_repeat(' ', 1048577), $this->copiedFile('file')->content());
    }

    #[Test]
    #[Group('permissions')]
    public function copiesSpecialPermissionBits(): void
    {
        $this->skipOnWindows();
        file_put_contents($this->source . '/file', '');
        chmod($this->source . '/file', 04755);
        mkdir($this->source . '/dir');
        chmod($this->source . '/dir', 01777);

        $root = VfsStream::copyFromFileSystem($this->source, VfsStream::setup());

        self::assertSame(04755, $root->getChild('file')?->getPermissions());
        self::assertSame(01777, $root->getChild('dir')?->getPermissions());
    }
}
