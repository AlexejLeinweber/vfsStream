<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\File;
use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStreamException;
use WeakMap;

use function is_object;
use function is_resource;
use function spl_object_id;
use function stream_get_meta_data;

use const LOCK_EX;
use const LOCK_NB;
use const LOCK_SH;

/**
 * The flock() locks that the open handles hold on one file.
 *
 * @internal
 */
final class Locks
{
    /** @var WeakMap<File, self>|null */
    private static WeakMap|null $locks = null;
    private string|null $exclusiveLock = null;
    /** @var array<string, true> */
    private array $sharedLocks = [];

    public static function of(File $file): self
    {
        self::$locks ??= new WeakMap();

        return self::$locks[$file] ??= new self();
    }

    /** @param resource|StreamWrapper $owner */
    public function lock($owner, int $operation): bool
    {
        $operation &= ~LOCK_NB;

        // locking again through the same handle first releases the lock it holds
        $this->unlock($owner);

        if ($operation === LOCK_EX) {
            if ($this->isLocked()) {
                return false;
            }

            $this->exclusiveLock = self::ownerId($owner);
        } elseif ($operation === LOCK_SH) {
            if ($this->hasExclusiveLock()) {
                return false;
            }

            $this->sharedLocks[self::ownerId($owner)] = true;
        }

        return true;
    }

    /** @param resource|StreamWrapper $owner */
    public function unlock($owner): void
    {
        $id = self::ownerId($owner);
        if ($this->exclusiveLock === $id) {
            $this->exclusiveLock = null;
        }

        unset($this->sharedLocks[$id]);
    }

    /** @param resource|StreamWrapper|null $owner */
    public function isLocked($owner = null): bool
    {
        return $this->hasSharedLock($owner) || $this->hasExclusiveLock($owner);
    }

    /** @param resource|StreamWrapper|null $owner */
    public function hasSharedLock($owner = null): bool
    {
        return $owner === null ? $this->sharedLocks !== [] : isset($this->sharedLocks[self::ownerId($owner)]);
    }

    /** @param resource|StreamWrapper|null $owner */
    public function hasExclusiveLock($owner = null): bool
    {
        return $owner === null ? $this->exclusiveLock !== null : $this->exclusiveLock === self::ownerId($owner);
    }

    /** @param resource|StreamWrapper $owner */
    private static function ownerId($owner): string
    {
        $wrapper = is_resource($owner) ? stream_get_meta_data($owner)['wrapper_data'] ?? null : $owner;
        if (! is_object($wrapper)) {
            throw new VfsStreamException('Locks can only be held by streams opened through vfsStream.');
        }

        return (string) spl_object_id($wrapper);
    }
}
