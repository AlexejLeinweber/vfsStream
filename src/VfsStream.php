<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

use Alein\VfsStream\Content\FileContent;
use Alein\VfsStream\Content\LargeFileContent;
use Alein\VfsStream\Internal\FileSystemExport;
use Alein\VfsStream\Internal\Path;
use Alein\VfsStream\Internal\Quota;
use Alein\VfsStream\Visitor\Visitor;
use DirectoryIterator;
use InvalidArgumentException;
use SplFileInfo;

use function array_map;
use function explode;
use function file_get_contents;
use function filetype;
use function function_exists;
use function get_debug_type;
use function implode;
use function is_array;
use function is_string;
use function posix_getgid;
use function posix_getuid;
use function preg_match;
use function preg_replace;
use function rawurldecode;
use function rtrim;
use function sprintf;
use function str_replace;
use function strlen;
use function strpos;
use function substr;
use function time;

final class VfsStream
{
    public const string SCHEME = 'vfs';

    public const int OWNER_ROOT = 0;

    public const int OWNER_USER_1 = 1;

    public const int OWNER_USER_2 = 2;

    public const int GROUP_ROOT = 0;

    public const int GROUP_USER_1 = 1;

    public const int GROUP_USER_2 = 2;

    /** Files above this size in bytes are copied by copyFromFileSystem() and copyToFileSystem() without content. */
    public const int DEFAULT_MAX_FILE_SIZE = 1048576;

    /** Permission bits of a mode, without the bits of the file type */
    private const int PERMISSION_BITS = 07777;
    private static int $umask = 0000;
    private static bool $dotFiles = true;
    private static int|null $currentUser = null;
    private static int|null $currentGroup = null;
    private static int|null $frozenTime = null;
    private static bool $caseSensitive = true;

    /**
     * Returns the URL of the given path, with each path segment percent-encoded.
     *
     * vfsStream decodes every URL it is asked for, because libxml and others hand over encoded URLs. A name
     * containing a sequence like %20 therefore has to pass through this method: in a URL assembled by hand
     * the sequence addresses the decoded name.
     */
    public static function url(string $path): string
    {
        return self::SCHEME . '://' . implode(
            '/',
            array_map(
                'rawurlencode',    // ensure single path parts are correctly urlencoded
                explode(
                    '/',
                    str_replace('\\', '/', $path),  // ensure correct directory separator
                ),
            ),
        );
    }

    /** restores the path from the url */
    public static function path(string $url): string
    {
        $path = substr(rtrim($url, '/\\'), strlen(self::SCHEME . '://'));
        $path = str_replace('\\', '/', $path);

        return rawurldecode(preg_replace('~/+~', '/', $path) ?? $path);
    }

    /**
     * sets new umask setting and returns previous umask setting
     *
     * If no value is given only the current umask setting is returned.
     */
    public static function umask(int|null $umask = null): int
    {
        $oldUmask = self::$umask;
        if ($umask !== null) {
            self::$umask = $umask;
        }

        return $oldUmask;
    }

    /**
     * Instead of
     * StreamWrapper::register();
     * StreamWrapper::setRoot(VfsStream::newDirectory('root'));
     * you can simply do
     * VfsStream::setup()
     * which yields the same result. Additionally, the method returns the
     * freshly created root directory which you can use to make further
     * adjustments to it.
     *
     * Assumed $structure contains an array like this:
     * <code>
     * [
     *     'Core' => [
     *         'AbstractFactory' => [
     *             'test.php'    => 'some text content',
     *             'other.php'   => 'Some more text content',
     *             'Invalid.csv' => 'Something else',
     *         ],
     *         'AnEmptyFolder'   => [],
     *         'badlocation.php' => 'some bad content',
     *     ]
     * ]
     * </code>
     * the resulting directory tree will look like this:
     * <pre>
     * root
     * `- Core
     *  |- badlocation.php
     *  |- AbstractFactory
     *  | |- test.php
     *  | |- other.php
     *  | `- Invalid.csv
     *  `- AnEmptyFolder
     * </pre>
     * Arrays will become directories with their key as directory name, and
     * strings becomes files with their key as file name and their value as file
     * content. A Node, such as a File or a Directory created with permissions,
     * owner or times, is added as it is; its key is its name or an integer.
     * Values of any other type than array, string, FileContent or Node are
     * rejected.
     *
     * @param array<string|int, mixed> $structure directory structure to add under root directory
     *
     * @throws InvalidArgumentException When the structure contains a value no directory or file can be created from.
     */
    public static function setup(
        string $rootDirName = 'root',
        int|null $permissions = null,
        array $structure = [],
    ): Directory {
        StreamWrapper::register();

        return self::create($structure, StreamWrapper::setRoot(self::newDirectory($rootDirName, $permissions)));
    }

