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
use bovigo\callmap\NewInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\assertEmptyArray;
use function bovigo\assert\assertFalse;
use function bovigo\assert\assertNull;
use function bovigo\assert\assertThat;
use function bovigo\assert\assertTrue;
use function bovigo\assert\expect;
use function bovigo\assert\predicate\equals;
use function bovigo\assert\predicate\isInstanceOf;
use function bovigo\assert\predicate\isOfSize;
use function bovigo\assert\predicate\isSameAs;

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
        expect(static function (): void {
            new Directory('foo/bar');
        })
            ->throws(VfsStreamException::class);
    }

    #[Test]
    public function isOfTypeDir(): void
    {
        assertThat($this->dir->getType(), equals(ContentType::Directory));
    }

    #[Test]
    public function appliesForSelf(): void
    {
        assertTrue($this->dir->appliesTo('foo'));
    }

    #[Test]
    public function appliesForSubDirectories(): void
    {
        assertTrue($this->dir->appliesTo('foo/bar'));
    }

    #[Test]
    public function doesNotApplyForOtherNames(): void
    {
        assertFalse($this->dir->appliesTo('bar'));
    }

    #[Test]
    public function hasGivenName(): void
    {
        assertThat($this->dir->getName(), equals('foo'));
    }

    #[Test]
    public function canBeRenamed(): void
    {
        $this->dir->rename('bar');
        assertThat($this->dir->getName(), equals('bar'));
        assertFalse($this->dir->appliesTo('foo'));
        assertFalse($this->dir->appliesTo('foo/bar'));
        assertTrue($this->dir->appliesTo('bar'));
    }

    #[Test]
    public function renameToInvalidNameThrowsVfsStreamException(): void
    {
        expect(function (): void {
            $this->dir->rename('foo/baz');
        })
            ->throws(VfsStreamException::class);
    }

    #[Test]
    public function hasNoChildrenByDefault(): void
    {
        assertFalse($this->dir->hasChildren());
    }

    #[Test]
    public function hasChildrenReturnsTrueIfAtLeastOneChildPresent(): void
    {
        $content = NewInstance::of(Node::class)->returns([
            'appliesTo' => false,
            'getName' => 'baz',
        ]);
        $this->dir->addChild($content);
        assertTrue($this->dir->hasChildren());
    }

    #[Test]
    public function hasChildReturnsFalseForNonExistingChild(): void
    {
        assertFalse($this->dir->hasChild('bar'));
    }

    #[Test]
    public function getChildReturnsNullForNonExistingChild(): void
    {
        assertNull($this->dir->getChild('bar'));
    }

    #[Test]
    public function removeChildReturnsFalseForNonExistingChild(): void
    {
        assertFalse($this->dir->removeChild('bar'));
    }

    private function createChild(): Node
    {
        return NewInstance::of(Node::class)->returns([
            'getType' => ContentType::File,
            'appliesTo' => static function ($name) {
                return $name === 'bar';
            },
            'getName' => 'bar',
            'size' => 5,
        ]);
    }

    #[Test]
    public function hasChildAfterItHasBeenAdded(): void
    {
        $this->dir->addChild($this->createChild());
        assertTrue($this->dir->hasChild('bar'));
    }

    #[Test]
    public function returnsAddedInstance(): void
    {
        $content = $this->createChild();
        $this->dir->addChild($content);
        assertThat($this->dir->getChild('bar'), isSameAs($content));
    }

    #[Test]
    public function returnsListOfAll(): void
    {
        $content = $this->createChild();
        $this->dir->addChild($content);
        assertThat($this->dir->getChildren(), equals([$content]));
    }

    #[Test]
    public function sizeOfDirectoryIs0(): void
    {
        assertThat($this->dir->size(), equals(0));
    }

    #[Test]
    public function sizeOfDirectoryIsAlways0(): void
    {
        $this->dir->addChild($this->createChild());
        assertThat($this->dir->size(), equals(0));
    }

    #[Test]
    public function summarizedSizeIs0WhenNoChildrenAdded(): void
    {
        assertThat($this->dir->sizeSummarized(), equals(0));
    }

    #[Test]
    public function summarizedSizeContainsSizeOfChildren(): void
    {
        $this->dir->addChild($this->createChild());
        assertThat($this->dir->sizeSummarized(), equals(5));
    }

    #[Test]
    public function summarizedSizeContainsSizeOfChildrenIncludingSubdirectories(): void
    {
        $subdir = VfsStream::newDirectory('subdir');
        $subdir->addChild($this->createChild());
        $this->dir->addChild($subdir);
        assertThat($this->dir->sizeSummarized(), equals(5));
    }

    #[Test]
    public function childCanBeRemoved(): void
    {
        $this->dir->addChild($this->createChild());
        assertTrue($this->dir->removeChild('bar'));
        assertEmptyArray($this->dir->getChildren());
    }

    #[Test]
    #[Group('regression')]
    public function addChildReplacesChildWithSameName(): void
    {
        $content2 = $this->createChild();
        $this->dir->addChild($this->createChild());
        $this->dir->addChild($content2);
        assertThat($this->dir->getChild('bar'), isSameAs($content2));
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

        assertTrue($this->dir->hasChild('subdir1'), 'Level 1 path with separator exists');
        assertTrue($this->dir->hasChild('subdir1/subdir2'), 'Level 2 path with separator exists');
        assertTrue($this->dir->hasChild('subdir1/subdir2/bar'), 'Level 3 path with separator exists');
        assertFalse($this->dir->hasChild('subdir1.subdir2'), 'Path with period does not exist');
        assertFalse($this->dir->hasChild('subdir1.subdir2/bar'), 'Nested path with period does not exist');
    }

    #[Test]
    #[Group('permissions')]
    public function defaultPermissions(): void
    {
        assertThat($this->dir->getPermissions(), equals(0777));
    }

    #[Test]
    #[Group('permissions')]
    public function permissionsCanBeChanged(): void
    {
        assertThat($this->dir->chmod(0755)->getPermissions(), equals(0755));
    }

    #[Test]
    #[Group('permissions')]
    public function permissionsCanBeSetOnCreation(): void
    {
        assertThat(VfsStream::newDirectory('foo', 0755)->getPermissions(), equals(0755));
    }

    #[Test]
    #[Group('permissions')]
    public function currentUserIsDefaultOwner(): void
    {
        assertThat($this->dir->getUser(), equals(VfsStream::getCurrentUser()));
        assertTrue($this->dir->isOwnedByUser(VfsStream::getCurrentUser()));
    }

    #[Test]
    #[Group('permissions')]
    public function ownerCanBeChanged(): void
    {
        $this->dir->chown(VfsStream::OWNER_USER_1);
        assertThat($this->dir->getUser(), equals(VfsStream::OWNER_USER_1));
        assertTrue($this->dir->isOwnedByUser(VfsStream::OWNER_USER_1));
    }

    #[Test]
    #[Group('permissions')]
    public function currentGroupIsDefaultGroup(): void
    {
        assertThat($this->dir->getGroup(), equals(VfsStream::getCurrentGroup()));
        assertTrue($this->dir->isOwnedByGroup(VfsStream::getCurrentGroup()));
    }

    #[Test]
    #[Group('permissions')]
    public function groupCanBeChanged(): void
    {
        $this->dir->chgrp(VfsStream::GROUP_USER_1);
        assertThat($this->dir->getGroup(), equals(VfsStream::GROUP_USER_1));
        assertTrue($this->dir->isOwnedByGroup(VfsStream::GROUP_USER_1));
    }

    #[Test]
    public function directoryCreatedFromNestedPathContainsAddedSubdirectories(): void
    {
        assertThat($this->createLogDirectories()->getChild('var/log/app')->getChildren(), isOfSize(3));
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

        assertTrue($app->hasChild($name));
        assertThat($app->getChild($name), isInstanceOf(Directory::class));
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
