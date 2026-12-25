<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Examples;

use Alein\VfsStream\PHPUnit\StructureAssertions;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Compares everything the code under test created with one assertion; a difference is shown as a diff.
 */
class ScaffoldExampleTestCase extends TestCase
{
    use StructureAssertions;

    #[Test]
    public function projectIsCreated(): void
    {
        $root = VfsStream::setup();

        (new ScaffoldExample('demo'))->createIn(VfsStream::url('root'));

        self::assertDirectoryHasStructure(
            [
                'demo' => [
                    'README.md' => "# demo\n",
                    'src' => [],
                    'tests' => [],
                ],
            ],
            $root,
        );
    }
}
