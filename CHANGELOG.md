Changelog
=========

This project continues [bovigo/vfsStream](https://github.com/bovigo/vfsStream) from its unreleased development state after version 1.6.11. The changes below are relative to 1.6.11, the last release of the original; for earlier versions see the [changelog of the original](https://github.com/bovigo/vfsStream/blob/master/CHANGELOG.md).

2.0.0 (unreleased)
------------------

### Taken over from the unreleased development of the original

  * Add inode support

BC breaks:

  * all methods of `Alein\VfsStream\Visitor\vfsStreamVisitor` are declared with `self` as return type
  * `vfsStreamWrapper::setRoot()` and `vfsStreamWrapper::getRoot()` require and return `Alein\VfsStream\vfsStreamDirectory` instead of `Alein\VfsStream\vfsStreamContainer`
  * `vfsStream::newFile()`, `vfsStream::newBlock()`, `Alein\VfsStream\vfsStreamFile` and `Alein\VfsStream\vfsStreamBlock` throw an exception if the filename contains a forward slash (`/`)

### New in this project

  * Add enums `Alein\VfsStream\ContentType`, `Alein\VfsStream\OpenMode` and `Alein\VfsStream\AccessMode`
  * Deprecated `vfsStreamContent::TYPE_*` in favour of `ContentType` and the mode constants of `vfsStreamWrapper` in favour of `OpenMode` and `AccessMode`

BC breaks:

  * namespace changed from `org\bovigo\vfs` to `Alein\VfsStream`; the old namespace is gone, and so is `bovigo\vfs` from the unreleased development of the original
  * raised minimum required PHP version to 8.5.0
  * all properties, parameters, return values and class constants carry native type declarations; subclasses have to declare compatible types
  * `vfsStreamFile::withContent()` and `vfsStreamFile::setContent()` throw a `TypeError` instead of an `InvalidArgumentException` when given content is neither a string nor a `Alein\VfsStream\Content\FileContent`
  * `vfsStreamWrapper::stream_stat()`, `vfsStreamWrapper::url_stat()` and `vfsStreamWrapper::dir_readdir()` declare `array|false` and `string|false` as return types
  * `vfsStream::copyFromFileSystem()` throws a `Alein\VfsStream\vfsStreamException` when a file cannot be read
  * `vfsStreamContent::getType()` returns a `Alein\VfsStream\ContentType`; the deprecated `vfsStreamContent::TYPE_*` constants hold its cases, so comparisons keep working, but arithmetic needs `->value`
  * removed the protected members of `vfsStreamWrapper`; its logic moved to internal classes
  * removed the protected property `vfsStreamStructureVisitor::$current`
  * `Quota`, `DotDirectory`, `vfsStreamBlock`, `vfsStreamErroneousFile`, `vfsStreamContainerIterator` and `Content\LargeFileContent` are final
  * `vfsStreamFile::getResourceId()` throws a `Alein\VfsStream\vfsStreamException` for a resource not opened through vfsStream
