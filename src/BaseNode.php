<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

use function clearstatcache;
use function strlen;
use function strncmp;
use function strstr;
use function time;

abstract class BaseNode implements Node
{
    protected ContentType $type;
    protected int $lastAccessed;
    protected int $lastAttributeModified;
    protected int $lastModified;
    protected int $permissions;
    protected int $user;
    protected int $group;
    private string|null $parentPath = null;

    public function __construct(protected string $name, int|null $permissions = null)
    {
        if (strstr($name, '/') !== false) {
            throw new VfsStreamException('Name can not contain /.');
        }

        $time = time();
        if ($permissions === null) {
            $permissions = $this->getDefaultPermissions() & ~VfsStream::umask();
        }

        $this->lastAccessed = $time;
        $this->lastAttributeModified = $time;
        $this->lastModified = $time;
        $this->permissions = $permissions;
        $this->user = VfsStream::getCurrentUser();
        $this->group = VfsStream::getCurrentGroup();
    }

    abstract protected function getDefaultPermissions(): int;

    public function getName(): string
    {
        return $this->name;
    }

    public function rename(string $newName): void
    {
        if (strstr($newName, '/') !== false) {
            throw new VfsStreamException('Name can not contain /.');
        }

        $this->name = $newName;
    }

    public function appliesTo(string $name): bool
    {
        if ($name === $this->name) {
            return true;
        }

        $segment_name = $this->name . '/';

        return strncmp($segment_name, $name, strlen($segment_name)) === 0;
    }

    public function getType(): ContentType
    {
        return $this->type;
    }

    /**
     * sets the last modification time of the stream content
     */
    public function lastModified(int $filemtime): Node
    {
        $this->lastModified = $filemtime;

        return $this;
    }

    public function filemtime(): int
    {
        return $this->lastModified;
    }

    /**
     * sets last access time of the stream content
     */
    public function lastAccessed(int $fileatime): Node
    {
        $this->lastAccessed = $fileatime;

        return $this;
    }

    public function fileatime(): int
    {
        return $this->lastAccessed;
    }

    /**
     * sets the last attribute modification time of the stream content
     */
    public function lastAttributeModified(int $filectime): Node
    {
        $this->lastAttributeModified = $filectime;

        return $this;
    }

    public function filectime(): int
    {
        return $this->lastAttributeModified;
    }

    /**
     * adds content to given container
     *
     * @return static
     */
    public function at(Container $container): Node
    {
        $container->addChild($this);

        return $this;
    }

    public function chmod(int $permissions): Node
    {
        $this->permissions = $permissions;
        $this->lastAttributeModified = time();
        clearstatcache();

        return $this;
    }

    public function getPermissions(): int
    {
        return $this->permissions;
    }

    public function isReadable(int $user, int $group): bool
    {
        if ($this->user === $user) {
            $check = 0400;
        } elseif ($this->group === $group) {
            $check = 0040;
        } else {
            $check = 0004;
        }

        return (bool) ($this->permissions & $check);
    }

    public function isWritable(int $user, int $group): bool
    {
        if ($this->user === $user) {
            $check = 0200;
        } elseif ($this->group === $group) {
            $check = 0020;
        } else {
            $check = 0002;
        }

        return (bool) ($this->permissions & $check);
    }

    public function isExecutable(int $user, int $group): bool
    {
        if ($this->user === $user) {
            $check = 0100;
        } elseif ($this->group === $group) {
            $check = 0010;
        } else {
            $check = 0001;
        }

        return (bool) ($this->permissions & $check);
    }

    public function chown(int $user): Node
    {
        $this->user = $user;
        $this->lastAttributeModified = time();

        return $this;
    }

    public function isOwnedByUser(int $user): bool
    {
        return $this->user === $user;
    }

    public function getUser(): int
    {
        return $this->user;
    }

    public function chgrp(int $group): Node
    {
        $this->group = $group;
        $this->lastAttributeModified = time();

        return $this;
    }

    public function isOwnedByGroup(int $group): bool
    {
        return $this->group === $group;
    }

    public function getGroup(): int
    {
        return $this->group;
    }

    /** @internal  only to be set by parent */
    public function setParentPath(string $parentPath): void
    {
        $this->parentPath = $parentPath;
    }

    /** @internal  only to be set by parent */
    public function removeParentPath(): void
    {
        $this->parentPath = null;
    }

    public function path(): string
    {
        if ($this->parentPath === null) {
            return $this->name;
        }

        return $this->parentPath . '/' . $this->name;
    }

    public function url(): string
    {
        return VfsStream::url($this->path());
    }
}
