<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\BaseNode;
use Alein\VfsStream\ContentType;

use function array_merge;
use function array_values;
use function in_array;
use function spl_object_id;

/**
 * Builds the status array stat() and fstat() return for a content.
 *
 * @internal
 */
final class Stat
{
    /** Value of a stat entry that is not known; for times or size it lets stat() fail */
    public const int UNKNOWN = -1;

    /**
     * returns false when a time or the size of the content is unknown
     *
     * @return array<int|string, int>|false
     */
    public static function of(BaseNode $node): array|false
    {
        $atime = $node->fileatime();
        $ctime = $node->filectime();
        $mtime = $node->filemtime();
        $size = $node->size();
        if (in_array(self::UNKNOWN, [$atime, $ctime, $mtime, $size], true)) {
            return false;
        }

        $fileStat = [
            'dev' => 0,
            'ino' => spl_object_id($node),
            'mode' => $node->getType()->value | $node->getPermissions(),
            'nlink' => $node->getType() === ContentType::Directory ? 2 : 1,
            'uid' => $node->getOwner(),
            'gid' => $node->getGroup(),
            'rdev' => 0,
            'size' => $size,
            'atime' => $atime,
            'mtime' => $mtime,
            'ctime' => $ctime,
            'blksize' => self::UNKNOWN,
            'blocks' => self::UNKNOWN,
        ];

        return array_merge(array_values($fileStat), $fileStat);
    }
}
