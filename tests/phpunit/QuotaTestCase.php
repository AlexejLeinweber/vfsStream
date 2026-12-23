<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Quota;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Test for Alein\VfsStream\Quota.
 */
class QuotaTestCase extends TestCase
{
    /**
     * instance to test
     */
    private Quota $quota;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->quota = new Quota(10);
    }

    #[Test]
    public function unlimitedQuotaIsNotLimited(): void
    {
        self::assertFalse(Quota::unlimited()->isLimited());
    }

    #[Test]
    public function limitedQuotaIsLimited(): void
    {
        self::assertTrue($this->quota->isLimited());
    }

    #[Test]
    public function unlimitedQuotaHasAlwaysSpaceLeft(): void
    {
        self::assertSame(303, Quota::unlimited()->spaceLeft(303));
    }

    #[Test]
    public function hasNoSpaceLeftWhenUsedSpaceIsLargerThanQuota(): void
    {
        self::assertSame(0, $this->quota->spaceLeft(11));
    }

    #[Test]
    public function hasNoSpaceLeftWhenUsedSpaceIsEqualToQuota(): void
    {
        self::assertSame(0, $this->quota->spaceLeft(10));
    }

    #[Test]
    public function hasSpaceLeftWhenUsedSpaceIsLowerThanQuota(): void
    {
        self::assertSame(1, $this->quota->spaceLeft(9));
    }
}
