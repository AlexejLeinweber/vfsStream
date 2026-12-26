<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

use Alein\VfsStream\Internal\FileStream;
use Alein\VfsStream\Internal\FileSystem;
use Alein\VfsStream\Internal\Path;
use Alein\VfsStream\Internal\Quota;
use Iterator;

use function in_array;
use function str_contains;
use function str_ends_with;
use function str_replace;
use function stream_get_wrappers;
use function stream_wrapper_register;
use function stream_wrapper_unregister;
use function trigger_error;

use const E_USER_WARNING;
use const LOCK_NB;
use const LOCK_UN;
use const STREAM_MKDIR_RECURSIVE;
use const STREAM_OPTION_BLOCKING;
use const STREAM_OPTION_READ_BUFFER;
use const STREAM_REPORT_ERRORS;

/**
 * Stream wrapper to mock file system requests.
 */
final class StreamWrapper
{
    /** @var resource|null */
    public $context;

    private static bool $registered = false;

    private static FileSystem|null $fileSystem = null;

    private FileStream|null $file = null;

    /** @var Iterator<string, Node>|null */
    private Iterator|null $dirIterator = null;

    private Directory|null $openedDirectory = null;

    /**
     * Please be aware that a call to this method will reset the root element
     * to null.
     * If the stream is already registered the method returns silently. If there
     * is already another stream wrapper registered for the scheme used by
     * vfsStream a VfsStreamException will be thrown.
     *
     * @throws  VfsStreamException
     */
    public static function register(): void
    {
        self::fileSystem()->reset();
        if (self::$registered === true) {
            return;
        }

        if (@stream_wrapper_register(VfsStream::SCHEME, self::class) === false) {
            throw new VfsStreamException(
                'A handler has already been registered for the ' . VfsStream::SCHEME . ' protocol.',
            );
        }

        self::$registered = true;
    }

    /**
     * If this stream wrapper wasn't registered, the method returns silently.
     *
     * If unregistering fails, or if the URL wrapper for vfs:// was not
     * registered with this class, a VfsStreamException will be thrown.
     *
     * @throws VfsStreamException
     */
    public static function unregister(): void
    {
        if (! self::$registered) {
            if (in_array(VfsStream::SCHEME, stream_get_wrappers(), true)) {
                throw new VfsStreamException(
                    'The URL wrapper for the protocol ' . VfsStream::SCHEME .
                    ' was not registered with this version of vfsStream.',
                );
            }

            return;
        }

        if (! @stream_wrapper_unregister(VfsStream::SCHEME)) {
            throw new VfsStreamException(
                'Failed to unregister the URL wrapper for the ' . VfsStream::SCHEME . ' protocol.',
            );
        }

        self::$registered = false;
    }

    /** Removes root directory and quota. */
    public static function reset(): void
    {
        self::fileSystem()->reset();
    }

    public static function setRoot(Directory $root): Directory
    {
        self::fileSystem()->setRoot($root);

        return $root;
    }

    public static function getRoot(): Directory|null
    {
        return self::fileSystem()->root();
    }

    /** @internal use VfsStream::setQuota() */
    public static function setQuota(Quota $quota): void
    {
        self::fileSystem()->setQuota($quota);
    }

    private static function fileSystem(): FileSystem
    {
        return self::$fileSystem ??= new FileSystem();
    }

    public function stream_open(string $path, string $mode, int $options, string|null $opened_path = null): bool
    {
        $openMode = OpenMode::tryFrom(str_replace(['t', 'b', '+'], '', $mode));
        if ($openMode === null) {
            if (($options & STREAM_REPORT_ERRORS) === STREAM_REPORT_ERRORS) {
                trigger_error(
                    'Illegal mode ' . str_replace(['t', 'b', '+'], '', $mode)
                    . ', use r, w, a, x or c, flavoured with t, b and/or +',
                    E_USER_WARNING,
                );
            }

            return false;
        }

        $this->file = null;
        if (str_ends_with($path, '/')) {
            return false;
        }

        $accessMode = AccessMode::of($openMode, str_contains($mode, '+'));
        $openedFile = self::fileSystem()->openFile(self::path($path), $openMode, $accessMode, $options);
        if ($openedFile === null) {
            return false;
        }

        $this->file = new FileStream($openedFile, $accessMode, self::fileSystem());

        return true;
    }

    public function stream_close(): void
    {
        $this->openedFile()->lock($this, LOCK_UN);
    }

    public function stream_read(int $count): string|false
    {
        return $this->openedFile()->read($count);
    }

    /** @return  int     amount of bytes written */
    public function stream_write(string $data): int|false
    {
        return $this->openedFile()->write($data);
    }

