<?php

namespace App\Tests;

use Alein\VfsStream\Directory;
use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStream;
use Alein\VfsStream\Content\LargeFileContent;
use Alein\VfsStream\ContentType;
use Alein\VfsStream\Visitor\StructureVisitor;
use Alein\VfsStream\VfsStreamException;
use Alein\VfsStream\File;
use Alein\VfsStream\Visitor\BaseVisitor;
use Alein\VfsStream\Visitor\Visitor;

class ExampleTest
{
    private Directory $root;

    public function setUp(): void
    {
        StreamWrapper::register();
        $this->root = VfsStream::setup('root', null, ['file.txt' => 'content']);
    }

    public function testFiles(): void
    {
        $file = VfsStream::newFile('large.bin')
            ->setContent(LargeFileContent::withMegabytes(2))
            ->setLastModified(100)
            ->at($this->root);
        $file->content();
        $file->position();
        $file->matchesPath('large.bin');
        $this->root->getChild('file.txt')->setLastAccessed(200);
        $this->root->getChild('file.txt')->setLastAttributeModified(300);
    }

    public function testDirectories(): void
    {
        $this->root->totalSize();
        $this->root->getOwner();
        $this->root->isOwnedBy(VfsStream::OWNER_ROOT);

        foreach ($this->root->getChildren() as $child) {
            if ($child->getType() === ContentType::Directory) {
                VfsStream::dotfilesEnabled();
            }
        }

        VfsStream::inspect(new StructureVisitor())->getStructure();
    }

    public function testFailure(): void
    {
        try {
            VfsStream::newFile('a/b');
        } catch (VfsStreamException $exception) {
        }
    }

    private function read(File $file): string
    {
        return $file->content();
    }
}

class CountingVisitor extends BaseVisitor
{
    public int $files = 0;

    public function visitFile(File $file): Visitor
    {
        $this->files++;

        return $this;
    }

    public function visitDirectory(Directory $dir): Visitor
    {
        foreach ($dir as $child) {
            $this->visit($child);
        }

        return $this;
    }
}
