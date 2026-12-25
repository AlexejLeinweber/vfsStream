<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\PHPUnit;

use Alein\VfsStream\PHPUnit\StructureAssertions;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

class StructureAssertionsTestCase extends TestCase
{
    use StructureAssertions;

    #[Test]
    public function passesForSameStructure(): void
    {
        $root = VfsStream::setup('root', null, ['dir' => ['file.txt' => 'content']]);

        self::assertDirectoryHasStructure(['dir' => ['file.txt' => 'content']], $root);
    }

    #[Test]
    public function failsWithGivenMessageForDifferentStructure(): void
    {
        $root = VfsStream::setup('root', null, ['dir' => []]);

        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessage('custom message');

        self::assertDirectoryHasStructure(['dir' => ['file.txt' => '']], $root, 'custom message');
    }
}
