<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @package  Alein\VfsStream
 */

namespace Alein\VfsStream;

use Alein\VfsStream\Content\FileContent;
use Alein\VfsStream\Content\StringBasedFileContent;
use Alein\VfsStream\Internal\Path;

use function clearstatcache;
use function is_object;
use function is_resource;
use function is_string;
use function spl_object_id;
use function stream_get_meta_data;

use const LOCK_EX;
use const LOCK_NB;
use const LOCK_SH;
use const SEEK_END;
use const SEEK_SET;

class File extends BaseNode
{
    private FileContent $content;
    /**
     * Resource id which exclusively locked this file
     */
    protected string|null $exclusiveLock = null;
    /**
     * Resources ids which currently holds shared lock to this file
     *
     * @var  array<string, bool>
     */
    protected array $sharedLock = [];

    public function __construct(string $name, int|null $permissions = null)
    {
        self::assertNotEmpty($name);
        $this->content = new StringBasedFileContent('');

        parent::__construct($name, $permissions);
    }

    public function rename(string $newName): void
    {
        self::assertNotEmpty($newName);

        parent::rename($newName);
    }

    private static function assertNotEmpty(string $name): void
    {
        if ($name === '') {
            throw new VfsStreamException('Name of a file can not be empty.');
        }
    }

    public function getType(): ContentType
    {
        return ContentType::File;
    }

    protected function getDefaultPermissions(): int
    {
        return 0666;
    }

    public function matchesPath(string $path): bool
    {
        return Path::equal($path, $this->name);
    }

    /**
     * Setting content with this method does not change the time when the file
     * was last modified.
     */
    public function setContent(string|FileContent $content): static
    {
        $this->content = is_string($content) ? new StringBasedFileContent($content) : $content;
        clearstatcache();

        return $this;
    }

    /**
     * Getting content does not change the time when the file
     * was last accessed.
     */
    public function content(): string
    {
        return $this->content->content();
    }

    /** @internal */
    public function fileContent(): FileContent
    {
        return $this->content;
    }

    public function open(): void
    {
        $this->content->seek(0, SEEK_SET);
        $this->lastAccessed = VfsStream::time();
    }

    public function openForAppend(): void
    {
        $this->content->seek(0, SEEK_END);
        $this->lastAccessed = VfsStream::time();
    }

    public function openWithTruncate(): void
    {
        $this->open();
        $this->content->truncate(0);
        $this->touchModificationTimes();
    }

    /**
     * Using this method changes the time when the file was last accessed.
     */
    public function read(int $count): string
    {
        $this->lastAccessed = VfsStream::time();

        return $this->content->read($count);
    }

    /**
     * Using this method changes the time when the file was last accessed.
     *
     * @internal
     */
    public function readUntilEnd(): string
    {
        $this->lastAccessed = VfsStream::time();

        return $this->content->readUntilEnd();
    }

    /**
     * Using this method changes the time when the file was last modified.
     *
     * @return  int     amount of written bytes
     */
    public function write(string $data): int
    {
        $this->touchModificationTimes();

        return $this->content->write($data);
    }

    public function truncate(int $size): bool
    {
        $this->content->truncate($size);
        $this->touchModificationTimes();

        return true;
    }

    public function eof(): bool
    {
        return $this->content->eof();
    }

    /** @internal */
    public function position(): int
    {
        return $this->content->position();
    }

    public function seek(int $offset, int $whence = SEEK_SET): bool
    {
        return $this->content->seek($offset, $whence);
    }

    public function size(): int
    {
        return $this->content->size();
    }

    /** @param resource|StreamWrapper $owner */
    public function lock($owner, int $operation): bool
    {
        if ((LOCK_NB & $operation) === LOCK_NB) {
            $operation -= LOCK_NB;
        }

        // call to lock file on the same file handler firstly releases the lock
        $this->unlock($owner);

        if ($operation === LOCK_EX) {
            if ($this->isLocked()) {
                return false;
            }

            $this->setExclusiveLock($owner);
        } elseif ($operation === LOCK_SH) {
            if ($this->hasExclusiveLock()) {
                return false;
            }

            $this->addSharedLock($owner);
        }

        return true;
    }

    /**
     * Removes lock from file acquired by given resource
     *
     * @param resource|StreamWrapper $owner
     */
    public function unlock($owner): void
    {
        if ($this->hasExclusiveLock($owner)) {
            $this->exclusiveLock = null;
        }

        if (! $this->hasSharedLock($owner)) {
            return;
        }

        unset($this->sharedLock[$this->getResourceId($owner)]);
    }

    /** @param resource|StreamWrapper $owner */
    protected function setExclusiveLock($owner): void
    {
        $this->exclusiveLock = $this->getResourceId($owner);
    }

    /** @param resource|StreamWrapper $owner */
    protected function addSharedLock($owner): void
    {
        $this->sharedLock[$this->getResourceId($owner)] = true;
    }

    /** @param resource|StreamWrapper $owner */
    public function isLocked($owner = null): bool
    {
        return $this->hasSharedLock($owner) || $this->hasExclusiveLock($owner);
    }

    /** @param resource|StreamWrapper $owner */
    public function hasSharedLock($owner = null): bool
    {
        if ($owner !== null) {
            return isset($this->sharedLock[$this->getResourceId($owner)]);
        }

        return $this->sharedLock !== [];
    }

    /** @param resource|StreamWrapper $owner */
    public function getResourceId($owner): string
    {
        $wrapper = is_resource($owner) ? stream_get_meta_data($owner)['wrapper_data'] ?? null : $owner;
        if (! is_object($wrapper)) {
            throw new VfsStreamException('Locks can only be held by streams opened through vfsStream.');
        }

        return (string) spl_object_id($wrapper);
    }

    /** @param resource|StreamWrapper $owner */
    public function hasExclusiveLock($owner = null): bool
    {
        if ($owner !== null) {
            return $this->exclusiveLock === $this->getResourceId($owner);
        }

        return $this->exclusiveLock !== null;
    }
}
