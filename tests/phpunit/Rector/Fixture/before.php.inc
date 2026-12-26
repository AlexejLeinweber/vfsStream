<?php

namespace App\Tests;

use org\bovigo\vfs\content\LargeFileContent;
use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamContent;
use org\bovigo\vfs\vfsStreamDirectory;
use org\bovigo\vfs\vfsStreamException;
use org\bovigo\vfs\vfsStreamFile;
use org\bovigo\vfs\vfsStreamWrapper;
use org\bovigo\vfs\visitor\vfsStreamAbstractVisitor;
use org\bovigo\vfs\visitor\vfsStreamStructureVisitor;
use org\bovigo\vfs\visitor\vfsStreamVisitor;

class ExampleTest
{
    private vfsStreamDirectory $root;

    public function setUp(): void
    {
        vfsStreamWrapper::register();
        $this->root = vfsStream::setup('root', null, ['file.txt' => 'content']);
    }

    public function testFiles(): void
    {
        $file = vfsStream::newFile('large.bin')
            ->withContent(LargeFileContent::withMegabytes(2))
            ->lastModified(100)
            ->at($this->root);
        $file->getContent();
        $file->getBytesRead();
        $file->appliesTo('large.bin');
        $this->root->getChild('file.txt')->lastAccessed(200);
        $this->root->getChild('file.txt')->lastAttributeModified(300);
    }

    public function testDirectories(): void
    {
        $this->root->sizeSummarized();
        $this->root->getUser();
        $this->root->isOwnedByUser(vfsStream::OWNER_ROOT);

        foreach ($this->root->getChildren() as $child) {
            if ($child->getType() === vfsStreamContent::TYPE_DIR) {
                vfsStream::useDotfiles();
            }
        }

        vfsStream::inspect(new vfsStreamStructureVisitor())->getStructure();
    }

    public function testFailure(): void
    {
        try {
            vfsStream::newFile('a/b');
        } catch (vfsStreamException $exception) {
        }
    }

    private function read(vfsStreamFile $file): string
    {
        return $file->getContent();
    }
}

class CountingVisitor extends vfsStreamAbstractVisitor
{
    public int $files = 0;

    public function visitFile(vfsStreamFile $file)
    {
        $this->files++;

        return $this;
    }

    public function visitDirectory(vfsStreamDirectory $dir)
    {
        foreach ($dir as $child) {
            $this->visit($child);
        }

        return $this;
    }
}
