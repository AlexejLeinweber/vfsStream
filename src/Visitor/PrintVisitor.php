<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Visitor;

use Alein\VfsStream\Block;
use Alein\VfsStream\Directory;
use Alein\VfsStream\File;
use InvalidArgumentException;

use function fwrite;
use function get_resource_type;
use function is_resource;
use function str_repeat;

use const STDOUT;

/**
 * Visitor which traverses a content structure recursively to print it to an output stream.
 *
 * @see    https://github.com/mikey179/vfsStream/issues/10
 *
 * @since  0.10.0
 */
class PrintVisitor extends BaseVisitor
{
    /**
     * target to write output to
     *
     * @var  resource
     */
    protected $out;
    /**
     * current depth in directory tree
     */
    protected int $depth = 0;

    /**
     * constructor
     *
     * If no file pointer given it will fall back to STDOUT.
     *
     * @param   resource $out optional
     *
     * @throws InvalidArgumentException
     *
     * @api
     */
    public function __construct($out = STDOUT)
    {
        if (! is_resource($out) || get_resource_type($out) !== 'stream') {
            throw new InvalidArgumentException('Given filepointer is not a resource of type stream');
        }

        $this->out = $out;
    }

    /**
     * visit a file and process it
     *
     * @return  PrintVisitor
     */
    public function visitFile(File $file): Visitor
    {
        $this->printContent($file->getName());

        return $this;
    }

    /**
     * visit a block device and process it
     *
     * @return  PrintVisitor
     */
    public function visitBlockDevice(Block $block): Visitor
    {
        $name = '[' . $block->getName() . ']';
        $this->printContent($name);

        return $this;
    }

    /**
     * visit a directory and process it
     *
     * @return  PrintVisitor
     */
    public function visitDirectory(Directory $dir): Visitor
    {
        $this->printContent($dir->getName());
        $this->depth++;
        foreach ($dir as $child) {
            $this->visit($child);
        }

        $this->depth--;

        return $this;
    }

    /**
     * helper method to print the content
     */
    protected function printContent(string $name): void
    {
        fwrite($this->out, str_repeat('  ', $this->depth) . '- ' . $name . "\n");
    }
}
