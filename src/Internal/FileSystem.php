<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\ContentType;
use Alein\VfsStream\OpenedFile;
use Alein\VfsStream\OpenMode;
use Alein\VfsStream\Quota;
use Alein\VfsStream\vfsStream;
use Alein\VfsStream\vfsStreamAbstractContent;
use Alein\VfsStream\vfsStreamContent;
use Alein\VfsStream\vfsStreamDirectory;
use Alein\VfsStream\vfsStreamFile;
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
    private vfsStreamDirectory|null $root = null;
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

    public function root(): vfsStreamDirectory|null
    {
        return $this->root;
    }

    public function setRoot(vfsStreamDirectory $root): void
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
        return $this->quota->spaceLeft($this->root?->sizeSummarized() ?? 0);
    }

    public function find(string $path): vfsStreamContent|null
    {
        if ($this->root === null) {
            return null;
        }

        if ($this->root->getName() === $path) {
            return $this->root;
        }

        if (str_starts_with($path, $this->root->getName()) && $this->root->hasChild($path)) {
            return $this->root->getChild($path);
        }

        return null;
    }

    public function findFile(string $path): vfsStreamFile|null
    {
        $content = $this->find($path);
        if ($content instanceof vfsStreamFile && $content->getType() === ContentType::File) {
            return $content;
        }

        return null;
    }

    public function findDirectory(string $path): vfsStreamDirectory|null
    {
        $content = $this->find($path);
        if ($content instanceof vfsStreamDirectory && $content->getType() === ContentType::Directory) {
            return $content;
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

            return $file === null ? null : new OpenedFile($file);
        }

        if ($mode === OpenMode::Write) {
            $this->reportError($options, 'File ' . $path . ' already exists, can not open with mode x');

            return null;
        }

        $openedFile = new OpenedFile($file);
        if ($mode === OpenMode::Truncate || $mode === OpenMode::Append) {
            if (! $openedFile->isWritable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())) {
                return null;
            }

            if ($mode === OpenMode::Truncate) {
                $openedFile->openWithTruncate();
            } else {
                $openedFile->openForAppend();
            }

            return $openedFile;
        }

        if (! $openedFile->isReadable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())) {
            $this->reportError($options, 'Permission denied');

            return null;
        }

        $openedFile->open();

        return $openedFile;
    }

    /**
     * creates a file at given path
     */
    public function createFile(string $path, OpenMode|null $mode, int $options): vfsStreamFile|null
    {
        $names = Path::split($path);
        if (empty($names['dirname'])) {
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

        if (! $dir->isWritable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())) {
            $this->reportError($options, 'Can not create new file in non-writable path ' . $names['dirname']);

            return null;
        }

        return vfsStream::newFile($names['basename'])->at($dir);
    }

    /**
     * sets metadata like times, owner, group or permissions
     */
    public function changeMetadata(string $path, int $option, mixed $value): bool
    {
        $content = $this->find($path);
        if ($option === STREAM_META_TOUCH) {
            return $this->touch($path, $content, $value);
        }

        if ($content === null || ! is_int($value)) {
            return false;
        }

        return match ($option) {
            STREAM_META_OWNER => $this->changePermissions($path, $content, static fn () => $content->chown($value)),
            STREAM_META_GROUP => $this->changePermissions($path, $content, static fn () => $content->chgrp($value)),
            STREAM_META_ACCESS => $this->changePermissions($path, $content, static fn () => $content->chmod($value)),
            default => false,
        };
    }

    /** @param mixed $times modification and access time, the current time for those not given */
    private function touch(string $path, vfsStreamContent|null $content, mixed $times): bool
    {
        $content ??= $this->createFile($path, null, STREAM_REPORT_ERRORS);
        if (! $content instanceof vfsStreamAbstractContent) {
            return false;
        }

        $modified = is_array($times) ? $times[0] ?? null : null;
        $accessed = is_array($times) ? $times[1] ?? null : null;
        $currentTime = time();
        $content->lastModified(is_int($modified) ? $modified : $currentTime);
        $content->lastAccessed(is_int($accessed) ? $accessed : $currentTime);

        return true;
    }

    /**
     * executes given permission change when the current user is allowed to
     */
    private function changePermissions(string $path, vfsStreamContent $content, Closure $change): bool
    {
        if (! $content->isOwnedByUser(vfsStream::getCurrentUser())) {
            return false;
        }

        if (! $this->isRoot($path)) {
            $parent = $this->find(Path::split($path)['dirname']);
            if ($parent === null || ! $parent->isWritable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())) {
                return false;
            }
        }

        $change();

        return true;
    }

    /**
     * removes the file at given path
     *
     * @param string $url URL the path was resolved from, used in warnings
     */
    public function unlink(string $path, string $url): bool
    {
        $content = $this->find($path);
        if ($content === null) {
            trigger_error('unlink(' . $url . '): No such file or directory', E_USER_WARNING);

            return false;
        }

        if ($content->getType() !== ContentType::File) {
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

        $target = Path::split($to);
        $targetParent = $this->find($target['dirname']);
        if ($targetParent === null) {
            trigger_error('No such file or directory', E_USER_WARNING);

            return false;
        }

        if (! $targetParent->isWritable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())) {
            trigger_error('Permission denied', E_USER_WARNING);

            return false;
        }

        if (! $targetParent instanceof vfsStreamDirectory) {
            trigger_error('Target is not a directory', E_USER_WARNING);

            return false;
        }

        // the source has to be removed before it is renamed, afterwards its old path is gone
        if (! $this->remove($from)) {
            return false;
        }

        $source->rename($target['basename']);
        $targetParent->addChild($source);

        return true;
    }

    public function mkdir(string $path, int $mode, int $options): bool
    {
        $umask = vfsStream::umask();
        $permissions = 0 < $umask ? $mode & ~$umask : $mode;
        if ($this->find($path) !== null) {
            trigger_error('mkdir(): Path vfs://' . $path . ' exists', E_USER_WARNING);

            return false;
        }

        if ($this->root === null) {
            $this->root = vfsStream::newDirectory($path, $permissions);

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
            ! $dir instanceof vfsStreamDirectory
            || ! $dir->isWritable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())
        ) {
            return false;
        }

        if (str_contains($newDirs, '/') && (STREAM_MKDIR_RECURSIVE & $options) === 0) {
            return false;
        }

        vfsStream::newDirectory($newDirs, $permissions)->at($dir);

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
        if ($parent === null || ! $parent->isWritable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())) {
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
        $content = $this->find($path);
        if ($content === null) {
            if (($flags & STREAM_URL_STAT_QUIET) !== STREAM_URL_STAT_QUIET) {
                trigger_error(' No such file or directory: ' . $url, E_USER_WARNING);
            }

            return false;
        }

        return $content instanceof vfsStreamAbstractContent ? Stat::of($content) : false;
    }

    private function isRoot(string $path): bool
    {
        return $this->root !== null && $this->root->getName() === $path;
    }

    private function remove(string $path): bool
    {
        if ($this->isRoot($path)) {
            $this->root = null;
            clearstatcache();

            return true;
        }

        $names = Path::split($path);
        $parent = $this->find($names['dirname']);
        if (
            ! $parent instanceof vfsStreamDirectory
            || ! $parent->isWritable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())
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
