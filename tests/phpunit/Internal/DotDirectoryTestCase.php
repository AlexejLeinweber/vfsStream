<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Internal;

use Alein\VfsStream\Internal\DotDirectory;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function iterator_to_array;

class DotDirectoryTestCase extends TestCase
{
    #[Test]
    public function isDot(): void
    {
        self::assertTrue((new DotDirectory('.'))->isDot());
    }

    #[Test]
    public function iteratesNoChildren(): void
    {
        $dot = new DotDirectory('.');
        VfsStream::newFile('foo')->at($dot);

        self::assertSame([], iterator_to_array($dot));
    }
}
