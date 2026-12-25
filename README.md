# vfsStream

vfsStream is a stream wrapper for a virtual file system that may be helpful in unit tests to mock the real file system. It can be used with any unit test framework, like PHPUnit.

This repository is an independently maintained continuation of [bovigo/vfsStream](https://github.com/bovigo/vfsStream). It requires PHP 8.5 or later and lives in the namespace `Alein\VfsStream`; the changes compared to the original are listed in the [changelog](CHANGELOG.md).

### Credits

vfsStream was created by [Frank Kleine](https://frankkleine.de/) and developed by the contributors of [bovigo/vfsStream](https://github.com/bovigo/vfsStream/graphs/contributors). This repository builds on their work and is not affiliated with or endorsed by them.

### Installation

The package is not on Packagist. Add the repository to the `composer.json` of your project:

```json
"repositories": [
    {
        "type": "vcs",
        "url": "https://github.com/AlexejLeinweber/vfsStream"
    }
]
```

Then require it as a development dependency. Only pre-releases exist so far, so the constraint has to allow alpha versions:

```sh
composer require --dev alein/vfsstream:^1.0@alpha
```

vfsStream requires PHP 8.5 or later and works with any test framework. Its PHPUnit integration in `Alein\VfsStream\PHPUnit`, the structure assertions and the reset extension, is tested with PHPUnit 13.5 and later.

The repository is private: Composer needs a GitHub token with access to it, see [Composer's authentication docs](https://getcomposer.org/doc/articles/authentication-for-private-packages.md#github-oauth).

### Usage

`VfsStream::setup()` registers the `vfs://` stream wrapper and creates a root directory. The code under test gets a `vfs://` URL and uses the usual file functions, so nothing touches the real file system:

```php
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\TestCase;

final class ExampleTest extends TestCase
{
    public function testDirectoryIsCreated(): void
    {
        $root = VfsStream::setup('exampleDir');

        mkdir(VfsStream::url('exampleDir/id'));

        self::assertTrue($root->hasChild('id'));
    }
}
```

More examples, such as simulating failures or checking file permissions, are in [examples](examples).

#### Simulating errors

`VfsStream::newErroneousFile()` and `VfsStream::newErroneousDirectory()` create nodes that trigger a warning with the given message and fail on the given actions, for example to test how code handles a directory it can not write to:

```php
VfsStream::newErroneousDirectory('cache', ['create' => 'No space left on device'])->at($root);

self::assertFalse(@file_put_contents(VfsStream::url('root/cache/entry'), 'data'));
```

A file fails on `open`, `read`, `write`, `truncate`, `tell`, `seek`, `stat`, `eof` and `lock`. A directory fails on `open` (`opendir()`, `scandir()`), `read` (`readdir()`), `create` (a new entry by `mkdir()`, `fopen()`, `touch()` or `rename()`) and `remove` (an entry by `unlink()`, `rmdir()` or `rename()`). Changes through the API, such as `addChild()`, always succeed.

#### Asserting a structure

`HasStructure` compares all entries below a directory with an array in the format of `VfsStream::setup()`. The order of entries does not matter, and a difference is shown as a diff. The trait `StructureAssertions` adds `assertDirectoryHasStructure()` to a test case:

```php
use Alein\VfsStream\PHPUnit\StructureAssertions;

final class ScaffoldTest extends TestCase
{
    use StructureAssertions;

    public function testProjectIsCreated(): void
    {
        $root = VfsStream::setup();

        (new Scaffold('demo'))->createIn(VfsStream::url('root'));

        self::assertDirectoryHasStructure(['demo' => ['README.md' => "# demo\n", 'src' => []]], $root);
    }
}
```

#### Exporting to the real file system

To inspect what the code under test created, for example with `diff -r` or an image viewer, `VfsStream::copyToFileSystem()` writes the entries below the root directory, or below a given directory, to the real file system:

```php
VfsStream::copyToFileSystem('/tmp/vfs-export');
```

The target is created if it does not exist; an existing target has to be an empty directory. Permissions and modification and access times are copied, but files stay readable and directories accessible for their owner. Files above the maximum size of 1 MiB, adjustable by the third argument, get their size but no content, block devices are written as files. `VfsStream::copyFromFileSystem()` reads an export back.

#### Resetting global state

Umask, quota, dotfile setting and current user are global and survive the test that set them. `VfsStream::reset()` restores all of them and removes the root directory. To reset after every test, register the PHPUnit extension in `phpunit.xml`:

```xml
<extensions>
    <bootstrap class="Alein\VfsStream\PHPUnit\ResetExtension"/>
</extensions>
```

### Known limitations

Some functions of PHP do not support stream wrappers at all and therefore fail for `vfs://` URLs:

* `chdir()`, `realpath()`, `SplFileInfo::getRealPath()`, `tempnam()`, `disk_free_space()`
* `link()`, `symlink()`, `readlink()`, `linkinfo()`
* `glob()` and `GlobIterator`
* `fsync()`, `fdatasync()` and `stream_select()`
* `ZipArchive`, which can not write its temporary file to a `vfs://` URL

Others work only partly:

* `file_put_contents()` with `LOCK_EX` is rejected by PHP for any URL but `file://`; with `FILE_APPEND | LOCK_EX` it works.
* `stream_resolve_include_path()` resolves a `vfs://` URL only relative to the include path, not as an absolute URL.
* `error_log()` ignores a `vfs://` URL set as ini value `error_log`; `error_log($message, 3, $url)` works.
* `is_readable()`, `is_writable()` and `is_executable()` are evaluated by PHP against the user of the PHP process, so they ignore `VfsStream::setCurrentUser()` and `VfsStream::setCurrentGroup()`.
* `VfsStream::setup()` resets the file system: an object that opens a `vfs://` URL in its destructor fails if it is destroyed after the next test has set up its file system. Destroy such objects in the test or in `tearDown()`.

### License

vfsStream is released under the BSD 3-Clause License, see [LICENSE](LICENSE). The original copyright notice of Frank Kleine is retained.
