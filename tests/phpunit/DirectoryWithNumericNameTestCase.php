<?php

// no strict_types: the tests pass integers as names, which PHP coerces to strings only in coercive mode
/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Directory;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\assertNotNull;

/**
 * Test for Alein\VfsStream\Directory with names given as integers.
 */
#[Small]
class DirectoryWithNumericNameTestCase extends TestCase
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
    }

    #[Test]
    public function shouldSaveDirectoryNameAsStringInternal(): void
    {
        $dir = $this->rootDirectory->getChild('var/log/app');
        $dir->addChild(VfsStream::newDirectory(80));
        assertNotNull($this->rootDirectory->getChild('var/log/app/80'));
    }

    #[Test]
    public function shouldRenameDirectoryNameAsStringInternal(): void
    {
        $dir = $this->rootDirectory->getChild('var/log/app');
        $dir->addChild(VfsStream::newDirectory(80));
        $child = $this->rootDirectory->getChild('var/log/app/80');
        $child->rename(90);
        assertNotNull($this->rootDirectory->getChild('var/log/app/90'));
    }
}
