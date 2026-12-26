<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Content\FileContent;
use Alein\VfsStream\Content\StringBasedFileContent;
use Alein\VfsStream\ContentType;
use Alein\VfsStream\File;
use Alein\VfsStream\VfsStream;
use Alein\VfsStream\VfsStreamException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TypeError;

use function uniqid;

class FileTestCase extends TestCase
{
    use CapturesErrors;

    protected File $file;

    protected function setUp(): void
    {
        $this->file = VfsStream::newFile('foo');
    }

    #[Test]
    public function invalidCharacterInNameThrowsException(): void
    {
        $this->expectException(VfsStreamException::class);

        new File('foo/bar');
    }

    #[Test]
    public function isOfTypeFile(): void
    {
        self::assertSame(ContentType::File, $this->file->getType());
    }

    #[Test]
    public function appliesForSelf(): void
    {
        self::assertTrue($this->file->matchesPath('foo'));
    }

    #[Test]
    public function doesNotApplyForSubDirectories(): void
    {
        self::assertFalse($this->file->matchesPath('foo/bar'));
    }

    #[Test]
    public function doesNotApplyForOtherNames(): void
    {
        self::assertFalse($this->file->matchesPath('bar'));
    }

    #[Test]
    public function hasGivenName(): void
    {
        self::assertSame('foo', $this->file->getName());
    }

    #[Test]
    public function canBeRenamed(): void
    {
        $this->file->rename('bar');
        self::assertSame('bar', $this->file->getName());
        self::assertFalse($this->file->matchesPath('foo'));
        self::assertFalse($this->file->matchesPath('foo/bar'));
        self::assertTrue($this->file->matchesPath('bar'));
    }

    #[Test]
    public function emptyNameThrowsException(): void
    {
        $this->expectException(VfsStreamException::class);
        $this->expectExceptionMessage('Name of a file can not be empty.');

        VfsStream::newFile('');
    }

    #[Test]
    public function renameToEmptyNameThrowsException(): void
    {
        $this->expectException(VfsStreamException::class);
        $this->expectExceptionMessage('Name of a file can not be empty.');

        $this->file->rename('');
    }

    #[Test]
    public function renameToInvalidNameThrowsException(): void
    {
        $this->expectException(VfsStreamException::class);

        $this->file->rename('foo/baz');
    }

    #[Test]
    public function hasNoContentByDefault(): void
    {
        self::assertSame('', $this->file->content());
    }

    #[Test]
    public function contentCanBeChanged(): void
    {
        $this->file->setContent('bar');
        self::assertSame('bar', $this->file->content());
    }

    #[Test]
    public function fileSizeIs0WhenEmpty(): void
    {
        self::assertSame(0, $this->file->size());
    }

    #[Test]
    public function fileSizeEqualsSizeOfContent(): void
    {
        $this->file->setContent('foobarbaz');
        self::assertSame(9, $this->file->size());
    }

    #[Test]
    #[Group('permissions')]
    public function defaultPermissions(): void
    {
        self::assertSame(0666, $this->file->getPermissions());
    }

    #[Test]
    #[Group('permissions')]
    public function permissionsCanBeChanged(): void
    {
        self::assertSame(0600, $this->file->chmod(0600)->getPermissions());
    }

    #[Test]
    #[Group('permissions')]
    public function permissionsCanBeSetOnCreation(): void
    {
        self::assertSame(0644, VfsStream::newFile('foo', 0644)->getPermissions());
    }

    #[Test]
    #[Group('permissions')]
    public function currentUserIsDefaultOwner(): void
    {
        self::assertSame(VfsStream::getCurrentUser(), $this->file->getOwner());
        self::assertTrue($this->file->isOwnedBy(VfsStream::getCurrentUser()));
    }

    #[Test]
    #[Group('permissions')]
    public function ownerCanBeChanged(): void
    {
        $this->file->chown(VfsStream::OWNER_USER_1);
        self::assertSame(VfsStream::OWNER_USER_1, $this->file->getOwner());
        self::assertTrue($this->file->isOwnedBy(VfsStream::OWNER_USER_1));
    }

    #[Test]
    #[Group('permissions')]
    public function currentGroupIsDefaultGroup(): void
    {
        self::assertSame(VfsStream::getCurrentGroup(), $this->file->getGroup());
        self::assertTrue($this->file->isOwnedByGroup(VfsStream::getCurrentGroup()));
    }

    #[Test]
    #[Group('permissions')]
    public function groupCanBeChanged(): void
    {
        $this->file->chgrp(VfsStream::GROUP_USER_1);
        self::assertSame(VfsStream::GROUP_USER_1, $this->file->getGroup());
        self::assertTrue($this->file->isOwnedByGroup(VfsStream::GROUP_USER_1));
    }

    #[Test]
    public function setContentAcceptsAnyFileContentInstance(): void
    {
        $fileContent = self::createStub(FileContent::class);
        $fileContent->method('content')->willReturn('foobarbaz');
        self::assertSame('foobarbaz', $this->file->setContent($fileContent)->content());
    }

    #[Test]
    public function setContentThrowsTypeErrorWhenContentIsNoStringAndNoFileContent(): void
    {
        $this->expectException(TypeError::class);

        $this->file->setContent(313);
    }

    #[Test]
    public function fileContent(): void
    {
        $content = new StringBasedFileContent(uniqid());
        $this->file->setContent($content);

        $actual = $this->file->fileContent();

        self::assertSame($actual, $content);
    }
}
