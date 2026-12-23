<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace bovigo\vfs;

use bovigo\vfs\internal\FileStream;
use bovigo\vfs\internal\FileSystem;
use bovigo\vfs\internal\Path;
use Iterator;

use function class_alias;
use function in_array;
use function str_contains;
use function str_replace;
use function stream_get_wrappers;
use function stream_wrapper_register;
use function stream_wrapper_unregister;
use function trigger_error;

use const E_USER_WARNING;
use const LOCK_NB;
use const LOCK_UN;
use const STREAM_REPORT_ERRORS;

/**
 * Stream wrapper to mock file system requests.
 */
class vfsStreamWrapper
{
    /** @deprecated use OpenMode::Read instead */
    public const string READ = OpenMode::Read->value;

    /** @deprecated use OpenMode::Truncate instead */
    public const string TRUNCATE = OpenMode::Truncate->value;

    /** @deprecated use OpenMode::Append instead */
    public const string APPEND = OpenMode::Append->value;

    /** @deprecated use OpenMode::Write instead */
    public const string WRITE = OpenMode::Write->value;

    /** @deprecated use OpenMode::WriteNew instead */
    public const string WRITE_NEW = OpenMode::WriteNew->value;

    /** @deprecated use AccessMode::ReadOnly instead */
    public const int READONLY = AccessMode::ReadOnly->value;

    /** @deprecated use AccessMode::WriteOnly instead */
    public const int WRITEONLY = AccessMode::WriteOnly->value;

    /** @deprecated use AccessMode::ReadWrite instead */
    public const int ALL = AccessMode::ReadWrite->value;

    /**
     * The current context or null if none passed.
     *
     * @var resource|null
     */
    public $context;

    /**
     * switch whether class has already been registered as stream wrapper or not
     */
    protected static bool $registered = false;

    private static FileSystem|null $fileSystem = null;

    private FileStream|null $file = null;

    /** @var Iterator<string, vfsStreamContent>|null */
    private Iterator|null $dirIterator = null;

    /**
     * method to register the stream wrapper
     *
     * Please be aware that a call to this method will reset the root element
     * to null.
     * If the stream is already registered the method returns silently. If there
     * is already another stream wrapper registered for the scheme used by
     * vfsStream a vfsStreamException will be thrown.
     *
     * @throws  vfsStreamException
     */
    public static function register(): void
    {
        self::fileSystem()->reset();
        if (self::$registered === true) {
            return;
        }

        if (@stream_wrapper_register(vfsStream::SCHEME, self::class) === false) {
            throw new vfsStreamException(
                'A handler has already been registered for the ' . vfsStream::SCHEME . ' protocol.',
            );
        }

        self::$registered = true;
    }

    /**
     * Unregisters a previously registered URL wrapper for the vfs scheme.
     *
     * If this stream wrapper wasn't registered, the method returns silently.
     *
     * If unregistering fails, or if the URL wrapper for vfs:// was not
     * registered with this class, a vfsStreamException will be thrown.
     *
     * @throws vfsStreamException
     *
     * @since  1.6.0
     */
    public static function unregister(): void
    {
        if (! self::$registered) {
            if (in_array(vfsStream::SCHEME, stream_get_wrappers())) {
                throw new vfsStreamException(
                    'The URL wrapper for the protocol ' . vfsStream::SCHEME .
                    ' was not registered with this version of vfsStream.',
                );
            }

            return;
        }

        if (! @stream_wrapper_unregister(vfsStream::SCHEME)) {
            throw new vfsStreamException(
                'Failed to unregister the URL wrapper for the ' . vfsStream::SCHEME . ' protocol.',
            );
        }

        self::$registered = false;
    }

    /**
     * sets the root content
     */
    public static function setRoot(vfsStreamDirectory $root): vfsStreamDirectory
    {
        self::fileSystem()->setRoot($root);

        return $root;
    }

    /**
     * returns the root content
     */
    public static function getRoot(): vfsStreamDirectory|null
    {
        return self::fileSystem()->root();
    }

    /**
     * sets quota for disk space
     *
     * @since  1.1.0
     */
    public static function setQuota(Quota $quota): void
    {
        self::fileSystem()->setQuota($quota);
    }

    private static function fileSystem(): FileSystem
    {
        return self::$fileSystem ??= new FileSystem();
    }

    /**
     * open the stream
     *
     * @param string      $path        the path to open
     * @param string      $mode        mode for opening
     * @param int         $options     options for opening
     * @param string|null $opened_path full path that was actually opened
     */
    public function stream_open(string $path, string $mode, int $options, string|null $opened_path = null): bool
    {
        $openMode = OpenMode::tryFrom(str_replace(['t', 'b', '+'], '', $mode));
        if ($openMode === null) {
            if (($options & STREAM_REPORT_ERRORS) === STREAM_REPORT_ERRORS) {
                trigger_error(
                    'Illegal mode ' . str_replace(['t', 'b', '+'], '', $mode)
                    . ', use r, w, a, x  or c, flavoured with t, b and/or +',
                    E_USER_WARNING,
                );
            }

            return false;
        }

        $this->file = null;
        $openedFile = self::fileSystem()->openFile(Path::ofUrl($path), $openMode, $options);
        if ($openedFile === null) {
            return false;
        }

        $this->file = new FileStream(
            $openedFile,
            AccessMode::of($openMode, str_contains($mode, '+')),
            self::fileSystem(),
        );

        return true;
    }

    /**
     * closes the stream
     *
     * @see     https://github.com/mikey179/vfsStream/issues/40
     */
    public function stream_close(): void
    {
        $this->openedFile()->lock($this, LOCK_UN);
    }

