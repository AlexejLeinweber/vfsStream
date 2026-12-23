Changelog
=========

This project continues [bovigo/vfsStream](https://github.com/bovigo/vfsStream) from its unreleased development state after version 1.6.11. The changes below are relative to 1.6.11, the last release of the original; for earlier versions see the [changelog of the original](https://github.com/bovigo/vfsStream/blob/master/CHANGELOG.md).

2.0.0 (unreleased)
------------------

### Taken over from the unreleased development of the original

  * Add inode support
  * Namespace changed from `org\bovigo\vfs` to `bovigo\vfs`
    - The old namespace still works, but has been deprecated. It will be removed in version 3.

BC breaks:

  * all methods of `bovigo\vfs\visitor\vfsStreamVisitor` are declared with `self` as return type
  * `vfsStreamWrapper::setRoot()` and `vfsStreamWrapper::getRoot()` require and return `bovigo\vfs\vfsStreamDirectory` instead of `bovigo\vfs\vfsStreamContainer`
  * `vfsStream::newFile()`, `vfsStream::newBlock()`, `bovigo\vfs\vfsStreamFile` and `bovigo\vfs\vfsStreamBlock` throw an exception if the filename contains a forward slash (`/`)

### New in this project

  * Add enums `bovigo\vfs\ContentType`, `bovigo\vfs\OpenMode` and `bovigo\vfs\AccessMode`
  * Deprecated `vfsStreamContent::TYPE_*` in favour of `ContentType` and the mode constants of `vfsStreamWrapper` in favour of `OpenMode` and `AccessMode`

BC breaks:

  * raised minimum required PHP version to 8.5.0
  * all properties, parameters, return values and class constants carry native type declarations; subclasses have to declare compatible types
  * `vfsStreamFile::withContent()` and `vfsStreamFile::setContent()` throw a `TypeError` instead of an `InvalidArgumentException` when given content is neither a string nor a `bovigo\vfs\content\FileContent`
  * `vfsStreamWrapper::stream_stat()`, `vfsStreamWrapper::url_stat()` and `vfsStreamWrapper::dir_readdir()` declare `array|false` and `string|false` as return types
  * `vfsStream::copyFromFileSystem()` throws a `bovigo\vfs\vfsStreamException` when a file cannot be read
  * `vfsStreamContent::getType()` returns a `bovigo\vfs\ContentType`; the deprecated `vfsStreamContent::TYPE_*` constants hold its cases, so comparisons keep working, but arithmetic needs `->value`
  * removed the protected members of `vfsStreamWrapper`; its logic moved to internal classes
  * removed the protected property `vfsStreamStructureVisitor::$current`
  * `Quota`, `DotDirectory`, `vfsStreamBlock`, `vfsStreamErroneousFile`, `vfsStreamContainerIterator` and `content\LargeFileContent` are final
  * `vfsStreamFile::getResourceId()` throws a `bovigo\vfs\vfsStreamException` for a resource not opened through vfsStream
