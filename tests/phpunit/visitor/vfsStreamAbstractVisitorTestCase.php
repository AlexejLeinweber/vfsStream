<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\tests\visitor;

use Alein\VfsStream\ContentType;
use Alein\VfsStream\vfsStreamBlock;
use Alein\VfsStream\vfsStreamContent;
use Alein\VfsStream\vfsStreamDirectory;
use Alein\VfsStream\vfsStreamFile;
use Alein\VfsStream\visitor\vfsStreamAbstractVisitor;
use bovigo\callmap\NewInstance;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\expect;
use function bovigo\callmap\verify;

/**
 * Test for Alein\VfsStream\visitor\vfsStreamAbstractVisitor.
 *
 * @see    https://github.com/mikey179/vfsStream/issues/10
 *
 * @since  0.10.0
 * @group  issue_10
 */
#[Group('issue_10')]
class vfsStreamAbstractVisitorTestCase extends TestCase
{
    /**
     * instance to test
     */
    protected vfsStreamAbstractVisitor $abstractVisitor;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->abstractVisitor = NewInstance::of(vfsStreamAbstractVisitor::class);
    }

    /** @test */
    #[Test]
    public function visitThrowsInvalidArgumentExceptionOnUnknownContentType(): void
    {
        $content = NewInstance::of(vfsStreamContent::class)->returns([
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
        $file = new vfsStreamFile('foo.txt');
        $this->abstractVisitor->visit($file);
        verify($this->abstractVisitor, 'visitFile')->received($file);
    }

    /** @test */
    #[Test]
    public function visitWithBlockEventuallyCallsVisitFile(): void
    {
        $block = new vfsStreamBlock('foo');
        $this->abstractVisitor->visit($block);
        verify($this->abstractVisitor, 'visitFile')->received($block);
    }

    /** @test */
    #[Test]
    public function visitWithDirectoryCallsVisitDirectory(): void
    {
        $dir = new vfsStreamDirectory('bar');
        $this->abstractVisitor->visit($dir);
        verify($this->abstractVisitor, 'visitDirectory')->received($dir);
    }
}
