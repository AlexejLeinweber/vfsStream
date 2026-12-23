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
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\assertThat;
use function bovigo\assert\assertTrue;
use function bovigo\assert\predicate\equals;
use function file_exists;
use function file_get_contents;
use function mkdir;

/**
 * Test that using windows directory separator works correct.
 *
 * @since  0.9.0
 * @group  issue_8
 */
#[Group('issue_8')]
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

    /** @test */
    #[Test]
    public function fileCanBeAccessedUsingWinDirSeparator(): void
    {
        $structure = ['foo' => ['bar' => []]];
        VfsStream::create($structure, $this->root);
        VfsStream::newFile('baz.txt')
                 ->at($this->root->getChild('foo')->getChild('bar'))
                 ->withContent('test');
        assertThat(file_get_contents('vfs://root/foo\bar\baz.txt'), equals('test'));
    }

    /** @test */
    #[Test]
    public function directoryCanBeCreatedUsingWinDirSeparator(): void
    {
        mkdir('vfs://root/dir\bar\foo', 0777, true);
        assertTrue($this->root->hasChild('dir'));
        assertTrue($this->root->getChild('dir')->hasChild('bar'));
        assertTrue($this->root->getChild('dir/bar')->hasChild('foo'));
    }

    /** @test */
    #[Test]
    public function directoryExitsTestUsingTrailingWinDirSeparator(): void
    {
        $structure = ['dir' => ['bar' => []]];
        VfsStream::create($structure, $this->root);
        assertTrue(file_exists(VfsStream::url('root/') . 'dir\\'));
    }
}
