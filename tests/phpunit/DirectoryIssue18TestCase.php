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
use function bovigo\assert\predicate\isInstanceOf;
use function bovigo\assert\predicate\isOfSize;

/**
 * Test for Alein\VfsStream\Directory.
 *
 * @group  bug_18
 */
#[Group('bug_18')]
class DirectoryIssue18TestCase extends TestCase
{
    /**
     * access to root directory
     */
    protected Directory $rootDirectory;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->rootDirectory = VfsStream::newDirectory('/');
        $this->rootDirectory->addChild(VfsStream::newDirectory('var/log/app'));
        $dir = $this->rootDirectory->getChild('var/log/app');
        $dir->addChild(VfsStream::newDirectory('app1'));
        $dir->addChild(VfsStream::newDirectory('app2'));
        $dir->addChild(VfsStream::newDirectory('foo'));
    }

    /** @test */
    #[Test]
    public function shouldContainThreeSubdirectories(): void
    {
        assertThat(
            $this->rootDirectory->getChild('var/log/app')->getChildren(),
            isOfSize(3),
        );
    }

    /** @test */
    #[Test]
    public function shouldContainSubdirectoryFoo(): void
    {
        assertTrue($this->rootDirectory->getChild('var/log/app')->hasChild('foo'));
        assertThat(
            $this->rootDirectory->getChild('var/log/app')->getChild('foo'),
            isInstanceOf(Directory::class),
        );
    }

    /** @test */
    #[Test]
    public function shouldContainSubdirectoryApp1(): void
    {
        assertTrue($this->rootDirectory->getChild('var/log/app')->hasChild('app1'));
        assertThat(
            $this->rootDirectory->getChild('var/log/app')->getChild('app1'),
            isInstanceOf(Directory::class),
        );
    }

    /** @test */
    #[Test]
    public function shouldContainSubdirectoryApp2(): void
    {
        assertTrue($this->rootDirectory->getChild('var/log/app')->hasChild('app2'));
        assertThat(
            $this->rootDirectory->getChild('var/log/app')->getChild('app2'),
            isInstanceOf(Directory::class),
        );
    }
}
