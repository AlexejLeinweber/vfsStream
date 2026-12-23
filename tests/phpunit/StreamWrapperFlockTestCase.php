<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Container;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function fclose;
use function file_put_contents;
use function flock;
use function fopen;

use const LOCK_EX;
use const LOCK_NB;
use const LOCK_SH;
use const LOCK_UN;

/**
 * Test for flock() implementation.
 */
class StreamWrapperFlockTestCase extends TestCase
{
    /**
     * root directory
     */
    private Container $root;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->root = VfsStream::setup();
    }

    #[Test]
    public function fileIsNotLockedByDefault(): void
    {
        self::assertFalse(VfsStream::newFile('foo.txt')->isLocked());
    }

    #[Test]
    public function streamIsNotLockedByDefault(): void
    {
        file_put_contents(VfsStream::url('root/foo.txt'), 'content');
        self::assertFalse($this->root->getChild('foo.txt')->isLocked());
    }

    #[Test]
    public function canAquireSharedLock(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        self::assertTrue(flock($fp, LOCK_SH));
        self::assertTrue($file->isLocked());
        self::assertTrue($file->hasSharedLock());
        self::assertFalse($file->hasExclusiveLock());
        fclose($fp);
    }

    #[Test]
    public function canAquireSharedLockWithNonBlockingFlockCall(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        self::assertTrue(flock($fp, LOCK_SH | LOCK_NB));
        self::assertTrue($file->isLocked());
        self::assertTrue($file->hasSharedLock());
        self::assertFalse($file->hasExclusiveLock());
        fclose($fp);
    }

    #[Test]
    public function canAquireEclusiveLock(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        self::assertTrue(flock($fp, LOCK_EX));
        self::assertTrue($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertTrue($file->hasExclusiveLock());
        fclose($fp);
    }

    #[Test]
    public function canAquireEclusiveLockWithNonBlockingFlockCall(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        self::assertTrue(flock($fp, LOCK_EX | LOCK_NB));
        self::assertTrue($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertTrue($file->hasExclusiveLock());
        fclose($fp);
    }

    #[Test]
    public function canRemoveLock(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp, LOCK_EX);
        self::assertTrue(flock($fp, LOCK_UN));
        self::assertFalse($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertFalse($file->hasExclusiveLock());
        fclose($fp);
    }

    #[Test]
    public function canRemoveLockWhenNotLocked(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        self::assertTrue(flock($fp, LOCK_UN));
        self::assertFalse($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertFalse($file->hasSharedLock($fp));
        self::assertFalse($file->hasExclusiveLock());
        self::assertFalse($file->hasExclusiveLock($fp));
        fclose($fp);
    }

    #[Test]
    public function canRemoveSharedLockWithoutRemovingSharedLockOnOtherFileHandler(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp1 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $fp2 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp1, LOCK_SH);
        $file->lock($fp2, LOCK_SH);
        self::assertTrue(flock($fp1, LOCK_UN));
        self::assertTrue($file->hasSharedLock());
        self::assertFalse($file->hasSharedLock($fp1));
        self::assertTrue($file->hasSharedLock($fp2));
        fclose($fp1);
        fclose($fp2);
    }

    #[Test]
    public function canNotRemoveSharedLockAcquiredOnOtherFileHandler(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp1 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $fp2 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp1, LOCK_SH);
        self::assertTrue(flock($fp2, LOCK_UN));
        self::assertTrue($file->isLocked());
        self::assertTrue($file->hasSharedLock());
        self::assertFalse($file->hasExclusiveLock());
        fclose($fp1);
        fclose($fp2);
    }

    #[Test]
    public function canNotRemoveExlusiveLockAcquiredOnOtherFileHandler(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp1 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $fp2 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp1, LOCK_EX);
        self::assertTrue(flock($fp2, LOCK_UN));
        self::assertTrue($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertTrue($file->hasExclusiveLock());
        fclose($fp1);
        fclose($fp2);
    }

    #[Test]
    public function canRemoveLockWithNonBlockingFlockCall(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp, LOCK_EX);
        self::assertTrue(flock($fp, LOCK_UN | LOCK_NB));
        self::assertFalse($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertFalse($file->hasExclusiveLock());
        fclose($fp);
    }

    #[Test]
    public function canNotAquireExclusiveLockIfAlreadyExclusivelyLockedOnOtherFileHandler(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp1 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $fp2 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp1, LOCK_EX);
        self::assertFalse(flock($fp2, LOCK_EX + LOCK_NB));
        self::assertTrue($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertTrue($file->hasExclusiveLock());
        self::assertTrue($file->hasExclusiveLock($fp1));
        self::assertFalse($file->hasExclusiveLock($fp2));
        fclose($fp1);
        fclose($fp2);
    }

    #[Test]
    public function canAquireExclusiveLockIfAlreadySelfExclusivelyLocked(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp, LOCK_EX);
        self::assertTrue(flock($fp, LOCK_EX + LOCK_NB));
        self::assertTrue($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertTrue($file->hasExclusiveLock());
        fclose($fp);
    }

    #[Test]
    public function canNotAquireExclusiveLockIfAlreadySharedLockedOnOtherFileHandler(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp1 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $fp2 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp1, LOCK_SH);
        self::assertFalse(flock($fp2, LOCK_EX));
        self::assertTrue($file->isLocked());
        self::assertTrue($file->hasSharedLock());
        self::assertFalse($file->hasExclusiveLock());
        fclose($fp1);
        fclose($fp2);
    }

    #[Test]
    public function canAquireExclusiveLockIfAlreadySelfSharedLocked(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp, LOCK_SH);
        self::assertTrue(flock($fp, LOCK_EX));
        self::assertTrue($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertTrue($file->hasExclusiveLock());
        fclose($fp);
    }

    #[Test]
    public function canNotAquireSharedLockIfAlreadyExclusivelyLockedOnOtherFileHandler(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp1 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $fp2 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp1, LOCK_EX);
        self::assertFalse(flock($fp2, LOCK_SH + LOCK_NB));
        self::assertTrue($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertTrue($file->hasExclusiveLock());
        fclose($fp1);
        fclose($fp2);
    }

    #[Test]
    public function canAquireSharedLockIfAlreadySelfExclusivelyLocked(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp, LOCK_EX);
        self::assertTrue(flock($fp, LOCK_SH + LOCK_NB));
        self::assertTrue($file->isLocked());
        self::assertTrue($file->hasSharedLock());
        self::assertFalse($file->hasExclusiveLock());
        fclose($fp);
    }

    #[Test]
    public function canAquireSharedLockIfAlreadySelfSharedLocked(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp, LOCK_SH);
        self::assertTrue(flock($fp, LOCK_SH));
        self::assertTrue($file->isLocked());
        self::assertTrue($file->hasSharedLock());
        self::assertFalse($file->hasExclusiveLock());
        fclose($fp);
    }

    #[Test]
    public function canAquireSharedLockIfAlreadySharedLockedOnOtherFileHandler(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp1 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $fp2 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp1, LOCK_SH);
        self::assertTrue(flock($fp2, LOCK_SH));
        self::assertTrue($file->isLocked());
        self::assertTrue($file->hasSharedLock());
        self::assertTrue($file->hasSharedLock($fp1));
        self::assertTrue($file->hasSharedLock($fp2));
        self::assertFalse($file->hasExclusiveLock());
        fclose($fp1);
        fclose($fp2);
    }

    #[Test]
    public function removesExclusiveLockOnStreamClose(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp, LOCK_EX);
        fclose($fp);
        self::assertFalse($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertFalse($file->hasExclusiveLock());
    }

    #[Test]
    public function removesSharedLockOnStreamClose(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp, LOCK_SH);
        fclose($fp);
        self::assertFalse($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertFalse($file->hasExclusiveLock());
    }

    #[Test]
    public function notRemovesExclusiveLockOnStreamCloseIfExclusiveLockAcquiredOnOtherFileHandler(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp1 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $fp2 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp2, LOCK_EX);
        fclose($fp1);
        self::assertTrue($file->isLocked());
        self::assertFalse($file->hasSharedLock());
        self::assertTrue($file->hasExclusiveLock());
        self::assertTrue($file->hasExclusiveLock($fp2));
        fclose($fp2);
    }

    #[Test]
    public function notRemovesSharedLockOnStreamCloseIfSharedLockAcquiredOnOtherFileHandler(): void
    {
        $file = VfsStream::newFile('foo.txt')->at($this->root);
        $fp1 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $fp2 = fopen(VfsStream::url('root/foo.txt'), 'rb');
        $file->lock($fp2, LOCK_SH);
        fclose($fp1);
        self::assertTrue($file->isLocked());
        self::assertTrue($file->hasSharedLock());
        self::assertTrue($file->hasSharedLock($fp2));
        self::assertFalse($file->hasExclusiveLock());
        fclose($fp2);
    }
}
