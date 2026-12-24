<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Visitor;

use Alein\VfsStream\BlockDevice;
use Alein\VfsStream\Directory;
use Alein\VfsStream\File;

/**
 * Visitor which traverses a content structure recursively to create an array structure from it.
 */
class StructureVisitor extends BaseVisitor
{
    /**
     * collected structure of the directory currently visited
     *
     * @var array<string, string|mixed[]>
     */
    protected array $structure = [];

    /** @api */
    public function __construct()
    {
        $this->reset();
    }

    /** @return  StructureVisitor */
    public function visitFile(File $file): Visitor
    {
        $this->structure[$file->getName()] = $file->content();

        return $this;
    }

    /** @return  StructureVisitor */
    public function visitBlockDevice(BlockDevice $block): Visitor
    {
        $this->structure['[' . $block->getName() . ']'] = $block->content();

        return $this;
    }

    /** @return  StructureVisitor */
    public function visitDirectory(Directory $directory): Visitor
    {
        $parent = $this->structure;
        $this->structure = [];
        foreach ($directory as $child) {
            $this->visit($child);
        }

        $parent[$directory->getName()] = $this->structure;
        $this->structure = $parent;

        return $this;
    }

    /**
     * @return array<string, string|mixed[]>
     *
     * @api
     */
    public function getStructure(): array
    {
        return $this->structure;
    }

    public function reset(): self
    {
        $this->structure = [];

        return $this;
    }
}
