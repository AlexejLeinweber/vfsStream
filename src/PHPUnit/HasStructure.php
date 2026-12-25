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
use Alein\VfsStream\Visitor\StructureVisitor;
use PHPUnit\Framework\Constraint\Constraint;
use SebastianBergmann\Comparator\ComparisonFailure;
use SebastianBergmann\Exporter\Exporter;

use function is_array;
use function ksort;

use const SORT_STRING;

/**
 * Matches a directory whose entries are exactly those of the expected structure, in the format of
 * VfsStream::setup(): an array for a directory, the content for a file, and the name in brackets for a block
 * device. The order of entries does not matter.
 */
final class HasStructure extends Constraint
{
    /** @var array<mixed> */
    private readonly array $expected;

    /** @param array<mixed> $expected */
    public function __construct(array $expected)
    {
        $this->expected = self::sorted($expected);
    }

    public function evaluate(mixed $other, string $description = '', bool $returnResult = false): bool|null
    {
        if ($other instanceof Directory && self::structureOf($other) === $this->expected) {
            return $returnResult ? true : null;
        }

        if ($returnResult) {
            return false;
        }

        if (! $other instanceof Directory) {
            $this->fail($other, $description);
        }

        $actual = self::structureOf($other);
        $exporter = new Exporter();
        $this->fail($other, $description, new ComparisonFailure(
            $this->expected,
            $actual,
            $exporter->export($this->expected),
            $exporter->export($actual),
        ));
    }

    public function toString(): string
    {
        return 'has the expected structure';
    }

    protected function failureDescription(mixed $other): string
    {
        if ($other instanceof Directory) {
            return 'directory "' . $other->url() . '" ' . $this->toString();
        }

        return parent::failureDescription($other);
    }

    /** @return array<mixed> */
    private static function structureOf(Directory $directory): array
    {
        $visitor = new StructureVisitor();
        foreach ($directory as $child) {
            $visitor->visit($child);
        }

        return self::sorted($visitor->getStructure());
    }

    /**
     * @param array<mixed> $structure
     *
     * @return array<mixed>
     */
    private static function sorted(array $structure): array
    {
        ksort($structure, SORT_STRING);
        foreach ($structure as $name => $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $structure[$name] = self::sorted($entry);
        }

        return $structure;
    }
}
