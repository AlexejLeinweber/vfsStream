<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

use const PHP_INT_MAX;

/** @internal */
final class Quota
{
    public const int UNLIMITED = -1;
    /**
     * A value of -1 is treated as unlimited.
     */
    private readonly int $amount;

    /** @param  int $amount quota in bytes */
    public function __construct(int $amount)
    {
        $this->amount = $amount;
    }

    public static function unlimited(): self
    {
        return new self(self::UNLIMITED);
    }

    public function isLimited(): bool
    {
        return self::UNLIMITED < $this->amount;
    }

    public function spaceLeft(int $usedSpace): int
    {
        if ($this->amount === self::UNLIMITED) {
            return PHP_INT_MAX;
        }

        if ($usedSpace >= $this->amount) {
            return 0;
        }

        $spaceLeft = $this->amount - $usedSpace;
        if (0 >= $spaceLeft) {
            return 0;
        }

        return $spaceLeft;
    }
}
