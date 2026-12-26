<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests\Internal;

use Alein\VfsStream\File;
use Alein\VfsStream\Internal\Locks;
use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\Tests\CapturesErrors;
use Alein\VfsStream\VfsStreamException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function fopen;

use const LOCK_EX;
use const LOCK_NB;
use const LOCK_SH;
use const LOCK_UN;

class LocksTestCase extends TestCase
{
    use CapturesErrors;

    private File $file;
    private Locks $locks;

    protected function setUp(): void
    {
        $this->file = new File('foo');
        $this->locks = Locks::of($this->file);
    }

    #[Test]
    public function belongToTheirFile(): void
    {
        self::assertSame($this->locks, Locks::of($this->file));
        self::assertNotSame($this->locks, Locks::of(new File('foo')));
    }

    #[Test]
    public function lockIgnoresNonBlockingFlag(): void
    {
        $owner = new StreamWrapper();

        self::assertTrue($this->locks->lock($owner, LOCK_EX | LOCK_NB));
        self::assertTrue($this->file->hasExclusiveLock($owner));
    }

    #[Test]
    public function sharedLocksOfSeveralOwnersCoexist(): void
    {
        $first = new StreamWrapper();
        $second = new StreamWrapper();

        self::assertTrue($this->locks->lock($first, LOCK_SH));
        self::assertTrue($this->locks->lock($second, LOCK_SH));
        self::assertTrue($this->file->hasSharedLock($first));
        self::assertTrue($this->file->hasSharedLock($second));
        self::assertFalse($this->file->hasExclusiveLock());
    }

    #[Test]
    public function exclusiveLockFailsWhileAnotherOwnerHoldsALock(): void
    {
        $first = new StreamWrapper();
        $second = new StreamWrapper();
        $this->locks->lock($first, LOCK_SH);

        self::assertFalse($this->locks->lock($second, LOCK_EX));
    }

    #[Test]
    public function unlockReleasesOnlyTheLockOfItsOwner(): void
    {
        $first = new StreamWrapper();
        $second = new StreamWrapper();
        $this->locks->lock($first, LOCK_SH);
        $this->locks->lock($second, LOCK_SH);

        $this->locks->lock($first, LOCK_UN);

        self::assertFalse($this->file->isLocked($first));
        self::assertTrue($this->file->isLocked($second));
    }

    #[Test]
    public function streamNotOpenedThroughVfsStreamCanNotHoldLock(): void
    {
        $this->expectException(VfsStreamException::class);

        $this->locks->lock(fopen('php://memory', 'rb'), LOCK_SH);
    }

    #[Test]
    public function streamNotOpenedThroughVfsStreamIsRejectedWithoutWarning(): void
    {
        $stream = fopen('php://memory', 'rb');

        $error = self::captureLastError(function () use ($stream): void {
            try {
                $this->file->isLocked($stream);
            } catch (VfsStreamException) {
            }
        });

        self::assertNull($error);
    }
}
