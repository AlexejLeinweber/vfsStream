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

use function is_object;
use function is_resource;
use function is_string;
use function spl_object_id;
use function stream_get_meta_data;
use function time;

use const LOCK_EX;
use const LOCK_NB;
use const LOCK_SH;
use const SEEK_END;
use const SEEK_SET;

/** @api */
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
        $this->content = new StringBasedFileContent('');

        parent::__construct($name, $permissions);
    }

    public function getType(): ContentType
    {
        return ContentType::File;
    }

    protected function getDefaultPermissions(): int
    {
        return 0666;
    }

    public function appliesTo(string $name): bool
    {
        return $this->name === $name;
    }

    /**
     * alias for withContent()
     *
     * @see     withContent()
     */
    public function setContent(string|FileContent $content): File
    {
        return $this->withContent($content);
    }

    /**
     * Setting content with this method does not change the time when the file
     * was last modified.
     */
    public function withContent(string|FileContent $content): File
    {
        $this->content = is_string($content) ? new StringBasedFileContent($content) : $content;

        return $this;
    }

    /**
     * Getting content does not change the time when the file
     * was last accessed.
     */
    public function getContent(): string
    {
        return $this->content->content();
    }

    /** @internal */
    public function getContentObject(): FileContent
    {
        return $this->content;
    }

    public function open(): void
    {
        $this->content->seek(0, SEEK_SET);
        $this->lastAccessed = time();
    }

    public function openForAppend(): void
    {
        $this->content->seek(0, SEEK_END);
        $this->lastAccessed = time();
    }

    public function openWithTruncate(): void
    {
        $this->open();
        $this->content->truncate(0);
        $time = time();
        $this->lastAccessed = $time;
        $this->lastModified = $time;
    }

    /**
     * Using this method changes the time when the file was last accessed.
     */
    public function read(int $count): string
    {
        $this->lastAccessed = time();

        return $this->content->read($count);
    }

    /**
     * Using this method changes the time when the file was last accessed.
     *
     * @internal  since 1.3.0
     */
    public function readUntilEnd(): string
    {
        $this->lastAccessed = time();

        return $this->content->readUntilEnd();
    }

    /**
     * Using this method changes the time when the file was last modified.
     *
     * @return  int     amount of written bytes
     */
    public function write(string $data): int
    {
        $this->lastModified = time();

        return $this->content->write($data);
    }

    public function truncate(int $size): bool
    {
        $this->content->truncate($size);
        $this->lastModified = time();

        return true;
    }

    public function eof(): bool
    {
        return $this->content->eof();
    }

    /** @internal  since 1.3.0 */
    public function getBytesRead(): int
    {
        return $this->content->bytesRead();
    }

    public function seek(int $offset, int $whence = SEEK_SET): bool
    {
        return $this->content->seek($offset, $whence);
    }

    public function size(): int
    {
        return $this->content->size();
    }

    /** @param resource|StreamWrapper $resource */
    public function lock($resource, int $operation): bool
    {
        if ((LOCK_NB & $operation) === LOCK_NB) {
            $operation -= LOCK_NB;
        }

        // call to lock file on the same file handler firstly releases the lock
        $this->unlock($resource);

        if ($operation === LOCK_EX) {
            if ($this->isLocked()) {
                return false;
            }

            $this->setExclusiveLock($resource);
        } elseif ($operation === LOCK_SH) {
            if ($this->hasExclusiveLock()) {
                return false;
            }

            $this->addSharedLock($resource);
        }

        return true;
    }

    /**
     * Removes lock from file acquired by given resource
     *
     * @param resource|StreamWrapper $resource
     */
    public function unlock($resource): void
    {
        if ($this->hasExclusiveLock($resource)) {
            $this->exclusiveLock = null;
        }

        if (! $this->hasSharedLock($resource)) {
            return;
        }

        unset($this->sharedLock[$this->getResourceId($resource)]);
    }

    /** @param resource|StreamWrapper $resource */
    protected function setExclusiveLock($resource): void
    {
        $this->exclusiveLock = $this->getResourceId($resource);
    }

    /** @param resource|StreamWrapper $resource */
    protected function addSharedLock($resource): void
    {
        $this->sharedLock[$this->getResourceId($resource)] = true;
    }

    /** @param resource|StreamWrapper $resource */
    public function isLocked($resource = null): bool
    {
        return $this->hasSharedLock($resource) || $this->hasExclusiveLock($resource);
    }

    /** @param resource|StreamWrapper $resource */
    public function hasSharedLock($resource = null): bool
    {
        if ($resource !== null) {
            return isset($this->sharedLock[$this->getResourceId($resource)]);
        }

        return $this->sharedLock !== [];
    }

    /** @param resource|StreamWrapper $resource */
    public function getResourceId($resource): string
    {
        $owner = is_resource($resource) ? stream_get_meta_data($resource)['wrapper_data'] : $resource;
        if (! is_object($owner)) {
            throw new VfsStreamException('Locks can only be held by streams opened through vfsStream.');
        }

        return (string) spl_object_id($owner);
    }

    /** @param resource|StreamWrapper $resource */
    public function hasExclusiveLock($resource = null): bool
    {
        if ($resource !== null) {
            return $this->exclusiveLock === $this->getResourceId($resource);
        }

        return $this->exclusiveLock !== null;
    }
}
