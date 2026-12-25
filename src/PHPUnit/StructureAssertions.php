<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\PHPUnit;

use Alein\VfsStream\Directory;
use PHPUnit\Framework\Assert;

/** Assertions for test cases, see HasStructure for the format of the expected structure. */
trait StructureAssertions
{
    /** @param array<mixed> $expected */
    public static function assertDirectoryHasStructure(
        array $expected,
        Directory $directory,
        string $message = '',
    ): void {
        Assert::assertThat($directory, new HasStructure($expected), $message);
    }
}
