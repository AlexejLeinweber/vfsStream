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
use function str_contains;
use function strlen;
use function strncmp;
use function time;

abstract class BaseNode implements Node
{
    protected int $lastAccessed;
    protected int $lastAttributeModified;
    protected int $lastModified;
    protected int $permissions;
    protected int $user;
    protected int $group;
    private string|null $parentPath = null;

    public function __construct(protected string $name, int|null $permissions = null)
    {
        self::assertValidName($name);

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
        self::assertValidName($newName);

        $this->name = $newName;
    }

    private static function assertValidName(string $name): void
    {
        if (str_contains($name, '/')) {
            throw new VfsStreamException('Name can not contain /.');
        }
    }

    protected function touchModificationTimes(): void
    {
        $time = time();
        $this->lastAttributeModified = $time;
        $this->lastModified = $time;
        clearstatcache();
    }

    public function matchesPath(string $path): bool
    {
        if ($path === $this->name) {
            return true;
        }

        $prefix = $this->name . '/';

        return strncmp($prefix, $path, strlen($prefix)) === 0;
    }

    public function setLastModified(int $filemtime): Node
    {
        $this->lastModified = $filemtime;
        clearstatcache();

        return $this;
    }

    public function filemtime(): int
    {
        return $this->lastModified;
    }

    public function setLastAccessed(int $fileatime): Node
    {
        $this->lastAccessed = $fileatime;
        clearstatcache();

        return $this;
    }

    public function fileatime(): int
    {
        return $this->lastAccessed;
    }

    public function setLastAttributeModified(int $filectime): Node
    {
        $this->lastAttributeModified = $filectime;
        clearstatcache();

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
        clearstatcache();

        return $this;
    }

    public function isOwnedBy(int $user): bool
    {
        return $this->user === $user;
    }

    public function getOwner(): int
    {
        return $this->user;
    }

    public function chgrp(int $group): Node
    {
        $this->group = $group;
        $this->lastAttributeModified = time();
        clearstatcache();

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
