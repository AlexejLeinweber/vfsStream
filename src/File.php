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
use Alein\VfsStream\Internal\Locks;
use Alein\VfsStream\Internal\Path;

use function clearstatcache;
use function is_string;

class File extends BaseNode
{
    private FileContent $content;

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

    public function fileContent(): FileContent
    {
        return $this->content;
    }

    public function size(): int
    {
        return $this->content->size();
    }

    /**
     * whether a handle holds a lock acquired with flock(), the given one or any
     *
     * @param resource|StreamWrapper|null $owner
     */
    public function isLocked($owner = null): bool
    {
        return Locks::of($this)->isLocked($owner);
    }

    /** @param resource|StreamWrapper|null $owner */
    public function hasSharedLock($owner = null): bool
    {
        return Locks::of($this)->hasSharedLock($owner);
    }

    /** @param resource|StreamWrapper|null $owner */
    public function hasExclusiveLock($owner = null): bool
    {
        return Locks::of($this)->hasExclusiveLock($owner);
    }
}
