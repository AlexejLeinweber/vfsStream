<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\AccessMode;
use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStream;

use function max;
use function min;
use function substr;

/**
 * A file opened through the stream wrapper, restricted to its access mode and
 * the quota of the file system.
 *
 * @internal
 */
final class FileStream
{
    private bool $lastReadReturnedData = false;

    public function __construct(
        private readonly OpenedFile $file,
        private readonly AccessMode $mode,
        private readonly FileSystem $fileSystem,
    ) {
    }

    public function read(int $count): string
    {
        if (
            ! $this->mode->allowsReading()
            || ! $this->file->isReadable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())
        ) {
            return '';
        }

        $data = $this->file->read($count);
        $this->lastReadReturnedData = $data !== '';

        return $data;
    }

    /** @return int amount of bytes written */
    public function write(string $data): int
    {
        if (
            ! $this->mode->allowsWriting()
            || ! $this->file->isWritable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())
        ) {
            return 0;
        }

        if ($this->fileSystem->isQuotaLimited()) {
            $writableBytes = $this->file->size() + $this->fileSystem->spaceLeft() - $this->file->writePosition();
            $data = substr($data, 0, max(0, $writableBytes));
        }

        return $this->file->write($data);
    }

    public function truncate(int $size): bool
    {
        if (
            ! $this->mode->allowsWriting()
            || ! $this->file->isWritable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())
        ) {
            return false;
        }

        if ($this->fileSystem->isQuotaLimited() && $this->file->size() < $size) {
            $spaceLeft = $this->fileSystem->spaceLeft();
            if ($spaceLeft === 0) {
                return false;
            }

            $size = min($size, $this->file->size() + $spaceLeft);
        }

        return $this->file->truncate($size);
    }

    /**
     * Like a native file, the end is only reported once a read found no more data: PHP stops reading
     * from a stream for good after it reported its end, and another handle may still append data.
     */
    public function eof(): bool
    {
        return $this->file->eof() && ! $this->lastReadReturnedData;
    }

    public function position(): int
    {
        return $this->file->position();
    }

    public function seek(int $offset, int $whence): bool
    {
        $this->lastReadReturnedData = false;

        return $this->file->seek($offset, $whence);
    }

    /** @return array<int|string, int>|false */
    public function stat(): array|false
    {
        return Stat::of($this->file->file());
    }

    public function lock(StreamWrapper $owner, int $operation): bool
    {
        return $this->file->lock($owner, $operation);
    }
}
