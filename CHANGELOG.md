Changelog
=========

This project continues [bovigo/vfsStream](https://github.com/bovigo/vfsStream) from its unreleased development state after version 1.6.11. The changes below are relative to 1.6.11, the last release of the original; for earlier versions see the [changelog of the original](https://github.com/bovigo/vfsStream/blob/master/CHANGELOG.md).

Unreleased
----------

  * Add `VfsStream::setCurrentUser()` and `VfsStream::setCurrentGroup()` to check permissions for another user or group than the one of the PHP process
  * `VfsStream::inspect()` always returns the given visitor and declares it as its return type, so `VfsStream::inspect(new StructureVisitor())->getStructure()` passes static analysis
  * `File::getResourceId()` no longer triggers an "Undefined array key" warning for a stream not opened through vfsStream before throwing its exception
  * the warnings of `stat()` for a missing path and of `fopen()` for an illegal mode no longer contain stray spaces
  * `rename()` of a directory into its own subtree fails with an "Invalid argument" warning instead of detaching the directory; for the root directory it emptied the whole file system
  * `rename()` out of a non-writable directory triggers a "Permission denied" warning instead of failing silently
  * a stream reports its end only after a read found no more data, so it sees data that another handle appends after it reached the end; reading moves the position only by the bytes actually read, not beyond the end of the file
  * `Directory::removeChild()` with a path such as `sub/file.php` removes only that nested child instead of the whole directory `sub`
  * `Directory::getChild()` searches a matching subdirectory once instead of twice per level, which made lookups exponentially slower with the depth of the path
  * a stream opened with mode `a` always writes to the end of the file, also after `fseek()` and when another handle has written in between; so far it overwrote existing data
  * writing behind the end of a file fills the gap with null bytes instead of placing the data directly at the end; `LargeFileContent` grows to the end of the written data
  * `rename()` no longer replaces a file with a directory, a directory with a file or a non-empty directory; it fails with a "Not a directory", "Is a directory" or "Directory not empty" warning and keeps both
  * a path is only looked up inside the root directory if its first segment is the root's name: with a root `root`, `vfs://rootdir/file` no longer resolves to `vfs://root/rootdir/file`
  * with a quota, `ftruncate()` of a non-empty file grows it by the space left instead of cutting it down to the space left, existing bytes can be overwritten when the quota is reached, and a gap created by writing behind the end counts against the quota

BC breaks:

  * `Quota`, `OpenedFile`, `DotDirectory` and `ContainerIterator` moved to the namespace `Alein\VfsStream\Internal`; like everything in it they are internal and may change without notice
  * `StreamWrapper::setQuota()` is internal, use `VfsStream::setQuota()` instead

1.0.0-alpha1 (2026-12-24)
-------------------------

### Taken over from the unreleased development of the original

  * Add inode support

BC breaks:

  * all methods of `Alein\VfsStream\Visitor\Visitor` are declared with `self` as return type
  * `StreamWrapper::setRoot()` and `StreamWrapper::getRoot()` require and return `Alein\VfsStream\Directory` instead of `Alein\VfsStream\Container`
  * `VfsStream::newFile()`, `VfsStream::newBlock()`, `Alein\VfsStream\File` and `Alein\VfsStream\BlockDevice` throw an exception if the filename contains a forward slash (`/`)

### New in this project

  * Add enums `Alein\VfsStream\ContentType`, `Alein\VfsStream\OpenMode` and `Alein\VfsStream\AccessMode`

BC breaks:

  * namespace changed from `org\bovigo\vfs` to `Alein\VfsStream`; the old namespace is gone, and so is `bovigo\vfs` from the unreleased development of the original
  * classes and interfaces lost their `vfsStream` prefix:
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
  * raised minimum required PHP version to 8.5.0
  * all properties, parameters, return values and class constants carry native type declarations; subclasses have to declare compatible types
  * `File::withContent()` and `File::setContent()` throw a `TypeError` instead of an `InvalidArgumentException` when given content is neither a string nor a `Alein\VfsStream\Content\FileContent`
  * `StreamWrapper::stream_stat()`, `StreamWrapper::url_stat()` and `StreamWrapper::dir_readdir()` declare `array|false` and `string|false` as return types
  * `VfsStream::copyFromFileSystem()` throws a `Alein\VfsStream\VfsStreamException` when a file cannot be read
  * `Node::getType()` returns a `Alein\VfsStream\ContentType`; the constants `Node::TYPE_FILE`, `Node::TYPE_DIR` and `Node::TYPE_BLOCK` are replaced by its cases
  * removed the mode constants of `StreamWrapper` (`READ`, `TRUNCATE`, `APPEND`, `WRITE`, `WRITE_NEW`, `READONLY`, `WRITEONLY`, `ALL`) in favour of `OpenMode` and `AccessMode`
  * removed the protected members of `StreamWrapper`; its logic moved to internal classes
  * removed the protected property `StructureVisitor::$current`
  * removed the protected property `BaseNode::$type`; `File`, `BlockDevice` and `Directory` implement `getType()`, other subclasses of `BaseNode` have to implement it themselves
  * `Quota`, `DotDirectory`, `BlockDevice`, `ErroneousFile`, `ContainerIterator` and `Content\LargeFileContent` are final
  * `File::getResourceId()` throws a `Alein\VfsStream\VfsStreamException` for a resource not opened through vfsStream
  * `ContainerIterator::current()` and `ContainerIterator::key()` throw an `OutOfBoundsException` behind the last child instead of returning `null`
  * `BlockDevice` accepts `0` as name
  * methods whose names did not say what they do were renamed:
    - `lastModified()`, `lastAccessed()`, `lastAttributeModified()` => `setLastModified()`, `setLastAccessed()`, `setLastAttributeModified()`
    - `File::withContent()` => `File::setContent()`, which was its alias before
    - `Node::appliesTo()` => `Node::matchesPath()`
    - `VfsStream::useDotfiles()` => `VfsStream::dotfilesEnabled()`
    - `Directory::sizeSummarized()` => `Directory::totalSize()`
    - `File::getContent()` => `File::content()`, `File::getContentObject()` => `File::fileContent()`
    - the current position is `position()` everywhere: `FileContent::bytesRead()`, `File::getBytesRead()` and `OpenedFile::getBytesRead()` were renamed
    - `Node::getUser()` => `Node::getOwner()`, `Node::isOwnedByUser()` => `Node::isOwnedBy()`
    - `OpenedFile::getBaseFile()` => `OpenedFile::file()`
  * the protected methods `Directory::updateModifications()`, `Directory::getRealChildName()` and `Directory::getChildName()` are replaced by `touchModificationTimes()` and `relativePath()`
  * parameters were renamed, which matters for named arguments: nodes are `$node` instead of `$content`, directories `$directory` instead of `$dir`, lock holders `$owner` instead of `$resource`, and the sizes of `LargeFileContent::withKilobytes()` and its siblings `$kilobytes`, `$megabytes`, `$gigabytes`
