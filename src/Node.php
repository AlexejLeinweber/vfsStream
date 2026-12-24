<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

interface Node
{
    /** @deprecated use ContentType::File instead */
    public const ContentType TYPE_FILE = ContentType::File;

    /** @deprecated use ContentType::Directory instead */
    public const ContentType TYPE_DIR = ContentType::Directory;

    /** @deprecated use ContentType::Block instead */
    public const ContentType TYPE_BLOCK = ContentType::Block;

    public function getName(): string;

    public function rename(string $newName): void;

    /**
     * whether the path names this node or something below it
     */
    public function matchesPath(string $path): bool;

    public function getType(): ContentType;

    public function size(): int;

    public function setLastModified(int $filemtime): self;

    public function filemtime(): int;

    /**
     * adds content to given container
     *
     * @return static
     */
    public function at(Container $container): self;

    public function chmod(int $permissions): self;

    public function getPermissions(): int;

    public function isReadable(int $user, int $group): bool;

    public function isWritable(int $user, int $group): bool;

    public function isExecutable(int $user, int $group): bool;

    public function chown(int $user): self;

    public function isOwnedByUser(int $user): bool;

    public function getUser(): int;

    public function chgrp(int $group): self;

    public function isOwnedByGroup(int $group): bool;

    public function getGroup(): int;

    /** @internal  only to be set by parent */
    public function setParentPath(string $parentPath): void;

    /** @internal  only to be set by parent */
    public function removeParentPath(): void;

    public function path(): string;

    public function url(): string;
}
