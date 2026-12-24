<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Content;

use function array_filter;
use function array_keys;
use function substr;

/**
 * File content implementation to mock large files.
 *
 * When content is written via write() the data will be written into the
 * positions according to the current offset.
 * When content is read via read() it will use the already written data. If no
 * data is written at the offsets to read those offsets will be filled with
 * spaces.
 * Please note that accessing the whole content via content() will deliver a
 * string with the length of the originally defined size. It is not advisable to
 * do so with large sizes, except you have enough memory and time. :-)
 */
final class LargeFileContent extends SeekableFileContent implements FileContent
{
    /** @var array<int, string> bytes written so far, keyed by their offset */
    private array $content = [];

    /** @param  int $size file size in bytes */
    public function __construct(private int $size)
    {
    }

    public static function withKilobytes(int $kilobytes): self
    {
        return new self($kilobytes * 1024);
    }

    public static function withMegabytes(int $megabytes): self
    {
        return self::withKilobytes($megabytes * 1024);
    }

    public static function withGigabytes(int $gigabytes): self
    {
        return self::withMegabytes($gigabytes * 1024);
    }

    public function content(): string
    {
        return $this->doRead(0, $this->size);
    }

    public function size(): int
    {
        return $this->size;
    }

    protected function doRead(int $offset, int $count): string
    {
        if ($offset + $count > $this->size) {
            $count = $this->size - $offset;
        }

        $result = '';
        for ($i = 0; $i < $count; $i++) {
            $result .= $this->content[$i + $offset] ?? ' ';
        }

        return $result;
    }

    protected function doWrite(string $data, int $offset, int $length): void
    {
        for ($i = 0; $i < $length; $i++) {
            $this->content[$i + $offset] = substr($data, $i, 1);
        }

        if ($offset >= $this->size) {
            $this->size += $length;
        } elseif ($offset + $length > $this->size) {
            $this->size = $offset + $length;
        }
    }

    public function truncate(int $size): bool
    {
        $this->size = $size;
        foreach (
            array_filter(
                array_keys($this->content),
                static fn (int $pos): bool => $pos >= $size,
            ) as $removePos
        ) {
            unset($this->content[$removePos]);
        }

        return true;
    }
}
