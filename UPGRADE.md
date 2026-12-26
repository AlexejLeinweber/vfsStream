# Upgrading from mikey179/vfsstream

alein/vfsstream continues [bovigo/vfsStream](https://github.com/bovigo/vfsStream) from its version 1.6, which is
published on Packagist as `mikey179/vfsstream`. It requires PHP 8.5 or later. A Rector set renames classes,
methods and constants; what it can not change is listed below.

## 1. Install alein/vfsstream next to the original

```sh
composer require --dev alein/vfsstream:^1.0@alpha rector/rector
```

Keep `mikey179/vfsstream` installed for now: Rector reads the return types of its classes to find the method
calls to rename.

## 2. Run Rector

Create a `rector.php` in your project, or add the set to the one you have:

```php
<?php

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([__DIR__ . '/tests'])
    ->withSets([__DIR__ . '/vendor/alein/vfsstream/rector/mikey179-vfsstream.php'])
    ->withImportNames(removeUnusedImports: true);
```

Preview the changes, then apply them:

```sh
vendor/bin/rector process --dry-run
vendor/bin/rector process
```

If `mikey179/vfsstream` is no longer installed, run `vendor/bin/rector process` twice: the first run renames the
classes, the second one the methods called on them.

### What the set changes

| mikey179/vfsstream (`org\bovigo\vfs\…`) | alein/vfsstream (`Alein\VfsStream\…`) |
|---|---|
| `vfsStream` | `VfsStream` |
| `vfsStreamException` | `VfsStreamException` |
| `vfsStreamWrapper` | `StreamWrapper` |
| `vfsStreamContent` | `Node` |
| `vfsStreamAbstractContent` | `BaseNode` |
| `vfsStreamContainer` | `Container` |
| `vfsStreamDirectory` | `Directory` |
| `vfsStreamFile` | `File` |
| `vfsStreamBlock` | `BlockDevice` |
| `vfsStreamContainerIterator`, `DotDirectory`, `Quota` | `Internal\ContainerIterator`, `Internal\DotDirectory`, `Internal\Quota` |
| `content\FileContent` and the other classes in `content` | `Content\FileContent` and so on |
| `visitor\vfsStreamVisitor` | `Visitor\Visitor` |
| `visitor\vfsStreamAbstractVisitor` | `Visitor\BaseVisitor` |
| `visitor\vfsStreamPrintVisitor` | `Visitor\PrintVisitor` |
| `visitor\vfsStreamStructureVisitor` | `Visitor\StructureVisitor` |
| `vfsStreamContent::TYPE_FILE`, `TYPE_DIR`, `TYPE_BLOCK` | `ContentType::File`, `ContentType::Directory`, `ContentType::Block` |

| Method | Renamed to |
|---|---|
| `vfsStream::useDotfiles()` | `VfsStream::dotfilesEnabled()` |
| `lastModified()`, `lastAccessed()`, `lastAttributeModified()` | `setLastModified()`, `setLastAccessed()`, `setLastAttributeModified()` |
| `appliesTo()` | `matchesPath()` |
| `getUser()`, `isOwnedByUser()` | `getOwner()`, `isOwnedBy()` |
| `vfsStreamFile::withContent()` | `File::setContent()` |
| `vfsStreamFile::getContent()` | `File::content()` |
| `SeekableFileContent::bytesRead()` | `position()` |
| `vfsStreamDirectory::sizeSummarized()` | `Directory::totalSize()` |

Methods of your own visitors that implement `visit()`, `visitFile()`, `visitDirectory()` or `visitBlockDevice()`
get the return type `Visitor`.

## 3. Remove the original

```sh
composer remove --dev mikey179/vfsstream
```

Remove `rector/rector` too, unless you use it otherwise.

## 4. Changes to make by hand

- **Quota:** `vfsStreamWrapper::setQuota(new Quota($bytes))` becomes `VfsStream::setQuota($bytes)`; `Quota` is internal.
- **Mode constants:** the constants `READ`, `WRITE`, `APPEND` and so on of `vfsStreamWrapper` are gone. Use the enums
  `OpenMode` and `AccessMode`.
- **Subclasses and implementations:** all properties, parameters and return values carry native types, which
  subclasses have to repeat. The chaining methods of `Node`, such as `at()`, `chmod()` or `setLastModified()`,
  return `static`. A subclass of `BaseNode` implements `getType()` and returns a `ContentType`.
- **Final classes:** `VfsStream`, `StreamWrapper`, `BlockDevice`, `Content\StringBasedFileContent`,
  `Content\LargeFileContent`, `Visitor\PrintVisitor` and `Visitor\StructureVisitor` can not be extended.
- **Stream methods of files:** `File` has no methods to read, write, seek or lock its content, such as `open()`,
  `read()`, `write()`, `seek()`, `eof()`, `lock()` or `getBytesRead()`. Use PHP's file functions on `$file->url()`, or
  `$file->content()` and `$file->setContent()`; `isLocked()`, `hasSharedLock()` and `hasExclusiveLock()` remain.
- **Removed protected members:** the protected members of `StreamWrapper`, `StructureVisitor::$current`, and
  `Directory::updateModifications()`, `getRealChildName()` and `getChildName()`. The lock properties of `File` and
  `Directory::relativePath()` are private.
- **Named arguments:** parameters were renamed: nodes are `$node` instead of `$content`, directories `$directory`
  instead of `$dir`.
- **Stricter input:**
  - File names must not be empty and must not contain a `/`.
  - `setContent()` accepts only a string or a `FileContent`.
  - `VfsStream::setup()` and `VfsStream::create()` reject structure values other than arrays, strings,
    `FileContent` and nodes, and the key of a node must be its name or an integer.
  - `copyFromFileSystem()` throws a `VfsStreamException` for a file it can not read.

## 5. Behaviour that may change test results

vfsStream behaves like a native file system in more cases, so tests that relied on the old behaviour can fail:

- A failing `mkdir()`, `rmdir()`, `chmod()`, `chown()`, `chgrp()` or `unlink()` triggers a warning, and `fread()` or
  `fwrite()` against the open mode triggers a notice and returns `false`.
- Permissions are checked when a file is opened, and entries of a directory are only reachable with execute
  permission on it.
- A trailing slash requires a directory; `..` is only resolved behind an existing directory.
- `rename()` does not replace a non-empty directory, nor a file with a directory or the other way round.
- Mode `a` always writes to the end of the file, and writing behind the end fills the gap with null bytes.
- PHP's stat cache is cleared when vfsStream changes a file, so `clearstatcache()` is no longer needed.

The [changelog](CHANGELOG.md) lists every change.

## New in alein/vfsstream

- `Alein\VfsStream\PHPUnit\ResetExtension` resets vfsStream after each test.
- `assertDirectoryHasStructure()` compares a directory with a structure in the format of `VfsStream::setup()`.
- `ErroneousDirectory` and `ErroneousFile` simulate failing file system operations.
- `VfsStream::copyToFileSystem()` writes a directory to the real file system for debugging.
- `VfsStream::setCurrentUser()` and `setCurrentGroup()` check permissions for another user or group.
- `VfsStream::freezeTime()` gives created and changed files a fixed time.
- `VfsStream::setCaseSensitive(false)` simulates the case-insensitive file systems of macOS and Windows.
