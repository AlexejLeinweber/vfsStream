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
use Alein\VfsStream\ContentType;
use Alein\VfsStream\OpenedFile;
use Alein\VfsStream\vfsStream;
use Alein\VfsStream\vfsStreamWrapper;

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
            || ! $this->file->isReadable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())
        ) {
            return '';
        }

        return $this->file->read($count);
    }

    /** @return int amount of bytes written */
    public function write(string $data): int
    {
        if (
            ! $this->mode->allowsWriting()
            || ! $this->file->isWritable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())
        ) {
            return 0;
        }

        if ($this->fileSystem->isQuotaLimited()) {
            $data = substr($data, 0, $this->fileSystem->spaceLeft());
        }

        return $this->file->write($data);
    }

    public function truncate(int $size): bool
    {
        if (
            ! $this->mode->allowsWriting()
            || ! $this->file->isWritable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())
            || $this->file->getType() !== ContentType::File
        ) {
            return false;
        }

        if ($this->fileSystem->isQuotaLimited() && $this->file->size() < $size) {
            $spaceLeft = $this->fileSystem->spaceLeft();
            if ($spaceLeft === 0) {
                return false;
            }

            $size = min($size, $spaceLeft);
        }

        return $this->file->truncate($size);
    }

    public function eof(): bool
    {
        return $this->file->eof();
    }

    public function tell(): int
    {
        return $this->file->getBytesRead();
    }

    public function seek(int $offset, int $whence): bool
    {
        return $this->file->seek($offset, $whence);
    }

    /** @return array<int|string, int>|false */
    public function stat(): array|false
    {
        return Stat::of($this->file->getBaseFile());
    }

    public function lock(vfsStreamWrapper $owner, int $operation): bool
    {
        return $this->file->lock($owner, $operation);
    }
}
