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
use bovigo\callmap\NewInstance;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\expect;
use function bovigo\callmap\verify;

/**
 * Test for Alein\VfsStream\Visitor\BaseVisitor.
 *
 * @see    https://github.com/mikey179/vfsStream/issues/10
 *
 * @since  0.10.0
 * @group  issue_10
 */
#[Group('issue_10')]
class BaseVisitorTestCase extends TestCase
{
    /**
     * instance to test
     */
    protected BaseVisitor $abstractVisitor;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->abstractVisitor = NewInstance::of(BaseVisitor::class);
    }

    /** @test */
    #[Test]
    public function visitThrowsInvalidArgumentExceptionOnUnknownContentType(): void
    {
        $content = NewInstance::of(Node::class)->returns([
            'getName' => 'foo.txt',
            'getType' => ContentType::File,
        ]);
        expect(function () use ($content): void {
            $this->abstractVisitor->visit($content);
        })
          ->throws(InvalidArgumentException::class);
    }

    /** @test */
    #[Test]
    public function visitWithFileCallsVisitFile(): void
    {
        $file = new File('foo.txt');
        $this->abstractVisitor->visit($file);
        verify($this->abstractVisitor, 'visitFile')->received($file);
    }

    /** @test */
    #[Test]
    public function visitWithBlockEventuallyCallsVisitFile(): void
    {
        $block = new Block('foo');
        $this->abstractVisitor->visit($block);
        verify($this->abstractVisitor, 'visitFile')->received($block);
    }

    /** @test */
    #[Test]
    public function visitWithDirectoryCallsVisitDirectory(): void
    {
        $dir = new Directory('bar');
        $this->abstractVisitor->visit($dir);
        verify($this->abstractVisitor, 'visitDirectory')->received($dir);
    }
}