    public function stream_truncate(int $size): bool
    {
        return $this->openedFile()->truncate($size);
    }

    public function stream_metadata(string $path, int $option, mixed $var): bool
    {
        return self::fileSystem()->changeMetadata(self::path($path), $option, $var);
    }

    public function stream_eof(): bool
    {
        return $this->openedFile()->eof();
    }

    public function stream_tell(): int
    {
        return $this->openedFile()->position();
    }

    public function stream_seek(int $offset, int $whence): bool
    {
        return $this->openedFile()->seek($offset, $whence);
    }

    public function stream_flush(): bool
    {
        return true;
    }

    /** @return array<int|string, int>|false */
    public function stream_stat(): array|false
    {
        return $this->openedFile()->stat();
    }

    /**
     * Please note that this method always returns false as there is no
     * underlaying resource to return.
     */
    public function stream_cast(int $cast_as): bool
    {
        return false;
    }

    public function stream_lock(int $operation): bool
    {
        if ((LOCK_NB & $operation) === LOCK_NB) {
            $operation -= LOCK_NB;
        }

        return $this->openedFile()->lock($this, $operation);
    }

    /**
     * Answers like a stream of a native file: setting blocking mode and read buffer succeeds, as there is
     * nothing to wait for and PHP buffers reads itself, while timeout and write buffer are not supported.
     *
     * @see     http://www.php.net/manual/streamwrapper.stream-set-option.php
     */
    public function stream_set_option(int $option, mixed $arg1, mixed $arg2): bool
    {
        return $option === STREAM_OPTION_BLOCKING || $option === STREAM_OPTION_READ_BUFFER;
    }

    public function unlink(string $path): bool
    {
        return self::fileSystem()->unlink(self::path($path), $path);
    }

    public function rename(string $path_from, string $path_to): bool
    {
        if (str_ends_with($path_to, '/') && ! self::fileSystem()->find(self::path($path_from)) instanceof Directory) {
            trigger_error('Not a directory', E_USER_WARNING);

            return false;
        }

        return self::fileSystem()->rename(self::path($path_from), self::path($path_to));
    }

    public function mkdir(string $path, int $mode, int $options): bool
    {
        if (($options & STREAM_MKDIR_RECURSIVE) !== 0) {
            // like PHP itself, which resolves the path by name only before it creates missing directories
            return self::fileSystem()->mkdir(Path::resolve(VfsStream::path($path)), $mode, $options);
        }

        return self::fileSystem()->mkdir(self::path($path), $mode, $options);
    }

    /** @todo    consider $options with STREAM_MKDIR_RECURSIVE */
    public function rmdir(string $path, int $options): bool
    {
        return self::fileSystem()->rmdir(self::path($path), $path);
    }

    public function dir_opendir(string $path, int $options): bool
    {
        $dir = self::fileSystem()->findDirectory(self::path($path));
        if ($dir === null || ! $dir->isReadable(VfsStream::getCurrentUser(), VfsStream::getCurrentGroup())) {
            return false;
        }

        if (FileSystem::failsTo($dir, 'open')) {
            return false;
        }

        $this->openedDirectory = $dir;
        $this->dirIterator = $dir->getIterator();

        return true;
    }

    public function dir_readdir(): string|false
    {
        $iterator = $this->openedDirectory();
        if ($this->openedDirectory !== null && FileSystem::failsTo($this->openedDirectory, 'read')) {
            return false;
        }

        if (! $iterator->valid()) {
            return false;
        }

        $name = $iterator->current()->getName();
        $iterator->next();

        return $name;
    }

    public function dir_rewinddir(): bool
    {
        $this->openedDirectory()->rewind();

        return true;
    }

    public function dir_closedir(): bool
    {
        $this->dirIterator = null;
        $this->openedDirectory = null;

        return true;
    }

    /** @return array<int|string, int>|false */
    public function url_stat(string $path, int $flags): array|false
    {
        return self::fileSystem()->stat(self::path($path), $path, $flags);
    }

    /**
     * PHP calls the stream_* methods only on a successfully opened stream
     */

    /** A trailing slash requires a directory, like a trailing /. does. */
    private static function path(string $url): string
    {
        $path = VfsStream::path($url);

        return self::fileSystem()->resolve(str_ends_with($url, '/') ? $path . '/.' : $path);
    }

    private function openedFile(): FileStream
    {
        return $this->file ?? throw new VfsStreamException('No file has been opened.');
    }

    /**
     * PHP calls the dir_* methods only on a successfully opened directory
     *
     * @return Iterator<string, Node>
     */
    private function openedDirectory(): Iterator
    {
        return $this->dirIterator ?? throw new VfsStreamException('No directory has been opened.');
    }
}
