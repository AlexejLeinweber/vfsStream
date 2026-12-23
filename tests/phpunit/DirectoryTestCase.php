<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\ContentType;
use Alein\VfsStream\Directory;
use Alein\VfsStream\Node;
use Alein\VfsStream\VfsStream;
use Alein\VfsStream\VfsStreamException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Test for Alein\VfsStream\Directory.
 */
class DirectoryTestCase extends TestCase
{
    /**
     * instance to test
     */
    protected Directory $dir;

    /**
     * set up test environment
     */
    protected function setUp(): void
    {
        $this->dir = VfsStream::newDirectory('foo');
    }

    #[Test]
    public function invalidCharacterInNameThrowsException(): void
    {
        $this->expectException(VfsStreamException::class);

        new Directory('foo/bar');
    }

    #[Test]
    public function isOfTypeDir(): void
    {
        self::assertSame(ContentType::Directory, $this->dir->getType());
    }

    #[Test]
    public function appliesForSelf(): void
    {
        self::assertTrue($this->dir->appliesTo('foo'));
    }

    #[Test]
    public function appliesForSubDirectories(): void
    {
        self::assertTrue($this->dir->appliesTo('foo/bar'));
    }

    #[Test]
    public function doesNotApplyForOtherNames(): void
    {
        self::assertFalse($this->dir->appliesTo('bar'));
    }

    #[Test]
    public function hasGivenName(): void
    {
        self::assertSame('foo', $this->dir->getName());
    }

    #[Test]
    public function canBeRenamed(): void
    {
        $this->dir->rename('bar');
        self::assertSame('bar', $this->dir->getName());
        self::assertFalse($this->dir->appliesTo('foo'));
        self::assertFalse($this->dir->appliesTo('foo/bar'));
        self::assertTrue($this->dir->appliesTo('bar'));
    }

    #[Test]
    public function renameToInvalidNameThrowsVfsStreamException(): void
    {
        $this->expectException(VfsStreamException::class);

        $this->dir->rename('foo/baz');
    }

    #[Test]
    public function hasNoChildrenByDefault(): void
    {
        self::assertFalse($this->dir->hasChildren());
    }

    #[Test]
    public function hasChildrenReturnsTrueIfAtLeastOneChildPresent(): void
    {
        $content = self::createStub(Node::class);
        $content->method('appliesTo')->willReturn(false);
        $content->method('getName')->willReturn('baz');
        $this->dir->addChild($content);
        self::assertTrue($this->dir->hasChildren());
    }

    #[Test]
    public function hasChildReturnsFalseForNonExistingChild(): void
    {
        self::assertFalse($this->dir->hasChild('bar'));
    }

    #[Test]
    public function getChildReturnsNullForNonExistingChild(): void
    {
        self::assertNull($this->dir->getChild('bar'));
    }

    #[Test]
    public function removeChildReturnsFalseForNonExistingChild(): void
    {
        self::assertFalse($this->dir->removeChild('bar'));
    }

    private function createChild(): Node
    {
        $child = self::createStub(Node::class);
        $child->method('getType')->willReturn(ContentType::File);
        $child->method('appliesTo')->willReturnCallback(static fn (string $name): bool => $name === 'bar');
        $child->method('getName')->willReturn('bar');
        $child->method('size')->willReturn(5);

        return $child;
    }

    #[Test]
    public function hasChildAfterItHasBeenAdded(): void
    {
        $this->dir->addChild($this->createChild());
        self::assertTrue($this->dir->hasChild('bar'));
    }

    #[Test]
    public function returnsAddedInstance(): void
    {
        $content = $this->createChild();
        $this->dir->addChild($content);
        self::assertSame($content, $this->dir->getChild('bar'));
    }

    #[Test]
    public function returnsListOfAll(): void
    {
        $content = $this->createChild();
        $this->dir->addChild($content);
        self::assertSame([$content], $this->dir->getChildren());
    }

    #[Test]
    public function sizeOfDirectoryIs0(): void
    {
        self::assertSame(0, $this->dir->size());
    }

    #[Test]
    public function sizeOfDirectoryIsAlways0(): void
    {
        $this->dir->addChild($this->createChild());
        self::assertSame(0, $this->dir->size());
    }

    #[Test]
    public function summarizedSizeIs0WhenNoChildrenAdded(): void
    {
        self::assertSame(0, $this->dir->sizeSummarized());
    }

    #[Test]
    public function summarizedSizeContainsSizeOfChildren(): void
    {
        $this->dir->addChild($this->createChild());
        self::assertSame(5, $this->dir->sizeSummarized());
    }

    #[Test]
    public function summarizedSizeContainsSizeOfChildrenIncludingSubdirectories(): void
    {
        $subdir = VfsStream::newDirectory('subdir');
        $subdir->addChild($this->createChild());
        $this->dir->addChild($subdir);
        self::assertSame(5, $this->dir->sizeSummarized());
    }

