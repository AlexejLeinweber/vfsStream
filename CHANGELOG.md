# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/de/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

This project continues [bovigo/vfsStream](https://github.com/bovigo/vfsStream) from its unreleased development state after version 1.6.11. The changes below are relative to 1.6.11, the last release of the original; for earlier versions see the [changelog of the original](https://github.com/bovigo/vfsStream/blob/master/CHANGELOG.md). Entries marked as BC break require changes in code using vfsStream.

## [Unreleased]

### Added

- `README.md` names the public API that later 1.x versions keep compatible: everything outside the namespace `Alein\VfsStream\Internal` that is not marked `@internal`

### Changed

- **BC break:** `File` has no stream methods anymore: `open()`, `openForAppend()`, `openWithTruncate()`, `read()`, `readUntilEnd()`, `write()`, `truncate()`, `eof()`, `position()`, `seek()`, `lock()`, `unlock()` and `getResourceId()` are gone, as reading and writing through them moved the position that all open handles of the file share; use PHP's file functions on `$file->url()`, which also update the times of the file like before
- **BC break:** `VfsStream`, `StreamWrapper`, `Content\StringBasedFileContent`, `Visitor\PrintVisitor` and `Visitor\StructureVisitor` are final, and the protected members `File::$exclusiveLock`, `File::$sharedLock`, `File::setExclusiveLock()`, `File::addSharedLock()` and `Directory::relativePath()` are private
- **BC break:** `Content\FileContent` has no method `readUntilEnd()` anymore; its method `position()` and `File::fileContent()` are part of the public API

## [1.0.0-alpha4] - 2026-12-26

### Added

- Add `VfsStream::setCaseSensitive()` and `VfsStream::isCaseSensitive()`: without case sensitivity a path finds an entry in any case of its ASCII letters, while the entry keeps the name it was created with, like on the default file systems of macOS and Windows
- `VfsStream::setup()` and `VfsStream::create()` accept any node in a structure, such as a `Directory` created with permissions or an `ErroneousDirectory`, not only a `File`
- Add `VfsStream::freezeTime()`, `VfsStream::unfreezeTime()` and `VfsStream::time()`: created and changed nodes get the frozen time instead of the current time, and `VfsStream::reset()` unfreezes it
- Add `UPGRADE.md` and the Rector set `rector/mikey179-vfsstream.php`, which upgrade code written for `mikey179/vfsstream` 1.6

### Changed

- **BC break:** `VfsStream::setup()` and `VfsStream::create()` throw an `InvalidArgumentException` for a node whose key in the structure is neither its name nor an integer; the key was ignored
- **BC break:** `at()`, `chmod()`, `chown()`, `chgrp()`, `setLastModified()`, `setLastAccessed()` and `setLastAttributeModified()` of `Node` and `BaseNode` and `File::setContent()` declare `static` as return type, so a chain keeps the type of the node; implementations of `Node` have to declare `static` as well

## [1.0.0-alpha3] - 2026-12-25

### Added

- Add `VfsStream::reset()` and `StreamWrapper::reset()`, which restore the global state: no root directory, no quota, umask 0000, dotfiles enabled and the user and group of the process
- Add PHPUnit extension `Alein\VfsStream\PHPUnit\ResetExtension`, which calls `VfsStream::reset()` after each test
- Add `ErroneousDirectory` and `VfsStream::newErroneousDirectory()`: a directory that triggers a warning with the given message and fails on open, read, create or remove of an entry through `vfs://` URLs
- Add `VfsStream::copyToFileSystem()`, which writes the entries below a directory to the real file system, the counterpart of `VfsStream::copyFromFileSystem()`
- Add `VfsStream::DEFAULT_MAX_FILE_SIZE`, the default maximum size of files whose content `copyFromFileSystem()` and `copyToFileSystem()` copy
- Add PHPUnit constraint `Alein\VfsStream\PHPUnit\HasStructure` and trait `StructureAssertions` with `assertDirectoryHasStructure()`, which compare all entries below a directory with a structure in the format of `VfsStream::setup()`

### Changed

- `mkdir()`, `rmdir()`, `chmod()`, `chown()` and `chgrp()` trigger a warning when they fail, like for a native file, and so does `unlink()` in a directory without write permission
- `fread()` on a stream opened for writing and `fwrite()` on a stream opened for reading trigger a notice, like for a native file

### Fixed

- A trailing slash or `/.` requires a directory: `vfs://root/file.txt/` and `vfs://root/file.txt/.` are not found, `fopen()` fails for any URL with a trailing slash, and `rename()` of a file to a URL with a trailing slash fails

## [1.0.0-alpha2] - 2026-12-24

### Added

- Add `VfsStream::setCurrentUser()` and `VfsStream::setCurrentGroup()` to check permissions for another user or group than the one of the PHP process
- `stream_set_blocking()` and `stream_set_read_buffer()` succeed like for a native file; `stream_set_timeout()` and `stream_set_write_buffer()` still fail, as they do for a native file

### Changed

- `VfsStream::inspect()` always returns the given visitor and declares it as its return type, so `VfsStream::inspect(new StructureVisitor())->getStructure()` passes static analysis
- **BC break:** `VfsStream::setup()` and `VfsStream::create()` throw an `InvalidArgumentException` for a structure value that is neither an array, a string, a `FileContent` nor a `File`; such values were skipped silently
- **BC break:** A file can not have an empty name: `VfsStream::newFile('')` and `File::rename('')` throw a `VfsStreamException`
- **BC break:** `Quota`, `OpenedFile`, `DotDirectory` and `ContainerIterator` moved to the namespace `Alein\VfsStream\Internal`; like everything in it they are internal and may change without notice
- **BC break:** `StreamWrapper::setQuota()` is internal, use `VfsStream::setQuota()` instead

### Fixed

- `File::getResourceId()` no longer triggers an "Undefined array key" warning for a stream not opened through vfsStream before throwing its exception
- The warnings of `stat()` for a missing path and of `fopen()` for an illegal mode no longer contain stray spaces
- `rename()` of a directory into its own subtree fails with an "Invalid argument" warning instead of detaching the directory; for the root directory it emptied the whole file system
- `rename()` out of a non-writable directory triggers a "Permission denied" warning instead of failing silently
- A stream reports its end only after a read found no more data, so it sees data that another handle appends after it reached the end; reading moves the position only by the bytes actually read, not beyond the end of the file
- `Directory::removeChild()` with a path such as `sub/file.php` removes only that nested child instead of the whole directory `sub`
- `Directory::getChild()` searches a matching subdirectory once instead of twice per level, which made lookups exponentially slower with the depth of the path
- A stream opened with mode `a` always writes to the end of the file, also after `fseek()` and when another handle has written in between; so far it overwrote existing data
- Writing behind the end of a file fills the gap with null bytes instead of placing the data directly at the end; `LargeFileContent` grows to the end of the written data
- `rename()` no longer replaces a file with a directory, a directory with a file or a non-empty directory; it fails with a "Not a directory", "Is a directory" or "Directory not empty" warning and keeps both
- A path is only looked up inside the root directory if its first segment is the root's name: with a root `root`, `vfs://rootdir/file` no longer resolves to `vfs://root/rootdir/file`
- With a quota, `ftruncate()` of a non-empty file grows it by the space left instead of cutting it down to the space left, existing bytes can be overwritten when the quota is reached, and a gap created by writing behind the end counts against the quota
- `chmod()`, `chown()` and `chgrp()` no longer require write permission on the directory of the file, only ownership of the file
- `fopen()` checks the permissions of an existing file for the access the mode asks for: `r+`, `w+`, `a+` and `c+` need read and write permission, `c` needs write permission only; a denied open no longer truncates the file
- Permissions are checked when a file is opened, not on each access: an open stream keeps its access when the permissions change afterwards, and the stream that created a read-only file can write to it
- A path is resolved through a directory only with execute permission on it: without it the entries of the directory are not found and can not be created, removed or renamed
- Only path separators are trimmed from the end of a URL, so a trailing space or line feed belongs to the name; any number of consecutive slashes counts as one
- `..` is only resolved behind an existing directory: `vfs://root/file.txt/..` and `vfs://root/missing/..` are not found; a recursive `mkdir()` resolves it by name, like PHP does
- `mkdir()` without a root directory creates a nested path only with the recursive flag
- A stream opened with mode `a` or `a+` starts at position 0, so `a+` reads from the beginning of the file
- `feof()` is false until a read found no more data, also for an empty file and after `fseek()` to the end
- Writing to a file, truncating it and opening it with mode `w` update `filectime()`
- `stat()` reports a link count of 1 for files and 2 for directories instead of 0
- `fwrite()` on a stream opened for reading and `fread()` on a stream opened for writing return `false` instead of `0` and `''`
- `touch()`, writing to a file and changing times, owner, group or content through the API clear PHP's stat cache, so `filemtime()` and the other stat functions return the new value without calling `clearstatcache()`

## [1.0.0-alpha1] - 2026-12-24

### Added

- Add inode support (taken over from the unreleased development of the original)
- Add enums `Alein\VfsStream\ContentType`, `Alein\VfsStream\OpenMode` and `Alein\VfsStream\AccessMode`

### Changed

- **BC break:** All methods of `Alein\VfsStream\Visitor\Visitor` are declared with `self` as return type (taken over from the unreleased development of the original)
- **BC break:** `StreamWrapper::setRoot()` and `StreamWrapper::getRoot()` require and return `Alein\VfsStream\Directory` instead of `Alein\VfsStream\Container` (taken over from the unreleased development of the original)
- **BC break:** `VfsStream::newFile()`, `VfsStream::newBlock()`, `Alein\VfsStream\File` and `Alein\VfsStream\BlockDevice` throw an exception if the filename contains a forward slash (`/`) (taken over from the unreleased development of the original)
- **BC break:** Namespace changed from `org\bovigo\vfs` to `Alein\VfsStream`; the old namespace is gone, and so is `bovigo\vfs` from the unreleased development of the original
- **BC break:** Classes and interfaces lost their `vfsStream` prefix:
  - `vfsStream` => `VfsStream`
  - `vfsStreamException` => `VfsStreamException`
  - `vfsStreamWrapper` => `StreamWrapper`
  - `vfsStreamContent` => `Node`
  - `vfsStreamAbstractContent` => `BaseNode`
  - `vfsStreamContainer` => `Container`
  - `vfsStreamContainerIterator` => `ContainerIterator`
  - `vfsStreamDirectory` => `Directory`
  - `vfsStreamFile` => `File`
  - `vfsStreamBlock` => `BlockDevice`
  - `vfsStreamErroneousFile` => `ErroneousFile`
  - `visitor\vfsStreamVisitor` => `Visitor\Visitor`
  - `visitor\vfsStreamAbstractVisitor` => `Visitor\BaseVisitor`
  - `visitor\vfsStreamPrintVisitor` => `Visitor\PrintVisitor`
  - `visitor\vfsStreamStructureVisitor` => `Visitor\StructureVisitor`
  - the sub-namespaces `content` and `visitor` are now `Content` and `Visitor`
- **BC break:** Raised minimum required PHP version to 8.5.0
- **BC break:** All properties, parameters, return values and class constants carry native type declarations; subclasses have to declare compatible types
- **BC break:** `File::withContent()` and `File::setContent()` throw a `TypeError` instead of an `InvalidArgumentException` when given content is neither a string nor a `Alein\VfsStream\Content\FileContent`
- **BC break:** `StreamWrapper::stream_stat()`, `StreamWrapper::url_stat()` and `StreamWrapper::dir_readdir()` declare `array|false` and `string|false` as return types
- **BC break:** `VfsStream::copyFromFileSystem()` throws a `Alein\VfsStream\VfsStreamException` when a file cannot be read
- **BC break:** `Node::getType()` returns a `Alein\VfsStream\ContentType`; the constants `Node::TYPE_FILE`, `Node::TYPE_DIR` and `Node::TYPE_BLOCK` are replaced by its cases
- **BC break:** `Quota`, `DotDirectory`, `BlockDevice`, `ErroneousFile`, `ContainerIterator` and `Content\LargeFileContent` are final
- **BC break:** `File::getResourceId()` throws a `Alein\VfsStream\VfsStreamException` for a resource not opened through vfsStream
- **BC break:** `ContainerIterator::current()` and `ContainerIterator::key()` throw an `OutOfBoundsException` behind the last child instead of returning `null`
- **BC break:** `BlockDevice` accepts `0` as name
- **BC break:** Methods whose names did not say what they do were renamed:
  - `lastModified()`, `lastAccessed()`, `lastAttributeModified()` => `setLastModified()`, `setLastAccessed()`, `setLastAttributeModified()`
  - `File::withContent()` => `File::setContent()`, which was its alias before
  - `Node::appliesTo()` => `Node::matchesPath()`
  - `VfsStream::useDotfiles()` => `VfsStream::dotfilesEnabled()`
  - `Directory::sizeSummarized()` => `Directory::totalSize()`
  - `File::getContent()` => `File::content()`, `File::getContentObject()` => `File::fileContent()`
  - the current position is `position()` everywhere: `FileContent::bytesRead()`, `File::getBytesRead()` and `OpenedFile::getBytesRead()` were renamed
  - `Node::getUser()` => `Node::getOwner()`, `Node::isOwnedByUser()` => `Node::isOwnedBy()`
  - `OpenedFile::getBaseFile()` => `OpenedFile::file()`
- **BC break:** Parameters were renamed, which matters for named arguments: nodes are `$node` instead of `$content`, directories `$directory` instead of `$dir`, lock holders `$owner` instead of `$resource`, and the sizes of `LargeFileContent::withKilobytes()` and its siblings `$kilobytes`, `$megabytes`, `$gigabytes`

### Removed

- **BC break:** Removed the mode constants of `StreamWrapper` (`READ`, `TRUNCATE`, `APPEND`, `WRITE`, `WRITE_NEW`, `READONLY`, `WRITEONLY`, `ALL`) in favour of `OpenMode` and `AccessMode`
- **BC break:** Removed the protected members of `StreamWrapper`; its logic moved to internal classes
- **BC break:** Removed the protected property `StructureVisitor::$current`
- **BC break:** Removed the protected property `BaseNode::$type`; `File`, `BlockDevice` and `Directory` implement `getType()`, other subclasses of `BaseNode` have to implement it themselves
- **BC break:** The protected methods `Directory::updateModifications()`, `Directory::getRealChildName()` and `Directory::getChildName()` are replaced by `touchModificationTimes()` and `relativePath()`

[unreleased]: https://github.com/AlexejLeinweber/vfsStream/compare/v1.0.0-alpha4...HEAD
[1.0.0-alpha4]: https://github.com/AlexejLeinweber/vfsStream/compare/v1.0.0-alpha3...v1.0.0-alpha4
[1.0.0-alpha3]: https://github.com/AlexejLeinweber/vfsStream/compare/v1.0.0-alpha2...v1.0.0-alpha3
[1.0.0-alpha2]: https://github.com/AlexejLeinweber/vfsStream/compare/v1.0.0-alpha1...v1.0.0-alpha2
[1.0.0-alpha1]: https://github.com/AlexejLeinweber/vfsStream/releases/tag/v1.0.0-alpha1
