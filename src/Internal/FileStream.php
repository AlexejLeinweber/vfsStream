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

use function max;
use function min;
use function strlen;
use function substr;
use function trigger_error;

use const E_USER_NOTICE;

/**
 * A file opened through the stream wrapper, restricted to its access mode and
 * the quota of the file system.
 *
 * Permissions are checked when the file is opened, not on each access: like a native handle, the stream
 * keeps the access it was opened with.
 *
 * @internal
 */
final class FileStream
{
    private bool $lastReadFoundNoData = false;

    public function __construct(
        private readonly OpenedFile $file,
        private readonly AccessMode $mode,
        private readonly FileSystem $fileSystem,
    ) {
    }

    /** @return string|false false when the stream was not opened for reading */
    public function read(int $count): string|false
    {
        if (! $this->mode->allowsReading()) {
            trigger_error(
                'fread(): Read of ' . $count . ' bytes failed with errno=9 Bad file descriptor',
                E_USER_NOTICE,
            );

            return false;
        }

        $data = $this->file->read($count);
        $this->lastReadFoundNoData = $data === '';

        return $data;
    }

    /** @return int|false amount of bytes written, false when the stream was not opened for writing */
    public function write(string $data): int|false
    {
        if (! $this->mode->allowsWriting()) {
            trigger_error(
                'fwrite(): Write of ' . strlen($data) . ' bytes failed with errno=9 Bad file descriptor',
                E_USER_NOTICE,
            );

            return false;
        }

        if ($this->fileSystem->isQuotaLimited()) {
            $writableBytes = $this->file->size() + $this->fileSystem->spaceLeft() - $this->file->writePosition();
            $data = substr($data, 0, max(0, $writableBytes));
        }

        return $this->file->write($data);
    }

    public function truncate(int $size): bool
    {
        if (! $this->mode->allowsWriting()) {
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
        if (! $this->file->eof()) {
            return false;
        }

        // an end the file reports before its last byte is a failure, which counts as the end right away
        return $this->lastReadFoundNoData || $this->file->position() < $this->file->size();
    }

    public function position(): int
    {
        return $this->file->position();
    }

    public function seek(int $offset, int $whence): bool
    {
        $this->lastReadFoundNoData = false;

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
