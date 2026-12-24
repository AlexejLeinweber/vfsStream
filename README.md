# vfsStream

vfsStream is a stream wrapper for a virtual file system that may be helpful in unit tests to mock the real file system. It can be used with any unit test framework, like PHPUnit or SimpleTest.

This repository is an independently maintained continuation of [bovigo/vfsStream](https://github.com/bovigo/vfsStream). It requires PHP 8.5 or later and lives in the namespace `Alein\VfsStream`; the changes compared to the original are listed in the [changelog](CHANGELOG.md).

### Credits

vfsStream was created by [Frank Kleine](http://frankkleine.de/) and developed by the contributors of [bovigo/vfsStream](https://github.com/bovigo/vfsStream/graphs/contributors). This repository builds on their work and is not affiliated with or endorsed by them.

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

### License

vfsStream is released under the BSD 3-Clause License, see [LICENSE](LICENSE). The original copyright notice of Frank Kleine is retained.
