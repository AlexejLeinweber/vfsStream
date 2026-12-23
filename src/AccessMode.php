<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

/**
 * Operations allowed on an opened file.
 */
enum AccessMode: int
{
    case ReadOnly = 0;
    case WriteOnly = 1;
    case ReadWrite = 2;

    public static function of(OpenMode $mode, bool $extended): self
    {
        if ($extended) {
            return self::ReadWrite;
        }

        return $mode === OpenMode::Read ? self::ReadOnly : self::WriteOnly;
    }

    public function allowsReading(): bool
    {
        return $this !== self::WriteOnly;
    }

    public function allowsWriting(): bool
    {
        return $this !== self::ReadOnly;
    }
}
