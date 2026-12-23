<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Content;

interface FileContent
{
    public function content(): string;

    public function size(): int;

    public function read(int $count): string;

    public function seek(int $offset, int $whence): bool;

    public function eof(): bool;

    /** @return  int     amount of written bytes */
    public function write(string $data): int;

    public function truncate(int $size): bool;

    /** @internal */
    public function bytesRead(): int;

    /**
     * Using this method changes the time when the file was last accessed.
     *
     * @internal
     */
    public function readUntilEnd(): string;
}
