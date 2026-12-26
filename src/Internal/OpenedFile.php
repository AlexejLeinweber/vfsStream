<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\ErroneousFile;
use Alein\VfsStream\File;
use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStream;

use const SEEK_SET;

/**
 * One open handle of a file: reads and writes its content and keeps the position of this handle, as the content
 * of a file is shared by all its handles.
 *
 * @internal
 */
final class OpenedFile
{
    private int $position = 0;
    /** an appending handle starts at the beginning, but writes to the end of the file wherever it is positioned */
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
        if ($this->fails('open')) {
            return;
        }

        $this->position = 0;
        $this->base->setLastAccessed(VfsStream::time());
    }

    public function openForAppend(): void
    {
        $this->appending = true;
        if ($this->fails('open')) {
            return;
        }

        $this->base->setLastAccessed(VfsStream::time());
    }

    public function openWithTruncate(): void
    {
        if ($this->fails('open')) {
            return;
        }

        $this->position = 0;
        $this->base->fileContent()->truncate(0);
        $this->base->setLastAccessed(VfsStream::time());
        $this->touchModificationTimes();
    }

    public function read(int $count): string
    {
        $this->restorePosition();
        if ($this->fails('read')) {
            $data = '';
        } else {
            $this->base->setLastAccessed(VfsStream::time());
            $data = $this->base->fileContent()->read($count);
        }

        $this->savePosition();

        return $data;
    }

    /** @return  int number of bytes written */
    public function write(string $data): int
    {
        $this->base->fileContent()->seek($this->writePosition(), SEEK_SET);
        if ($this->fails('write')) {
            $bytes = 0;
        } else {
            $this->touchModificationTimes();
            $bytes = $this->base->fileContent()->write($data);
        }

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
        if ($this->fails('truncate')) {
            return false;
        }

        $this->base->fileContent()->truncate($size);
        $this->touchModificationTimes();

        return true;
    }

    public function eof(): bool
    {
        $this->restorePosition();

        // an error counts as the end, see https://www.php.net/manual/en/function.feof.php
        return $this->fails('eof') || $this->base->fileContent()->eof();
    }

    public function position(): int
    {
        $this->restorePosition();
        $this->position = $this->fails('tell') ? 0 : $this->base->fileContent()->position();

        return $this->position;
    }

    public function seek(int $offset, int $whence): bool
    {
        if ($whence !== SEEK_SET) {
            $this->restorePosition();
        }

        $success = ! $this->fails('seek') && $this->base->fileContent()->seek($offset, $whence);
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
        return ! $this->fails('lock') && Locks::of($this->base)->lock($owner, $operation);
    }

    /** whether the file is an ErroneousFile that triggers an error for the action */
    private function fails(string $action): bool
    {
        return $this->base instanceof ErroneousFile && $this->base->triggerError($action);
    }

    private function touchModificationTimes(): void
    {
        $time = VfsStream::time();
        $this->base->setLastModified($time)->setLastAttributeModified($time);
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
