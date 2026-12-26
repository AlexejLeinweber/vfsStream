<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Content;

use function str_pad;
use function str_repeat;
use function strlen;
use function substr;

/**
 * Default implementation for file contents based on simple strings.
 */
final class StringBasedFileContent extends SeekableFileContent implements FileContent
{
    public function __construct(private string $content)
    {
    }

    public function content(): string
    {
        return $this->content;
    }

    public function size(): int
    {
        return strlen($this->content);
    }

    protected function doRead(int $offset, int $count): string
    {
        return substr($this->content, $offset, $count);
    }

    protected function doWrite(string $data, int $offset, int $length): void
    {
        $this->content = str_pad(substr($this->content, 0, $offset), $offset, "\0")
                       . $data
                       . substr($this->content, $offset + $length);
    }

    public function truncate(int $size): bool
    {
        if ($size > $this->size()) {
            // Pad with null-chars if we're "truncating up"
            $this->content .= str_repeat("\0", $size - $this->size());
        } else {
            $this->content = substr($this->content, 0, $size);
        }

        return true;
    }
}
