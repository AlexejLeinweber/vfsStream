<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\PHPUnit;

use Alein\VfsStream\PHPUnit\HasStructure;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function file_put_contents;
use function mkdir;

class HasStructureTestCase extends TestCase
{
    #[Test]
    public function matchesSameStructure(): void
    {
        $structure = ['dir' => ['file.txt' => 'content', 'empty' => []], 'top.txt' => ''];

        $root = VfsStream::setup('root', null, $structure);

        self::assertTrue((new HasStructure($structure))->evaluate($root, '', true));
    }

    #[Test]
    public function orderOfEntriesDoesNotMatter(): void
    {
        $root = VfsStream::setup('root', null, ['b' => ['y' => '', 'x' => ''], 'a' => '']);

        self::assertTrue((new HasStructure(['a' => '', 'b' => ['x' => '', 'y' => '']]))->evaluate($root, '', true));
    }

    #[Test]
    public function seesChangesMadeThroughFileFunctions(): void
    {
        $root = VfsStream::setup();
        mkdir(VfsStream::url('root/dir'));
        file_put_contents(VfsStream::url('root/dir/file.txt'), 'content');

        self::assertTrue((new HasStructure(['dir' => ['file.txt' => 'content']]))->evaluate($root, '', true));
    }

    #[Test]
    public function blockDevicesAreWrittenInBrackets(): void
    {
        $root = VfsStream::setup('root', null, ['[device]' => 'data']);

        self::assertTrue((new HasStructure(['[device]' => 'data']))->evaluate($root, '', true));
        self::assertFalse((new HasStructure(['device' => 'data']))->evaluate($root, '', true));
    }

    #[Test]
    public function numericNamesMatch(): void
    {
        $root = VfsStream::setup('root', null, ['1' => 'one', '10' => ['2' => 'two']]);

        self::assertTrue((new HasStructure([10 => [2 => 'two'], 1 => 'one']))->evaluate($root, '', true));
    }

    /** @return iterable<string, array{array<mixed>}> */
    public static function differentStructures(): iterable
    {
        yield 'missing file' => [['dir' => ['file.txt' => 'content', 'other.txt' => '']]];
        yield 'additional file' => [['dir' => []]];
        yield 'different content' => [['dir' => ['file.txt' => 'other']]];
        yield 'file instead of directory' => [['dir' => '']];
        yield 'directory instead of file' => [['dir' => ['file.txt' => []]]];
        yield 'different name' => [['Dir' => ['file.txt' => 'content']]];
    }

    /** @param array<mixed> $expected */
    #[Test]
    #[DataProvider('differentStructures')]
    public function doesNotMatchDifferentStructure(array $expected): void
    {
        $root = VfsStream::setup('root', null, ['dir' => ['file.txt' => 'content']]);

        self::assertFalse((new HasStructure($expected))->evaluate($root, '', true));
    }

    #[Test]
    public function comparesOnlyEntriesBelowGivenDirectory(): void
    {
        $root = VfsStream::setup('root', null, ['dir' => ['file.txt' => 'content'], 'other.txt' => '']);

        self::assertTrue((new HasStructure(['file.txt' => 'content']))->evaluate($root->getChild('dir'), '', true));
    }

    #[Test]
    public function doesNotMatchOtherValues(): void
    {
        self::assertFalse((new HasStructure([]))->evaluate(VfsStream::url('root'), '', true));
    }

    #[Test]
    public function failureNamesDirectoryAndShowsDifference(): void
    {
        $root = VfsStream::setup('root', null, ['dir' => ['file.txt' => 'content']]);

        try {
            (new HasStructure(['dir' => ['file.txt' => 'other']]))->evaluate($root);
            self::fail('Expected structure must not match.');
        } catch (ExpectationFailedException $e) {
            self::assertStringContainsString(
                'Failed asserting that directory "vfs://root" has the expected structure.',
                $e->getMessage(),
            );
            self::assertNotNull($e->getComparisonFailure());
            self::assertStringContainsString("-        'file.txt' => 'other'", $e->getComparisonFailure()->getDiff());
            self::assertStringContainsString("+        'file.txt' => 'content'", $e->getComparisonFailure()->getDiff());
        }
    }

    #[Test]
    public function failureForOtherValueNamesTheValue(): void
    {
        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessage("Failed asserting that 'vfs://root' has the expected structure.");

        (new HasStructure([]))->evaluate('vfs://root');
    }

    #[Test]
    public function describesItself(): void
    {
        self::assertSame('has the expected structure', (new HasStructure([]))->toString());
    }
}
