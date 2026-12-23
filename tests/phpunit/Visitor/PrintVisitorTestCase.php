<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Visitor;

use Alein\VfsStream\VfsStream;
use Alein\VfsStream\Visitor\PrintVisitor;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function file_get_contents;
use function fopen;
use function xml_parser_create;

/**
 * Test for Alein\VfsStream\Visitor\PrintVisitor.
 */
class PrintVisitorTestCase extends TestCase
{
    #[Test]
    public function constructWithNonResourceThrowsInvalidArgumentException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PrintVisitor('invalid');
    }

    #[Test]
    public function constructWithNonStreamResourceThrowsInvalidArgumentException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PrintVisitor(xml_parser_create());
    }

    #[Test]
    public function visitFileWritesFileNameToStream(): void
    {
        $output = VfsStream::newFile('foo.txt')->at(VfsStream::setup());
        $printVisitor = new PrintVisitor(fopen('vfs://root/foo.txt', 'wb'));
        $printVisitor->visitFile(VfsStream::newFile('bar.txt'));
        self::assertSame("- bar.txt\n", $output->getContent());
    }

    #[Test]
    public function visitFileWritesBlockDeviceToStream(): void
    {
        $output = VfsStream::newFile('foo.txt')->at(VfsStream::setup());
        $printVisitor = new PrintVisitor(fopen('vfs://root/foo.txt', 'wb'));
        $printVisitor->visitBlockDevice(VfsStream::newBlock('bar'));
        self::assertSame("- [bar]\n", $output->getContent());
    }

    #[Test]
    public function visitDirectoryWritesDirectoryNameToStream(): void
    {
        $output = VfsStream::newFile('foo.txt')->at(VfsStream::setup());
        $printVisitor = new PrintVisitor(fopen('vfs://root/foo.txt', 'wb'));
        $printVisitor->visitDirectory(VfsStream::newDirectory('baz'));
        self::assertSame("- baz\n", $output->getContent());
    }

    #[Test]
    public function visitRecursiveDirectoryStructure(): void
    {
        $root = VfsStream::setup(
            'root',
            null,
            [
                'test' => [
                    'foo' => ['test.txt' => 'hello'],
                    'baz.txt' => 'world',
                ],
                'foo.txt' => '',
            ],
        );
        $printVisitor = new PrintVisitor(fopen('vfs://root/foo.txt', 'wb'));
        $printVisitor->visitDirectory($root);
        self::assertSame(
            "- root\n  - test\n    - foo\n      - test.txt\n    - baz.txt\n  - foo.txt\n",
            file_get_contents('vfs://root/foo.txt'),
        );
    }
}