    /**
     * read the stream up to $count bytes
     *
     * @param int $count amount of bytes to read
     */
    public function stream_read(int $count): string
    {
        return $this->openedFile()->read($count);
    }

    /**
     * writes data into the stream
     *
     * @return  int     amount of bytes written
     */
    public function stream_write(string $data): int
    {
        return $this->openedFile()->write($data);
    }

    /**
     * truncates a file to a given length
     *
     * @param int $size length to truncate file to
     *
     * @since   1.1.0
     */
    public function stream_truncate(int $size): bool
    {
        return $this->openedFile()->truncate($size);
    }

    /**
     * sets metadata like owner, user or permissions
     *
     * @since   1.1.0
     */
    public function stream_metadata(string $path, int $option, mixed $var): bool
    {
        return self::fileSystem()->changeMetadata(Path::ofUrl($path), $option, $var);
    }

    /**
     * checks whether stream is at end of file
     */
    public function stream_eof(): bool
    {
        return $this->openedFile()->eof();
    }

    /**
     * returns the current position of the stream
     */
    public function stream_tell(): int
    {
        return $this->openedFile()->tell();
    }

    /**
     * seeks to the given offset
     */
    public function stream_seek(int $offset, int $whence): bool
    {
        return $this->openedFile()->seek($offset, $whence);
    }

    /**
     * flushes unstored data into storage
     */
    public function stream_flush(): bool
    {
        return true;
    }

    /**
     * returns status of stream
     *
     * @return array<int|string, int>|false
     */
    public function stream_stat(): array|false
    {
        return $this->openedFile()->stat();
    }

    /**
     * retrieve the underlaying resource
     *
     * Please note that this method always returns false as there is no
     * underlaying resource to return.
     *
     * @see     https://github.com/mikey179/vfsStream/issues/3
     *
     * @since   0.9.0
     */
    public function stream_cast(int $cast_as): bool
    {
        return false;
    }

    /**
     * set lock status for stream
     *
     * @see     https://github.com/mikey179/vfsStream/issues/6
     * @see     https://github.com/mikey179/vfsStream/issues/31
     * @see     https://github.com/mikey179/vfsStream/issues/40
     *
     * @since   0.10.0
     */
    public function stream_lock(int $operation): bool
    {
        if ((LOCK_NB & $operation) === LOCK_NB) {
            $operation -= LOCK_NB;
        }

        return $this->openedFile()->lock($this, $operation);
    }

    /**
     * sets options on the stream; none of them is supported
     *
     * @see     https://github.com/mikey179/vfsStream/issues/15
     * @see     http://www.php.net/manual/streamwrapper.stream-set-option.php
     */
    public function stream_set_option(int $option, mixed $arg1, mixed $arg2): bool
    {
        return false;
    }

    /**
     * remove the data under the given path
     */
    public function unlink(string $path): bool
    {
        return self::fileSystem()->unlink(Path::ofUrl($path), $path);
    }

    /**
     * rename from one path to another
     */
    public function rename(string $path_from, string $path_to): bool
    {
        return self::fileSystem()->rename(Path::ofUrl($path_from), Path::ofUrl($path_to));
    }

    /**
     * creates a new directory
     */
    public function mkdir(string $path, int $mode, int $options): bool
    {
        return self::fileSystem()->mkdir(Path::ofUrl($path), $mode, $options);
    }

    /**
     * removes a directory
     *
     * @todo    consider $options with STREAM_MKDIR_RECURSIVE
     */
    public function rmdir(string $path, int $options): bool
    {
        return self::fileSystem()->rmdir(Path::ofUrl($path));
    }

    /**
     * opens a directory
     */
    public function dir_opendir(string $path, int $options): bool
    {
        $dir = self::fileSystem()->findDirectory(Path::ofUrl($path));
        if ($dir === null || ! $dir->isReadable(vfsStream::getCurrentUser(), vfsStream::getCurrentGroup())) {
            return false;
        }

        $this->dirIterator = $dir->getIterator();

        return true;
    }

    /**
     * reads directory contents
     */
    public function dir_readdir(): string|false
    {
        $iterator = $this->openedDirectory();
        if (! $iterator->valid()) {
            return false;
        }

        $name = $iterator->current()->getName();
        $iterator->next();

        return $name;
    }

    /**
     * reset directory iteration
     */
    public function dir_rewinddir(): bool
    {
        $this->openedDirectory()->rewind();

        return true;
    }

    /**
     * closes directory
     */
    public function dir_closedir(): bool
    {
        $this->dirIterator = null;

        return true;
    }

    /**
     * returns status of url
     *
     * @param string $path  path of url to return status for
     * @param int    $flags flags set by the stream API
     *
     * @return array<int|string, int>|false
     */
    public function url_stat(string $path, int $flags): array|false
    {
        return self::fileSystem()->stat(Path::ofUrl($path), $path, $flags);
    }

    /**
     * PHP calls the stream_* methods only on a successfully opened stream
     */
    private function openedFile(): FileStream
    {
        return $this->file ?? throw new vfsStreamException('No file has been opened.');
    }

    /**
     * PHP calls the dir_* methods only on a successfully opened directory
     *
     * @return Iterator<string, vfsStreamContent>
     */
    private function openedDirectory(): Iterator
    {
        return $this->dirIterator ?? throw new vfsStreamException('No directory has been opened.');
    }
}

class_alias('bovigo\vfs\vfsStreamWrapper', 'org\bovigo\vfs\vfsStreamWrapper');
