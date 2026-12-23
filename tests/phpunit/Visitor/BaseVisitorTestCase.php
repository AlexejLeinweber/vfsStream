<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Visitor;

use Alein\VfsStream\Block;
use Alein\VfsStream\ContentType;
use Alein\VfsStream\Directory;
use Alein\VfsStream\File;
use Alein\VfsStream\Node;
use Alein\VfsStream\Visitor\BaseVisitor;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Test for Alein\VfsStream\Visitor\BaseVisitor.
 */
class BaseVisitorTestCase extends TestCase
{
    /**
     * instance to test
     */
    protected BaseVisitor&MockObject $abstractVisitor;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        // visitBlockDevice stays real: it is expected to delegate to visitFile
        $this->abstractVisitor = $this->getMockBuilder(BaseVisitor::class)
            ->onlyMethods(['visitFile', 'visitDirectory'])
            ->getMock();
    }

    #[Test]
    public function visitThrowsInvalidArgumentExceptionOnUnknownContentType(): void
    {
        $content = self::createStub(Node::class);
        $content->method('getName')->willReturn('foo.txt');
        $content->method('getType')->willReturn(ContentType::File);
        $this->abstractVisitor->expects(self::never())->method('visitFile');
        $this->abstractVisitor->expects(self::never())->method('visitDirectory');
        $this->expectException(InvalidArgumentException::class);

        $this->abstractVisitor->visit($content);
    }

    #[Test]
    public function visitWithFileCallsVisitFile(): void
    {
        $file = new File('foo.txt');
        $this->abstractVisitor->expects(self::once())->method('visitFile')->with($file)->willReturnSelf();
        $this->abstractVisitor->visit($file);
    }

    #[Test]
    public function visitWithBlockEventuallyCallsVisitFile(): void
    {
        $block = new Block('foo');
        $this->abstractVisitor->expects(self::once())->method('visitFile')->with($block)->willReturnSelf();
        $this->abstractVisitor->visit($block);
    }

    #[Test]
    public function visitWithDirectoryCallsVisitDirectory(): void
    {
        $dir = new Directory('bar');
        $this->abstractVisitor->expects(self::once())->method('visitDirectory')->with($dir)->willReturnSelf();
        $this->abstractVisitor->visit($dir);
    }
}
