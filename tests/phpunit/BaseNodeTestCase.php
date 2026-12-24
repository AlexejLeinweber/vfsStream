<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\BaseNode;
use Alein\VfsStream\ContentType;
use Alein\VfsStream\Node;
use Alein\VfsStream\VfsStream;
use Alein\VfsStream\VfsStreamException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class BaseNodeTestCase extends TestCase
{
    private const int OTHER = -1;

    private function createContent(int $permissions): Node
    {
        return self::createNode('foo', $permissions);
    }

    #[Test]
    public function invalidCharacterInNameThrowsException(): void
    {
        $this->expectException(VfsStreamException::class);

        self::createNode('foo/bar');
    }

    #[Test]
    #[Group('permissions')]
    public function noPermissionsForEveryone(): void
    {
        $content = $this->createContent(0000);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function executePermissionsForUser(): void
    {
        $content = $this->createContent(0100);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertTrue($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function executePermissionsForGroup(): void
    {
        $content = $this->createContent(0010);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function executePermissionsForOther(): void
    {
        $content = $this->createContent(0001);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function writePermissionsForUser(): void
    {
        $content = $this->createContent(0200);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertTrue($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function writePermissionsForGroup(): void
    {
        $content = $this->createContent(0020);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function writePermissionsForOther(): void
    {
        $content = $this->createContent(0002);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function executeAndWritePermissionsForUser(): void
    {
        $content = $this->createContent(0300);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertTrue($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertTrue($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function executeAndWritePermissionsForGroup(): void
    {
        $content = $this->createContent(0030);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function executeAndWritePermissionsForOther(): void
    {
        $content = $this->createContent(0003);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function readPermissionsForUser(): void
    {
        $content = $this->createContent(0400);
        self::assertTrue($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function readPermissionsForGroup(): void
    {
        $content = $this->createContent(0040);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function readPermissionsForOther(): void
    {
        $content = $this->createContent(0004);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function readAndExecutePermissionsForUser(): void
    {
        $content = $this->createContent(0500);
        self::assertTrue($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertTrue($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function readAndExecutePermissionsForGroup(): void
    {
        $content = $this->createContent(0050);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function readAndExecutePermissionsForOther(): void
    {
        $content = $this->createContent(0005);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function readAndWritePermissionsForUser(): void
    {
        $content = $this->createContent(0600);
        self::assertTrue($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertTrue($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function readAndWritePermissionsForGroup(): void
    {
        $content = $this->createContent(0060);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function readAndWritePermissionsForOther(): void
    {
        $content = $this->createContent(0006);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function allPermissionsForUser(): void
    {
        $content = $this->createContent(0700);
        self::assertTrue($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertTrue($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertTrue($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function allPermissionsForGroup(): void
    {
        $content = $this->createContent(0070);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertTrue($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertFalse($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function allPermissionsForOther(): void
    {
        $content = $this->createContent(0007);
        self::assertFalse($content->isReadable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isReadable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isReadable(self::OTHER, self::OTHER));

        self::assertFalse($content->isWritable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isWritable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isWritable(self::OTHER, self::OTHER));

        self::assertFalse($content->isExecutable(
            VfsStream::getCurrentUser(),
            VfsStream::getCurrentGroup(),
        ));
        self::assertFalse($content->isExecutable(self::OTHER, VfsStream::getCurrentGroup()));
        self::assertTrue($content->isExecutable(self::OTHER, self::OTHER));
    }

    #[Test]
    #[Group('permissions')]
    public function canBeRenamed(): void
    {
        $content = $this->createContent(0600);
        $content->rename('bar');
        self::assertSame('bar', $content->getName());
        self::assertFalse($content->matchesPath('foo'));
        self::assertFalse($content->matchesPath('foo/bar'));
        self::assertTrue($content->matchesPath('bar'));
    }

    #[Test]
    public function renameToInvalidNameThrowsException(): void
    {
        $content = $this->createContent(0600);
        $this->expectException(VfsStreamException::class);

        $content->rename('foo/baz');
    }

    private static function createNode(string $name, int|null $permissions = null): BaseNode
    {
        return new class ($name, $permissions) extends BaseNode {
            public function getType(): ContentType
            {
                return ContentType::File;
            }

            public function size(): int
            {
                return 0;
            }

            protected function getDefaultPermissions(): int
            {
                return 0777;
            }
        };
    }
}
