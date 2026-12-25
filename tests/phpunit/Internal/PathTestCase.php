<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Internal;

use Alein\VfsStream\Internal\Path;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PathTestCase extends TestCase
{
    #[Test]
    public function resolveRemovesDotSegments(): void
    {
        self::assertSame('root/b', Path::resolve('root/./a/../b'));
    }

    #[Test]
    public function resolveDoesNotLeaveFirstSegment(): void
    {
        self::assertSame('root/a', Path::resolve('root/../../a'));
    }
}