    /**
     * creates vfsStream directory structure from an array and adds it to given base dir
     *
     * Assumed $structure contains an array like this:
     * <code>
     * [
     *     'Core' => [
     *         'AbstractFactory' => [
     *             'test.php'    => 'some text content',
     *             'other.php'   => 'Some more text content',
     *             'Invalid.csv' => 'Something else',
     *         ],
     *         'AnEmptyFolder'   => [],
     *         'badlocation.php' => 'some bad content',
     *     ]
     * ]
     * </code>
     * the resulting directory tree will look like this:
     * <pre>
     * baseDir
     * `- Core
     *  |- badlocation.php
     *  |- AbstractFactory
     *  | |- test.php
     *  | |- other.php
     *  | `- Invalid.csv
     *  `- AnEmptyFolder
     * </pre>
     * Arrays will become directories with their key as directory name, and
     * strings becomes files with their key as file name and their value as file
     * content. A Node, such as a File or a Directory created with permissions,
     * owner or times, is added as it is; its key is its name or an integer.
     * Values of any other type than array, string, FileContent or Node are
     * rejected.
     *
     * If no baseDir is given it will try to add the structure to the existing
     * root directory without replacing existing childs except those with equal
     * names.
     *
     * @param array<string|int, mixed> $structure directory structure to add under root directory
     * @param Directory|null           $baseDir   base directory to add structure to
     *
     * @throws InvalidArgumentException When no base directory is available or the structure contains a value
     *                                  no directory or file can be created from.
     */
    public static function create(array $structure, Directory|null $baseDir = null): Directory
    {
        if ($baseDir === null) {
            $baseDir = StreamWrapper::getRoot();
        }

        if ($baseDir === null) {
            throw new InvalidArgumentException('No baseDir given and no root directory set.');
        }

        return self::addStructure($structure, $baseDir);
    }

    /**
     * @param mixed[]   $structure subdirectory structure to add
     * @param Directory $baseDir   directory to add the structure to
     */
    private static function addStructure(array $structure, Directory $baseDir): Directory
    {
        foreach ($structure as $key => $data) {
            $name = (string) $key;
            if ($data instanceof Node) {
                if (is_string($key) && ! Path::equal($key, $data->getName())) {
                    throw new InvalidArgumentException(sprintf(
                        'Can not create "%s" from a node named "%s": the key of a node must be its name or an integer.',
                        $key,
                        $data->getName(),
                    ));
                }

                $baseDir->addChild($data);
            } elseif (is_array($data) === true) {
                self::addStructure($data, self::newDirectory($name)->at($baseDir));
            } elseif (is_string($data) === true) {
                $matches = null;
                preg_match('/^\[(.*)\]$/', $name, $matches);
                if ($matches !== []) {
                    self::newBlock($matches[1])->setContent($data)->at($baseDir);
                } else {
                    self::newFile($name)->setContent($data)->at($baseDir);
                }
            } elseif ($data instanceof FileContent) {
                self::newFile($name)->setContent($data)->at($baseDir);
            } else {
                throw new InvalidArgumentException(sprintf(
                    'Can not create "%s": expected an array, a string, a FileContent or a Node, got %s.',
                    $name,
                    get_debug_type($data),
                ));
            }
        }

        return $baseDir;
    }

