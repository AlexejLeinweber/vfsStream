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

abstract class BaseNode implements Node
{
    private const int READ = 04;
    private const int WRITE = 02;
    private const int EXECUTE = 01;

    /** Positions of the permission bits of owner, group and others within the permissions */
    private const int OWNER_OFFSET = 6;
    private const int GROUP_OFFSET = 3;
    private const int OTHERS_OFFSET = 0;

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

        $time = VfsStream::time();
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
        $time = VfsStream::time();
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

    public function setLastModified(int $filemtime): static
    {
        $this->lastModified = $filemtime;
        clearstatcache();

        return $this;
    }

    public function filemtime(): int
    {
        return $this->lastModified;
    }

    public function setLastAccessed(int $fileatime): static
    {
        $this->lastAccessed = $fileatime;
        clearstatcache();

        return $this;
    }

    public function fileatime(): int
    {
        return $this->lastAccessed;
    }

    public function setLastAttributeModified(int $filectime): static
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
     */
    public function at(Container $container): static
    {
        $container->addChild($this);

        return $this;
    }

    public function chmod(int $permissions): static
    {
        $this->permissions = $permissions;
        $this->lastAttributeModified = VfsStream::time();
        clearstatcache();

        return $this;
    }

    public function getPermissions(): int
    {
        return $this->permissions;
    }

    public function isReadable(int $user, int $group): bool
    {
        return $this->permits(self::READ, $user, $group);
    }

    public function isWritable(int $user, int $group): bool
    {
        return $this->permits(self::WRITE, $user, $group);
    }

    public function isExecutable(int $user, int $group): bool
    {
        return $this->permits(self::EXECUTE, $user, $group);
    }

    /**
     * Only the permissions of the first class the user belongs to count, like for a native file: an owner without
     * read permission can not read, even if the group may.
     */
    private function permits(int $access, int $user, int $group): bool
    {
        $offset = match (true) {
            $this->user === $user => self::OWNER_OFFSET,
            $this->group === $group => self::GROUP_OFFSET,
            default => self::OTHERS_OFFSET,
        };

        return ($this->permissions & ($access << $offset)) !== 0;
    }

    public function chown(int $user): static
    {
        $this->user = $user;
        $this->lastAttributeModified = VfsStream::time();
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

    public function chgrp(int $group): static
    {
        $this->group = $group;
        $this->lastAttributeModified = VfsStream::time();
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
