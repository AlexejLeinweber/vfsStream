<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Content;

use function strlen;
use function substr;

use const SEEK_CUR;
use const SEEK_END;
use const SEEK_SET;

abstract class SeekableFileContent implements FileContent
{
    private int $offset = 0;

    public function read(int $count): string
    {
        $data = $this->doRead($this->offset, $count);
        $this->offset += strlen($data);

        return $data;
    }

    abstract protected function doRead(int $offset, int $count): string;

    public function seek(int $offset, int $whence): bool
    {
        $newOffset = $this->offset;
        switch ($whence) {
            case SEEK_CUR:
                $newOffset += $offset;
                break;

            case SEEK_END:
                $newOffset = $this->size() + $offset;
                break;

            case SEEK_SET:
                $newOffset = $offset;
                break;

            default:
                return false;
        }

        if ($newOffset < 0) {
            return false;
        }

        $this->offset = $newOffset;

        return true;
    }

    public function eof(): bool
    {
        return $this->size() <= $this->offset;
    }

    /** @return  int     amount of written bytes */
    public function write(string $data): int
    {
        $dataLength = strlen($data);
        if ($dataLength === 0) {
            return 0;
        }

        $this->doWrite($data, $this->offset, $dataLength);
        $this->offset += $dataLength;

        return $dataLength;
    }

    abstract protected function doWrite(string $data, int $offset, int $length): void;

    /** @internal */
    public function position(): int
    {
        return $this->offset;
    }

    /** @internal */
    public function readUntilEnd(): string
    {
        return substr($this->content(), $this->offset);
    }
}