    /**
     * copies the file system structure from given path into the base dir
     *
     * If no baseDir is given it will try to add the structure to the existing
     * root directory without replacing existing childs except those with equal
     * names.
     * File permissions are copied as well.
     * Please note that file contents will only be copied if their file size
     * does not exceed the given $maxFileSize, by default DEFAULT_MAX_FILE_SIZE. In case
     * the file is larger file content will be mocked, see
     * https://github.com/mikey179/vfsStream/wiki/MockingLargeFiles.
     *
     * @param Directory|null $baseDir     directory to add the structure to
     * @param int            $maxFileSize maximum file size of files to copy content from
     *
     * @throws InvalidArgumentException
     */
    public static function copyFromFileSystem(
        string $path,
        Directory|null $baseDir = null,
        int $maxFileSize = self::DEFAULT_MAX_FILE_SIZE,
    ): Directory {
        if ($baseDir === null) {
            /** @var Directory|null $baseDir **/
            $baseDir = StreamWrapper::getRoot();
        }

        if ($baseDir === null) {
            throw new InvalidArgumentException('No baseDir given and no root directory set.');
        }

        $dir = new DirectoryIterator($path);
        foreach ($dir as $fileinfo) {
            switch (filetype($fileinfo->getPathname())) {
                case 'file':
                    $size = $fileinfo->getSize();
                    if ($size === false) {
                        throw new VfsStreamException('Could not determine the size of ' . $fileinfo->getPathname());
                    }

                    if ($size <= $maxFileSize) {
                        $content = file_get_contents($fileinfo->getPathname());
                        if ($content === false) {
                            throw new VfsStreamException('Could not read ' . $fileinfo->getPathname());
                        }
                    } else {
                        $content = new LargeFileContent($size);
                    }

                    self::newFile(
                        $fileinfo->getFilename(),
                        self::permissionsOf($fileinfo),
                    )
                        ->setContent($content)
                        ->at($baseDir);
                    break;

                case 'dir':
                    if (! $fileinfo->isDot()) {
                        self::copyFromFileSystem(
                            $fileinfo->getPathname(),
                            self::newDirectory(
                                $fileinfo->getFilename(),
                                self::permissionsOf($fileinfo),
                            )->at($baseDir),
                            $maxFileSize,
                        );
                    }

                    break;

                case 'block':
                    self::newBlock(
                        $fileinfo->getFilename(),
                        self::permissionsOf($fileinfo),
                    )->at($baseDir);
                    break;
            }
        }

        return $baseDir;
    }

    /**
     * Writes the entries below the given directory, the root directory by default, to a directory of the real
     * file system, for example to inspect what the code under test created.
     *
     * The target is created if it does not exist; an existing target has to be an empty directory. Permissions
     * as well as modification and access times are copied. Files whose size exceeds $maxFileSize get their
     * size, but no content, which takes little disk space on most file systems. Block devices are written as files.
     *
     * @param int $maxFileSize maximum file size of files to copy content from
     *
     * @throws InvalidArgumentException
     * @throws VfsStreamException
     */
    public static function copyToFileSystem(
        string $path,
        Directory|null $directory = null,
        int $maxFileSize = self::DEFAULT_MAX_FILE_SIZE,
    ): void {
        $directory ??= StreamWrapper::getRoot();
        if ($directory === null) {
            throw new InvalidArgumentException('No directory given and no root directory set.');
        }

        (new FileSystemExport($maxFileSize))->export($directory, $path);
    }

    private static function permissionsOf(SplFileInfo $file): int
    {
        return (int) $file->getPerms() & self::PERMISSION_BITS;
    }

    public static function newFile(string $name, int|null $permissions = null): File
    {
        return new File($name, $permissions);
    }

    /**
     * Returns a new erroneous file with given name.
     *
     * Allows for throwing an error during fopen, fwrite, etc.
     *
     * For example:
     *
     * $file = VfsStream::newErroneousFile('foo.txt', ['open' => 'error message']);
     *
     * Will generate a file that always fails on open and displays "error message".
     *
     * You can set errors for: open, read, write, truncate, tell, seek, stat,
     * eof, and lock.
     *
     * @param string[] $errorMessages Formatted as [action => message], e.g. ['open' => 'error message']
     */
    public static function newErroneousFile(
        string $name,
        array $errorMessages,
        int|null $permissions = null,
    ): ErroneousFile {
        return new ErroneousFile($name, $errorMessages, $permissions);
    }

    /**
     * If the name contains slashes, a new directory structure will be created.
     * The returned directory will always be the parent directory of this
     * directory structure.
     */

    /**
     * Returns a new directory that fails with the given messages on the given actions through vfs:// URLs.
     *
     * You can set errors for: open, read, create and remove, see ErroneousDirectory.
     *
     * @param string[] $errorMessages Formatted as [action => message], e.g. ['open' => 'error message']
     */
    public static function newErroneousDirectory(
        string $name,
        array $errorMessages,
        int|null $permissions = null,
    ): ErroneousDirectory {
        return new ErroneousDirectory($name, $errorMessages, $permissions);
    }

    public static function newDirectory(string $name, int|null $permissions = null): Directory
    {
        if (substr($name, 0, 1) === '/') {
            $name = substr($name, 1);
        }

        $firstSlash = strpos($name, '/');
        if ($firstSlash === false) {
            return new Directory($name, $permissions);
        }

        $ownName = substr($name, 0, $firstSlash);
        $subDirs = substr($name, $firstSlash + 1);
        $directory = new Directory($ownName, $permissions);
        if (strlen($subDirs) > 0) {
            self::newDirectory($subDirs, $permissions)->at($directory);
        }

        return $directory;
    }

