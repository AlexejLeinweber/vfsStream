<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\ContentType;
use Alein\VfsStream\File;
use Alein\VfsStream\StreamWrapper;

use const SEEK_SET;

/**
 * Decorator for File to allow multiple instances of a file to be open.
 *
 * It works by tracking and restoring the position in the file for each specific
 * instance created, even though the underlying file is shared.
 *
 * @internal
 */
final class OpenedFile
{
    private int $position = 0;
    /** an appending handle writes to the end of the file, wherever it is positioned */
    private bool $appending = false;

    public function __construct(private readonly File $base)
    {
    }

    public function file(): File
    {
        return $this->base;
    }

    public function open(): void
    {
        $this->base->open();
    }

    public function openForAppend(): void
    {
        $this->appending = true;
        $this->base->openForAppend();
        $this->savePosition();
    }

    public function openWithTruncate(): void
    {
        $this->base->openWithTruncate();
        $this->savePosition();
    }

    public function read(int $count): string
    {
        $this->restorePosition();
        $data = $this->base->read($count);
        $this->savePosition();

        return $data;
    }

    public function readUntilEnd(): string
    {
        $this->restorePosition();
        $data = $this->base->readUntilEnd();
        $this->savePosition();

        return $data;
    }

    /** @return  int number of bytes written */
    public function write(string $data): int
    {
        $this->base->fileContent()->seek($this->writePosition(), SEEK_SET);
        $bytes = $this->base->write($data);
        $this->savePosition();

        return $bytes;
    }

    public function writePosition(): int
    {
        return $this->appending ? $this->base->size() : $this->position;
    }

    public function truncate(int $size): bool
    {
        $this->restorePosition();

        return $this->base->truncate($size);
    }

    public function eof(): bool
    {
        $this->restorePosition();

        return $this->base->eof();
    }

    public function position(): int
    {
        $this->restorePosition();

        $this->position = $this->base->position();

        return $this->position;
    }

    public function seek(int $offset, int $whence): bool
    {
        if ($whence !== SEEK_SET) {
            $this->restorePosition();
        }

        $success = $this->base->seek($offset, $whence);
        $this->savePosition();

        return $success;
    }

    public function size(): int
    {
        return $this->base->size();
    }

    /** @param resource|StreamWrapper $owner */
    public function lock($owner, int $operation): bool
    {
        return $this->base->lock($owner, $operation);
    }

    public function getType(): ContentType
    {
        return $this->base->getType();
    }

    public function filemtime(): int
    {
        return $this->base->filemtime();
    }

    public function fileatime(): int
    {
        return $this->base->fileatime();
    }

    public function filectime(): int
    {
        return $this->base->filectime();
    }

    public function getPermissions(): int
    {
        return $this->base->getPermissions();
    }

    public function isReadable(int $user, int $group): bool
    {
        return $this->base->isReadable($user, $group);
    }

    public function isWritable(int $user, int $group): bool
    {
        return $this->base->isWritable($user, $group);
    }

    public function isExecutable(int $user, int $group): bool
    {
        return $this->base->isExecutable($user, $group);
    }

    public function getOwner(): int
    {
        return $this->base->getOwner();
    }

    public function getGroup(): int
    {
        return $this->base->getGroup();
    }

    private function restorePosition(): void
    {
        $this->base->fileContent()->seek($this->position, SEEK_SET);
    }

    private function savePosition(): void
    {
        $this->position = $this->base->fileContent()->position();
    }
}
