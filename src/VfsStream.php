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
use Alein\VfsStream\Visitor\Visitor;
use DirectoryIterator;
use InvalidArgumentException;

use function array_map;
use function explode;
use function file_get_contents;
use function filetype;
use function function_exists;
use function implode;
use function is_array;
use function is_string;
use function octdec;
use function posix_getgid;
use function posix_getuid;
use function preg_match;
use function rawurldecode;
use function sprintf;
use function str_replace;
use function strlen;
use function strpos;
use function substr;
use function trim;

/** @api */
class VfsStream
{
    public const string SCHEME = 'vfs';

    public const int OWNER_ROOT = 0;

    public const int OWNER_USER_1 = 1;

    public const int OWNER_USER_2 = 2;

    public const int GROUP_ROOT = 0;

    public const int GROUP_USER_1 = 1;

    public const int GROUP_USER_2 = 2;
    protected static int $umask = 0000;
    private static bool $dotFiles = true;

    /** prepends the scheme to the given URL */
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
        // remove line feeds and trailing whitespaces and path separators
        $path = trim($url, " \t\r\n\0\x0B/\\");
        $path = substr($path, strlen(self::SCHEME . '://'));
        $path = str_replace('\\', '/', $path);
        // replace double slashes with single slashes
        $path = str_replace('//', '/', $path);

        return rawurldecode($path);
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
     * content.
     *
     * @param array<string, mixed> $structure directory structure to add under root directory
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
     * content.
     *
     * If no baseDir is given it will try to add the structure to the existing
     * root directory without replacing existing childs except those with equal
     * names.
     *
     * @param array<string, mixed> $structure directory structure to add under root directory
     * @param Directory|null       $baseDir   base directory to add structure to
     *
     * @throws InvalidArgumentException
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
    protected static function addStructure(array $structure, Directory $baseDir): Directory
    {
        foreach ($structure as $name => $data) {
            $name = (string) $name;
            if (is_array($data) === true) {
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
            } elseif ($data instanceof File) {
                $baseDir->addChild($data);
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
     * does not exceed the given $maxFileSize which defaults to 1024 KB. In case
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
        int $maxFileSize = 1048576,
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
                        (int) octdec(substr(sprintf('%o', $fileinfo->getPerms()), -4)),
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
                                (int) octdec(substr(sprintf('%o', $fileinfo->getPerms()), -4)),
                            )->at($baseDir),
                            $maxFileSize,
                        );
                    }

                    break;

                case 'block':
                    self::newBlock(
                        $fileinfo->getFilename(),
                        (int) octdec(substr(sprintf('%o', $fileinfo->getPerms()), -4)),
                    )->at($baseDir);
                    break;
            }
        }

        return $baseDir;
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
     * If the system does not support posix_getuid() the current user will be root (0).
     */
    public static function getCurrentUser(): int
    {
        return function_exists('posix_getuid') ? posix_getuid() : self::OWNER_ROOT;
    }

    /**
     * If the system does not support posix_getgid() the current group will be root (0).
     */
    public static function getCurrentGroup(): int
    {
        return function_exists('posix_getgid') ? posix_getgid() : self::GROUP_ROOT;
    }

    /**
     * If the given content is null it will fall back to use the current root
     * directory of the stream wrapper.
     *
     * Returns given visitor for method chaining comfort.
     *
     * @param Visitor   $visitor the visitor who inspects
     * @param Node|null $node    directory structure to inspect
     *
     * @throws InvalidArgumentException
     */
    public static function inspect(Visitor $visitor, Node|null $node = null): Visitor
    {
        if ($node !== null) {
            return $visitor->visit($node);
        }

        $root = StreamWrapper::getRoot();
        if ($root === null) {
            throw new InvalidArgumentException('No content given and no root directory set.');
        }

        return $visitor->visitDirectory($root);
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
}