    public static function newBlock(string $name, int|null $permissions = null): BlockDevice
    {
        return new BlockDevice($name, $permissions);
    }

    /**
     * Without a user set by setCurrentUser() it is the user of the PHP process, or root (0) if the
     * system does not support posix_getuid().
     */
    public static function getCurrentUser(): int
    {
        return self::$currentUser ?? (function_exists('posix_getuid') ? posix_getuid() : self::OWNER_ROOT);
    }

    /**
     * Sets the user that permissions are checked for; null restores the user of the PHP process.
     * The setting is kept until changed again, also across setup().
     *
     * is_readable(), is_writable() and is_executable() are evaluated by PHP itself against the user
     * of the PHP process and ignore this setting.
     */
    public static function setCurrentUser(int|null $user): void
    {
        self::$currentUser = $user;
    }

    /**
     * Without a group set by setCurrentGroup() it is the group of the PHP process, or root (0) if the
     * system does not support posix_getgid().
     */
    public static function getCurrentGroup(): int
    {
        return self::$currentGroup ?? (function_exists('posix_getgid') ? posix_getgid() : self::GROUP_ROOT);
    }

    /**
     * Sets the group that permissions are checked for; null restores the group of the PHP process.
     * The setting is kept until changed again, also across setup().
     *
     * is_readable(), is_writable() and is_executable() are evaluated by PHP itself against the group
     * of the PHP process and ignore this setting.
     */
    public static function setCurrentGroup(int|null $group): void
    {
        self::$currentGroup = $group;
    }

    /**
     * If the given content is null it will fall back to use the current root
     * directory of the stream wrapper.
     *
     * Returns given visitor for method chaining comfort.
     *
     * @param T         $visitor the visitor who inspects
     * @param Node|null $node    directory structure to inspect
     *
     * @return T
     *
     * @throws InvalidArgumentException
     *
     * @template T of Visitor
     */
    public static function inspect(Visitor $visitor, Node|null $node = null): Visitor
    {
        if ($node !== null) {
            $visitor->visit($node);

            return $visitor;
        }

        $root = StreamWrapper::getRoot();
        if ($root === null) {
            throw new InvalidArgumentException('No content given and no root directory set.');
        }

        $visitor->visitDirectory($root);

        return $visitor;
    }

    /**
     * sets quota to given amount of bytes
     */
    public static function setQuota(int $bytes): void
    {
        StreamWrapper::setQuota(new Quota($bytes));
    }

    public static function dotfilesEnabled(): bool
    {
        return self::$dotFiles;
    }

    public static function disableDotfiles(): void
    {
        self::$dotFiles = false;
    }

    public static function enableDotfiles(): void
    {
        self::$dotFiles = true;
    }

    /**
     * Restores the state before the first setup: no root directory, no quota, umask 0000, dotfiles enabled and the
     * user and group of the process. The stream wrapper stays registered.
     */

    /**
     * Time vfsStream sets as modification, access and change time, as Unix timestamp.
     */
    public static function time(): int
    {
        return self::$frozenTime ?? time();
    }

    /**
     * Stops the clock of vfsStream at the given Unix timestamp: created and changed nodes get this time until the
     * clock is frozen at another time or unfrozen. Timestamps set explicitly, such as by touch() with a time, are
     * kept as given.
     */
    public static function freezeTime(int $timestamp): void
    {
        self::$frozenTime = $timestamp;
    }

    public static function unfreezeTime(): void
    {
        self::$frozenTime = null;
    }

    /**
     * Whether names that differ only in the case of ASCII letters, like readme.md and README.md, name different
     * entries. Without case sensitivity a path finds an entry in any case, while an entry keeps the name it was
     * created with, like on the default file systems of macOS and Windows.
     */
    public static function setCaseSensitive(bool $caseSensitive): void
    {
        self::$caseSensitive = $caseSensitive;
    }

    public static function isCaseSensitive(): bool
    {
        return self::$caseSensitive;
    }

    public static function reset(): void
    {
        StreamWrapper::reset();
        self::$umask = 0000;
        self::$dotFiles = true;
        self::$currentUser = null;
        self::$currentGroup = null;
        self::$frozenTime = null;
        self::$caseSensitive = true;
    }
}
