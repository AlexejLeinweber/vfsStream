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
use Alein\VfsStream\Directory;
use Alein\VfsStream\File;
use Alein\VfsStream\Node;
use Alein\VfsStream\OpenMode;
use Alein\VfsStream\VfsStream;
use Closure;

use function clearstatcache;
use function count;
use function explode;
use function is_array;
use function is_int;
use function str_contains;
use function str_starts_with;
use function time;
use function trigger_error;

use const E_USER_WARNING;
use const STREAM_META_ACCESS;
use const STREAM_META_GROUP;
use const STREAM_META_OWNER;
use const STREAM_META_TOUCH;
use const STREAM_REPORT_ERRORS;
use const STREAM_URL_STAT_QUIET;

/**
 * The virtual file system behind the stream wrapper: its root, its quota and
 * the operations on its contents.
 *
 * Paths are expected to be resolved already, see Path::ofUrl().
 *
 * @internal
 */
final class FileSystem
{
    private Directory|null $root = null;
    private Quota $quota;

    public function __construct()
    {
        $this->quota = Quota::unlimited();
    }

    public function reset(): void
    {
        $this->root = null;
        $this->quota = Quota::unlimited();
    }

    public function root(): Directory|null
    {
        return $this->root;
    }

    public function setRoot(Directory $root): void
    {
        $this->root = $root;
        clearstatcache();
    }

    public function setQuota(Quota $quota): void
    {
        $this->quota = $quota;
    }

    public function isQuotaLimited(): bool
    {
        return $this->quota->isLimited();
    }

    public function spaceLeft(): int
    {
        return $this->quota->spaceLeft($this->root?->totalSize() ?? 0);
    }

    public function find(string $path): Node|null
    {
        if ($this->root === null) {
            return null;
        }

        if ($this->root->getName() === $path) {
            return $this->root;
        }

        if (str_starts_with($path, $this->root->getName() . '/') && $this->root->hasChild($path)) {
            return $this->root->getChild($path);
        }

        return null;
    }

    public function findFile(string $path): File|null
    {
        $node = $this->find($path);
        if ($node instanceof File && $node->getType() === ContentType::File) {
            return $node;
        }

        return null;
    }

    public function findDirectory(string $path): Directory|null
    {
        $node = $this->find($path);
        if ($node instanceof Directory && $node->getType() === ContentType::Directory) {
            return $node;
        }

        return null;
    }

    /**
     * opens the file at given path, creating it if the mode allows
     */
    public function openFile(string $path, OpenMode $mode, int $options): OpenedFile|null
    {
        $file = $this->findFile($path);
        if ($file === null) {
            $file = $this->createFile($path, $mode, $options);
            if ($file === null) {
                return null;
            }

            $openedFile = new OpenedFile($file);
            if ($mode === OpenMode::Append) {
                $openedFile->openForAppend();
            }

            return $openedFile;
        }

        if ($mode === OpenMode::Write) {
            $this->reportError($options, 'File ' . $path . ' already exists, can not open with mode x');

            return null;
        }

        $openedFile = new OpenedFile($file);
        if ($mode === OpenMode::Truncate || $mode === OpenMode::Append) {
            if (! $openedFile->isWritable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())) {
                return null;
            }

            if ($mode === OpenMode::Truncate) {
                $openedFile->openWithTruncate();
            } else {
                $openedFile->openForAppend();
            }

            return $openedFile;
        }