    #[Test]
    public function childCanBeRemoved(): void
    {
        $this->dir->addChild($this->createChild());
        self::assertTrue($this->dir->removeChild('bar'));
        self::assertSame([], $this->dir->getChildren());
    }

    #[Test]
    #[Group('regression')]
    public function addChildReplacesChildWithSameName(): void
    {
        $content2 = $this->createChild();
        $this->dir->addChild($this->createChild());
        $this->dir->addChild($content2);
        self::assertSame($content2, $this->dir->getChild('bar'));
    }

    /**
     * When testing for a nested path, verify that directory separators are
     * respected properly so that subdir1/subdir2 is not considered equal to
     * subdir1Xsubdir2.
     */
    #[Test]
    #[Group('regression')]
    public function nestedPathsRespectDirectorySeparator(): void
    {
        $subdir1 = VfsStream::newDirectory('subdir1');
        $this->dir->addChild($subdir1);
        $subdir2 = VfsStream::newDirectory('subdir2');
        $subdir1->addChild($subdir2);
        $subdir2->addChild($this->createChild());

        self::assertTrue($this->dir->hasChild('subdir1'), 'Level 1 path with separator exists');
        self::assertTrue($this->dir->hasChild('subdir1/subdir2'), 'Level 2 path with separator exists');
        self::assertTrue($this->dir->hasChild('subdir1/subdir2/bar'), 'Level 3 path with separator exists');
        self::assertFalse($this->dir->hasChild('subdir1.subdir2'), 'Path with period does not exist');
        self::assertFalse($this->dir->hasChild('subdir1.subdir2/bar'), 'Nested path with period does not exist');
    }

    #[Test]
    #[Group('permissions')]
    public function defaultPermissions(): void
    {
        self::assertSame(0777, $this->dir->getPermissions());
    }

    #[Test]
    #[Group('permissions')]
    public function permissionsCanBeChanged(): void
    {
        self::assertSame(0755, $this->dir->chmod(0755)->getPermissions());
    }

    #[Test]
    #[Group('permissions')]
    public function permissionsCanBeSetOnCreation(): void
    {
        self::assertSame(0755, VfsStream::newDirectory('foo', 0755)->getPermissions());
    }

    #[Test]
    #[Group('permissions')]
    public function currentUserIsDefaultOwner(): void
    {
        self::assertSame(VfsStream::getCurrentUser(), $this->dir->getUser());
        self::assertTrue($this->dir->isOwnedByUser(VfsStream::getCurrentUser()));
    }

    #[Test]
    #[Group('permissions')]
    public function ownerCanBeChanged(): void
    {
        $this->dir->chown(VfsStream::OWNER_USER_1);
        self::assertSame(VfsStream::OWNER_USER_1, $this->dir->getUser());
        self::assertTrue($this->dir->isOwnedByUser(VfsStream::OWNER_USER_1));
    }

    #[Test]
    #[Group('permissions')]
    public function currentGroupIsDefaultGroup(): void
    {
        self::assertSame(VfsStream::getCurrentGroup(), $this->dir->getGroup());
        self::assertTrue($this->dir->isOwnedByGroup(VfsStream::getCurrentGroup()));
    }

    #[Test]
    #[Group('permissions')]
    public function groupCanBeChanged(): void
    {
        $this->dir->chgrp(VfsStream::GROUP_USER_1);
        self::assertSame(VfsStream::GROUP_USER_1, $this->dir->getGroup());
        self::assertTrue($this->dir->isOwnedByGroup(VfsStream::GROUP_USER_1));
    }

    #[Test]
    public function directoryCreatedFromNestedPathContainsAddedSubdirectories(): void
    {
        self::assertCount(3, $this->createLogDirectories()->getChild('var/log/app')->getChildren());
    }

    /** @return iterable<array{string}> */
    public static function subdirectoriesOfNestedPath(): iterable
    {
        yield ['app1'];
        yield ['app2'];
        yield ['foo'];
    }

    #[Test]
    #[DataProvider('subdirectoriesOfNestedPath')]
    public function subdirectoryOfDirectoryCreatedFromNestedPathCanBeRetrieved(string $name): void
    {
        $app = $this->createLogDirectories()->getChild('var/log/app');

        self::assertTrue($app->hasChild($name));
        self::assertInstanceOf(Directory::class, $app->getChild($name));
    }

    private function createLogDirectories(): Directory
    {
        $root = VfsStream::newDirectory('/');
        $root->addChild(VfsStream::newDirectory('var/log/app'));
        $app = $root->getChild('var/log/app');
        $app->addChild(VfsStream::newDirectory('app1'));
        $app->addChild(VfsStream::newDirectory('app2'));
        $app->addChild(VfsStream::newDirectory('foo'));

        return $root;
    }
}
