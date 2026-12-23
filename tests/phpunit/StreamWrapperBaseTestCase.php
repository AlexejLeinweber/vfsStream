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
use Alein\VfsStream\File;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\TestCase;

/**
 * Test for Alein\VfsStream\StreamWrapper.
 */
abstract class StreamWrapperBaseTestCase extends TestCase
{
    /**
     * root directory
     */
    protected Directory $root;
    /**
     * sub directory
     */
    protected Directory $subdir;
    /**
     * a file
     */
    protected File $fileInSubdir;
    /**
     * another file
     */
    protected File $fileInRoot;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->root = VfsStream::setup();
        $this->subdir = VfsStream::newDirectory('subdir')->at($this->root);
        $this->fileInSubdir = VfsStream::newFile('file1')
            ->withContent('file 1')
            ->at($this->subdir);
        $this->fileInRoot = VfsStream::newFile('file2')
            ->withContent('file 2')
            ->at($this->root);
    }
}
