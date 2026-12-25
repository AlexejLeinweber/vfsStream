<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Internal;

use Alein\VfsStream\AccessMode;
use Alein\VfsStream\BaseNode;
use Alein\VfsStream\ContentType;
use Alein\VfsStream\Directory;
use Alein\VfsStream\ErroneousDirectory;
use Alein\VfsStream\File;
use Alein\VfsStream\Node;
use Alein\VfsStream\OpenMode;
use Alein\VfsStream\VfsStream;

use function array_pop;
use function array_shift;
use function clearstatcache;
use function count;
use function explode;
use function implode;
use function is_array;
use function is_int;
use function str_contains;
use function str_starts_with;
use function time;
use function trigger_error;

use const E_USER_WARNING;
use const STREAM_META_GROUP;
use const STREAM_META_GROUP_NAME;
use const STREAM_META_OWNER;
use const STREAM_META_OWNER_NAME;
use const STREAM_META_TOUCH;
use const STREAM_MKDIR_RECURSIVE;
use const STREAM_REPORT_ERRORS;
use const STREAM_URL_STAT_QUIET;

/**
 * The virtual file system behind the stream wrapper: its root, its quota and
 * the operations on its contents.
 *
 * Paths are expected to be resolved already, see resolve().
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

    /**
     * Resolves the . and .. segments of a path behind a directory. Behind a file, and for .. also behind a
     * missing node, the segment is kept: such a path leads nowhere, and no lookup finds anything for it.
     */
    public function resolve(string $path): string
    {
        $resolved = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment !== '.' && $segment !== '..') {
                $resolved[] = $segment;
                continue;
            }

            $node = $this->find(implode('/', $resolved));
            if ($node instanceof Directory) {
                if ($segment === '..' && count($resolved) > 1) {
                    array_pop($resolved);
                }
            } elseif ($node !== null || $segment === '..') {
                $resolved[] = $segment;
            }
        }

        return implode('/', $resolved);
    }

    /** A node is only found if every directory on the way to it may be searched by the current user. */
    public function find(string $path): Node|null
    {
        $names = explode('/', $path);
        $node = $this->root;
        if ($node === null || array_shift($names) !== $node->getName()) {
            return null;
        }

        foreach ($names as $name) {
            if (! $node instanceof Directory || ! self::isSearchable($node)) {
                return null;
            }

            $node = $node->getChild($name);
        }

        return $node;
    }

    private static function isSearchable(Directory $directory): bool
    {
        return $directory->isExecutable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup());
    }

    private static function allowsChangingEntries(Directory $directory): bool
    {
        return self::isSearchable($directory)
            && $directory->isWritable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup());
    }

    /** @return bool whether an error configured for the action was triggered */
    public static function failsTo(Directory $directory, string $action): bool
    {
        return $directory instanceof ErroneousDirectory && $directory->triggerError($action);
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
    public function openFile(string $path, OpenMode $mode, AccessMode $access, int $options): OpenedFile|null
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

        $user = VfsStream::getCurrentUser();
        $group = VfsStream::getCurrentGroup();
        if (
            ($access->allowsReading() && ! $file->isReadable($user, $group))
            || ($access->allowsWriting() && ! $file->isWritable($user, $group))
        ) {
            $this->reportError($options, 'Permission denied');

            return null;
        }

        $openedFile = new OpenedFile($file);
        match ($mode) {
            OpenMode::Truncate => $openedFile->openWithTruncate(),
            OpenMode::Append => $openedFile->openForAppend(),
            OpenMode::Read, OpenMode::WriteNew => $openedFile->open(),
        };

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
                'Directory ' . $names['dirname'] . ' already contains a directory named ' . $names['basename'],
            );

            return null;
        }

        if ($mode === OpenMode::Read) {
            $this->reportError($options, 'Can not open non-existing file ' . $path . ' for reading');

            return null;
        }

        if (! self::allowsChangingEntries($dir)) {
            $this->reportError($options, 'Can not create new file in non-writable path ' . $names['dirname']);

            return null;
        }

        if (self::failsTo($dir, 'create')) {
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

        $function = match ($option) {
            STREAM_META_OWNER, STREAM_META_OWNER_NAME => 'chown',
            STREAM_META_GROUP, STREAM_META_GROUP_NAME => 'chgrp',
            default => 'chmod',
        };
        if ($node === null) {
            trigger_error($function . '(): No such file or directory', E_USER_WARNING);

            return false;
        }

        if (! is_int($value)) {
            return false;
        }

        if (! $node->isOwnedBy(VfsStream::getCurrentUser())) {
            trigger_error($function . '(): Operation not permitted', E_USER_WARNING);

            return false;
        }

        if ($option === STREAM_META_OWNER) {
            $node->chown($value);
        } elseif ($option === STREAM_META_GROUP) {
            $node->chgrp($value);
        } else {
            $node->chmod($value);
        }

        return true;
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

        return $this->remove($path, 'unlink(' . $url . '): Permission denied');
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

        if (! $targetParent instanceof Directory) {
            trigger_error('Target is not a directory', E_USER_WARNING);

            return false;
        }

        if (! self::allowsChangingEntries($targetParent)) {
            trigger_error('Permission denied', E_USER_WARNING);

            return false;
        }

        if (self::failsTo($targetParent, 'create')) {
            return false;
        }

        $replaced = $this->find($to);
        $obstacle = $replaced === null ? null : self::replacementObstacle($source, $replaced);
        if ($obstacle !== null) {
            trigger_error($obstacle, E_USER_WARNING);

            return false;
        }

        // the source has to be removed before it is renamed, afterward its old path is gone
        if (! $this->remove($from, 'Permission denied')) {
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
        $recursive = ($options & STREAM_MKDIR_RECURSIVE) !== 0;
        $umask = VfsStream::umask();
        $permissions = 0 < $umask ? $mode & ~$umask : $mode;
        if ($this->find($path) !== null) {
            trigger_error('mkdir(): Path vfs://' . $path . ' exists', E_USER_WARNING);

            return false;
        }

        if ($this->root === null) {
            if (str_contains($path, '/') && ! $recursive) {
                trigger_error('mkdir(): No such file or directory', E_USER_WARNING);

                return false;
            }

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

        if (! $dir instanceof Directory) {
            $failure = $dir === null ? 'No such file or directory' : 'Not a directory';
            trigger_error('mkdir(): ' . $failure, E_USER_WARNING);

            return false;
        }

        $failure = match (true) {
            ! self::allowsChangingEntries($dir) => 'Permission denied',
            str_contains($newDirs, '/') && ! $recursive => 'No such file or directory',
            default => null,
        };
        if ($failure !== null) {
            trigger_error('mkdir(): ' . $failure, E_USER_WARNING);

            return false;
        }

        if (self::failsTo($dir, 'create')) {
            return false;
        }

        VfsStream::newDirectory($newDirs, $permissions)->at($dir);

        return true;
    }

    /**
     * removes the empty directory at given path
     */

    /** @param string $url URL the path was resolved from, used in warnings */
    public function rmdir(string $path, string $url): bool
    {
        $node = $this->find($path);
        if (! $node instanceof Directory) {
            $failure = $node === null ? 'No such file or directory' : 'Not a directory';
            trigger_error('rmdir(' . $url . '): ' . $failure, E_USER_WARNING);

            return false;
        }

        if ($node->hasChildren()) {
            trigger_error('rmdir(' . $url . '): Directory not empty', E_USER_WARNING);

            return false;
        }

        if ($this->isRoot($path)) {
            $this->root = null;
            clearstatcache();

            return true;
        }

        $parent = $this->findDirectory(Path::split($path)['dirname']);
        if ($parent === null || ! self::allowsChangingEntries($parent)) {
            trigger_error('rmdir(' . $url . '): Permission denied', E_USER_WARNING);

            return false;
        }

        if (self::failsTo($parent, 'remove')) {
            return false;
        }

        clearstatcache();

        return $parent->removeChild($node->getName());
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

    /** @param string $deniedMessage warning when the entry may not be removed */
    private function remove(string $path, string $deniedMessage): bool
    {
        $names = Path::split($path);
        $parent = $this->find($names['dirname']);
        if (! $parent instanceof Directory || ! self::allowsChangingEntries($parent)) {
            trigger_error($deniedMessage, E_USER_WARNING);

            return false;
        }

        if (self::failsTo($parent, 'remove')) {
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
