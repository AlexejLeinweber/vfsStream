<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Directory;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function file_exists;
use function file_get_contents;
use function mkdir;

/**
 * Test that using windows directory separator works correct.
 */
class StreamWrapperDirSeparatorTestCase extends TestCase
{
    /**
     * root diretory
     */
    protected Directory $root;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->root = VfsStream::setup();
    }

    #[Test]
    public function fileCanBeAccessedUsingWinDirSeparator(): void
    {
        $structure = ['foo' => ['bar' => []]];
        VfsStream::create($structure, $this->root);
        VfsStream::newFile('baz.txt')
                 ->at($this->root->getChild('foo')->getChild('bar'))
                 ->withContent('test');
        self::assertSame('test', file_get_contents('vfs://root/foo\bar\baz.txt'));
    }

    #[Test]
    public function directoryCanBeCreatedUsingWinDirSeparator(): void
    {
        mkdir('vfs://root/dir\bar\foo', 0777, true);
        self::assertTrue($this->root->hasChild('dir'));
        self::assertTrue($this->root->getChild('dir')->hasChild('bar'));
        self::assertTrue($this->root->getChild('dir/bar')->hasChild('foo'));
    }

    #[Test]
    public function directoryExitsTestUsingTrailingWinDirSeparator(): void
    {
        $structure = ['dir' => ['bar' => []]];
        VfsStream::create($structure, $this->root);
        self::assertTrue(file_exists(VfsStream::url('root/') . 'dir\\'));
    }
}
