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
use Alein\VfsStream\Directory;
use Alein\VfsStream\File;
use Alein\VfsStream\VfsStreamException;
use InvalidArgumentException;

use function chmod;
use function fclose;
use function file_exists;
use function file_put_contents;
use function fopen;
use function ftruncate;
use function is_dir;
use function max;
use function mkdir;
use function scandir;
use function touch;

use const DIRECTORY_SEPARATOR;

/**
 * Writes the entries below a directory to the real file system.
 *
 * Owner, group and change time can not be set without root and are not copied. Files stay readable and
 * directories accessible for the owner, so the export can be inspected and removed.
 *
 * @internal
 */
final readonly class FileSystemExport
{
    /** @param int $maxFileSize files above get their size, but no content */
    public function __construct(private int $maxFileSize)
    {
    }

    /**
     * @throws InvalidArgumentException
     * @throws VfsStreamException
     */
    public function export(Directory $directory, string $path): void
    {
        if (file_exists($path)) {
            if (! is_dir($path) || scandir($path) !== ['.', '..']) {
                throw new InvalidArgumentException('Can not export to ' . $path . ': not an empty directory.');
            }
        } elseif (! @mkdir($path, recursive: true)) {
            throw new VfsStreamException('Can not create ' . $path . '.');
        }

        $this->exportEntries($directory, $path);
    }

    /** @throws VfsStreamException */
    private function exportEntries(Directory $directory, string $path): void
    {
        foreach ($directory->getChildren() as $child) {
            $target = $path . DIRECTORY_SEPARATOR . $child->getName();
            if ($child instanceof File) {
                $this->exportFile($child, $target);
                $permissions = $child->getPermissions() | 0400;
            } elseif ($child instanceof Directory) {
                if (! @mkdir($target)) {
                    throw new VfsStreamException('Can not create ' . $target . '.');
                }

                $this->exportEntries($child, $target);
                $permissions = $child->getPermissions() | 0700;
            } else {
                continue;
            }

            self::copyAttributes($child, $target, $permissions);
        }
    }

    /** @throws VfsStreamException */
    private function exportFile(File $file, string $target): void
    {
        $size = max(0, $file->size());
        if ($size <= $this->maxFileSize) {
            if (@file_put_contents($target, $file->content()) === false) {
                throw new VfsStreamException('Can not write ' . $target . '.');
            }

            return;
        }

        $handle = @fopen($target, 'x');
        if ($handle === false || ! ftruncate($handle, $size)) {
            throw new VfsStreamException('Can not write ' . $target . '.');
        }

        fclose($handle);
    }

    /**
     * Times are set last: writing entries of a directory changes its modification time.
     *
     * @throws VfsStreamException
     */
    private static function copyAttributes(BaseNode $node, string $target, int $permissions): void
    {
        if (! chmod($target, $permissions) || ! touch($target, $node->filemtime(), $node->fileatime())) {
            throw new VfsStreamException('Can not set permissions and times of ' . $target . '.');
        }
    }
}