        if (! $openedFile->isReadable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())) {
            $this->reportError($options, 'Permission denied');

            return null;
        }

        $openedFile->open();

        return $openedFile;
    }

    public function createFile(string $path, OpenMode|null $mode, int $options): File|null
    {
        $names = Path::split($path);
        if ($names['dirname'] === '') {
            $this->reportError($options, 'File ' . $names['basename'] . ' does not exist');

            return null;
        }

        $dir = $this->findDirectory($names['dirname']);
        if ($dir === null) {
            $this->reportError($options, 'Directory ' . $names['dirname'] . ' does not exist');

            return null;
        }

        if ($dir->hasChild($names['basename'])) {
            $this->reportError(
                $options,
                'Directory ' . $names['dirname'] . ' already contains a director named ' . $names['basename'],
            );

            return null;
        }

        if ($mode === OpenMode::Read) {
            $this->reportError($options, 'Can not open non-existing file ' . $path . ' for reading');

            return null;
        }

        if (! $dir->isWritable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())) {
            $this->reportError($options, 'Can not create new file in non-writable path ' . $names['dirname']);

            return null;
        }

        return VfsStream::newFile($names['basename'])->at($dir);
    }

    /**
     * sets metadata like times, owner, group or permissions
     */
    public function changeMetadata(string $path, int $option, mixed $value): bool
    {
        $node = $this->find($path);
        if ($option === STREAM_META_TOUCH) {
            return $this->touch($path, $node, $value);
        }

        if ($node === null || ! is_int($value)) {
            return false;
        }

        return match ($option) {
            STREAM_META_OWNER => $this->changePermissions($path, $node, static fn () => $node->chown($value)),
            STREAM_META_GROUP => $this->changePermissions($path, $node, static fn () => $node->chgrp($value)),
            STREAM_META_ACCESS => $this->changePermissions($path, $node, static fn () => $node->chmod($value)),
            default => false,
        };
    }

    /** @param mixed $times modification and access time, the current time for those not given */
    private function touch(string $path, Node|null $node, mixed $times): bool
    {
        $node ??= $this->createFile($path, null, STREAM_REPORT_ERRORS);
        if (! $node instanceof BaseNode) {
            return false;
        }

        $modified = is_array($times) ? $times[0] ?? null : null;
        $accessed = is_array($times) ? $times[1] ?? null : null;
        $currentTime = time();
        $node->setLastModified(is_int($modified) ? $modified : $currentTime);
        $node->setLastAccessed(is_int($accessed) ? $accessed : $currentTime);

        return true;
    }

    /**
     * executes given permission change when the current user is allowed to
     *
     * @param Closure(): Node $change
     */
    private function changePermissions(string $path, Node $node, Closure $change): bool
    {
        if (! $node->isOwnedBy(VfsStream::getCurrentUser())) {
            return false;
        }

        if (! $this->isRoot($path)) {
            $parent = $this->find(Path::split($path)['dirname']);
            if ($parent === null || ! $parent->isWritable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())) {
                return false;
            }
        }

        $change();

        return true;
    }

    /** @param string $url URL the path was resolved from, used in warnings */
    public function unlink(string $path, string $url): bool
    {
        $node = $this->find($path);
        if ($node === null) {
            trigger_error('unlink(' . $url . '): No such file or directory', E_USER_WARNING);

            return false;
        }

        if ($node->getType() !== ContentType::File) {
            trigger_error('unlink(' . $url . '): Operation not permitted', E_USER_WARNING);

            return false;
        }

        return $this->remove($path);
    }

    /** @author  Benoit Aubuchon */
    public function rename(string $from, string $to): bool
    {
        $source = $this->find($from);
        if ($source === null) {
            trigger_error('No such file or directory', E_USER_WARNING);

            return false;
        }

        if ($from === $to) {
            return true;
        }

        if (str_starts_with($to, $from . '/')) {
            trigger_error('Invalid argument', E_USER_WARNING);

            return false;
        }

        $target = Path::split($to);
        $targetParent = $this->find($target['dirname']);
        if ($targetParent === null) {
            trigger_error('No such file or directory', E_USER_WARNING);

            return false;
        }

        if (! $targetParent->isWritable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())) {
            trigger_error('Permission denied', E_USER_WARNING);

            return false;
        }

        if (! $targetParent instanceof Directory) {
            trigger_error('Target is not a directory', E_USER_WARNING);

            return false;
        }

        $replaced = $this->find($to);
        $obstacle = $replaced === null ? null : self::replacementObstacle($source, $replaced);
        if ($obstacle !== null) {
            trigger_error($obstacle, E_USER_WARNING);

            return false;
        }

        // the source has to be removed before it is renamed, afterward its old path is gone
        if (! $this->remove($from)) {
            trigger_error('Permission denied', E_USER_WARNING);

            return false;
        }

        $source->rename($target['basename']);
        $targetParent->addChild($source);

        return true;
    }

    /** @return string|null reason why the source can not take the place of the existing node */
    private static function replacementObstacle(Node $source, Node $replaced): string|null
    {
        if (! $source instanceof Directory) {
            return $replaced instanceof Directory ? 'Is a directory' : null;
        }

        if (! $replaced instanceof Directory) {
            return 'Not a directory';
        }

        return $replaced->hasChildren() ? 'Directory not empty' : null;
    }

    public function mkdir(string $path, int $mode, int $options): bool
    {
        $umask = VfsStream::umask();
        $permissions = 0 < $umask ? $mode & ~$umask : $mode;
        if ($this->find($path) !== null) {
            trigger_error('mkdir(): Path vfs://' . $path . ' exists', E_USER_WARNING);

            return false;
        }

        if ($this->root === null) {
            $this->root = VfsStream::newDirectory($path, $permissions);

            return true;
        }

        $maxDepth = count(explode('/', $path));
        $names = Path::split($path);
        $newDirs = $names['basename'];
        $dir = null;
        $i = 0;
        while ($dir === null && $i < $maxDepth) {
            $dir = $this->find($names['dirname']);
            $names = Path::split($names['dirname']);
            if ($dir === null) {
                $newDirs = $names['basename'] . '/' . $newDirs;
            }

            $i++;
        }

        if (
            ! $dir instanceof Directory
            || ! $dir->isWritable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())
        ) {
            return false;
        }

        if (str_contains($newDirs, '/') && (STREAM_MKDIR_RECURSIVE & $options) === 0) {
            return false;
        }

        VfsStream::newDirectory($newDirs, $permissions)->at($dir);

        return true;
    }

    /**
     * removes the empty directory at given path
     */
    public function rmdir(string $path): bool
    {
        $dir = $this->findDirectory($path);
        if ($dir === null || count($dir->getChildren()) > 0) {
            return false;
        }

        if ($this->isRoot($path)) {
            $this->root = null;
            clearstatcache();

            return true;
        }

        $parent = $this->findDirectory(Path::split($path)['dirname']);
        if ($parent === null || ! $parent->isWritable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())) {
            return false;
        }

        clearstatcache();

        return $parent->removeChild($dir->getName());
    }

    /**
     * @param string $url URL the path was resolved from, used in warnings
     *
     * @return array<int|string, int>|false
     */
    public function stat(string $path, string $url, int $flags): array|false
    {
        $node = $this->find($path);
        if ($node === null) {
            if (($flags & STREAM_URL_STAT_QUIET) !== STREAM_URL_STAT_QUIET) {
                trigger_error('No such file or directory: ' . $url, E_USER_WARNING);
            }

            return false;
        }

        return $node instanceof BaseNode ? Stat::of($node) : false;
    }

    private function isRoot(string $path): bool
    {
        return $this->root !== null && $this->root->getName() === $path;
    }

    private function remove(string $path): bool
    {
        $names = Path::split($path);
        $parent = $this->find($names['dirname']);
        if (
            ! $parent instanceof Directory
            || ! $parent->isWritable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())
        ) {
            return false;
        }

        clearstatcache();

        return $parent->removeChild($names['basename']);
    }

    private function reportError(int $options, string $message): void
    {
        if (! (($options & STREAM_REPORT_ERRORS) === STREAM_REPORT_ERRORS)) {
            return;
        }

        trigger_error($message, E_USER_WARNING);
    }
}
