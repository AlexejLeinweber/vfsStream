<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace bovigo\vfs\visitor;

use bovigo\vfs\vfsStreamBlock;
use bovigo\vfs\vfsStreamDirectory;
use bovigo\vfs\vfsStreamFile;

use function class_alias;

/**
 * Visitor which traverses a content structure recursively to create an array structure from it.
 *
 * @see    https://github.com/mikey179/vfsStream/issues/10
 *
 * @since  0.10.0
 */
class vfsStreamStructureVisitor extends vfsStreamAbstractVisitor
{
    /**
     * collected structure of the directory currently visited
     *
     * @var array<string, string|mixed[]>
     */
    protected array $structure = [];

    /**
     * constructor
     *
     * @api
     */
    public function __construct()
    {
        $this->reset();
    }

    /**
     * visit a file and process it
     *
     * @return  vfsStreamStructureVisitor
     */
    public function visitFile(vfsStreamFile $file): vfsStreamVisitor
    {
        $this->structure[$file->getName()] = $file->getContent();

        return $this;
    }

    /**
     * visit a block device and process it
     *
     * @return  vfsStreamStructureVisitor
     */
    public function visitBlockDevice(vfsStreamBlock $block): vfsStreamVisitor
    {
        $this->structure['[' . $block->getName() . ']'] = $block->getContent();

        return $this;
    }

    /**
     * visit a directory and process it
     *
     * @return  vfsStreamStructureVisitor
     */
    public function visitDirectory(vfsStreamDirectory $dir): vfsStreamVisitor
    {
        $parent = $this->structure;
        $this->structure = [];
        foreach ($dir as $child) {
            $this->visit($child);
        }

        $parent[$dir->getName()] = $this->structure;
        $this->structure = $parent;

        return $this;
    }

    /**
     * returns structure of visited contents
     *
     * @return array<string, string|mixed[]>
     *
     * @api
     */
    public function getStructure(): array
    {
        return $this->structure;
    }

    /**
     * resets structure so visitor could be reused
     */
    public function reset(): self
    {
        $this->structure = [];

        return $this;
    }
}

class_alias('bovigo\vfs\visitor\vfsStreamStructureVisitor', 'org\bovigo\vfs\visitor\vfsStreamStructureVisitor');
