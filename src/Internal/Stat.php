<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\vfsStreamAbstractContent;

use function array_merge;
use function array_values;
use function spl_object_id;

/**
 * Builds the status array stat() and fstat() return for a content.
 *
 * @internal
 */
final class Stat
{
    /**
     * returns false when a time or the size of the content is unknown
     *
     * @return array<int|string, int>|false
     */
    public static function of(vfsStreamAbstractContent $content): array|false
    {
        $atime = $content->fileatime();
        $ctime = $content->filectime();
        $mtime = $content->filemtime();
        $size = $content->size();
        if ($atime === -1 || $ctime === -1 || $mtime === -1 || $size === -1) {
            return false;
        }

        $fileStat = [
            'dev' => 0,
            'ino' => spl_object_id($content),
            'mode' => $content->getType()->value | $content->getPermissions(),
            'nlink' => 0,
            'uid' => $content->getUser(),
            'gid' => $content->getGroup(),
            'rdev' => 0,
            'size' => $size,
            'atime' => $atime,
            'mtime' => $mtime,
            'ctime' => $ctime,
            'blksize' => -1,
            'blocks' => -1,
        ];

        return array_merge(array_values($fileStat), $fileStat);
    }
}
