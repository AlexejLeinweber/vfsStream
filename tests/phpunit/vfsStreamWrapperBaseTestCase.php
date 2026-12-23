<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\vfsStream;
use Alein\VfsStream\vfsStreamDirectory;
use Alein\VfsStream\vfsStreamFile;
use PHPUnit\Framework\TestCase;

/**
 * Test for Alein\VfsStream\vfsStreamWrapper.
 */
abstract class vfsStreamWrapperBaseTestCase extends TestCase
{
    /**
     * root directory
     */
    protected vfsStreamDirectory $root;
    /**
     * sub directory
     */
    protected vfsStreamDirectory $subdir;
    /**
     * a file
     */
    protected vfsStreamFile $fileInSubdir;
    /**
     * another file
     */
    protected vfsStreamFile $fileInRoot;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->root = vfsStream::setup();
        $this->subdir = vfsStream::newDirectory('subdir')->at($this->root);
        $this->fileInSubdir = vfsStream::newFile('file1')
            ->withContent('file 1')
            ->at($this->subdir);
        $this->fileInRoot = vfsStream::newFile('file2')
            ->withContent('file 2')
            ->at($this->root);
    }
}
