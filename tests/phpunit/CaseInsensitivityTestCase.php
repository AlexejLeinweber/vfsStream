<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\Directory;
use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function mkdir;
use function rename;
use function scandir;
use function unlink;

use const E_USER_WARNING;
use const SCANDIR_SORT_NONE;

class CaseInsensitivityTestCase extends TestCase
{
    use CapturesErrors;

    private Directory $root;

    protected function setUp(): void
    {
        $this->root = VfsStream::setup('root', null, [
            'readme.md' => 'content',
            'dir' => ['file.txt' => 'nested'],
        ]);
    }

    protected function tearDown(): void
    {
        VfsStream::reset();
    }

    #[Test]
    public function isCaseSensitiveByDefault(): void
    {
        self::assertTrue(VfsStream::isCaseSensitive());
        self::assertFalse(file_exists($this->root->url() . '/README.md'));
    }

    #[Test]
    public function findsPathsInAnyCase(): void
    {
        VfsStream::setCaseSensitive(false);

        self::assertSame(
            ['content', 'nested', true],
            [
                file_get_contents($this->root->url() . '/README.md'),
                file_get_contents('vfs://ROOT/Dir/FILE.txt'),
                $this->root->hasChild('DIR/File.TXT'),
            ],
        );
    }

    #[Test]
    public function keepsNamesAsCreated(): void
    {
        VfsStream::setCaseSensitive(false);

        file_put_contents($this->root->url() . '/README.md', 'changed');

        self::assertSame(
            [['.', '..', 'readme.md', 'dir'], 'changed'],
            [scandir($this->root->url(), SCANDIR_SORT_NONE), file_get_contents($this->root->url() . '/readme.md')],
        );
    }

    #[Test]
    public function mkdirFailsForNameInOtherCase(): void
    {
        VfsStream::setCaseSensitive(false);

        $this->assertErrorTriggered(
            fn (): bool => mkdir($this->root->url() . '/DIR'),
            E_USER_WARNING,
            'mkdir(): Path vfs://root/DIR exists',
        );
    }

    #[Test]
    public function renameChangesCaseOfName(): void
    {
        VfsStream::setCaseSensitive(false);

        rename($this->root->url() . '/readme.md', $this->root->url() . '/README.md');
        rename($this->root->url() . '/dir', $this->root->url() . '/Dir');

        self::assertSame(
            ['.', '..', 'README.md', 'Dir'],
            scandir($this->root->url(), SCANDIR_SORT_NONE),
        );
        self::assertSame('nested', file_get_contents($this->root->url() . '/Dir/file.txt'));
    }

    #[Test]
    public function renameIntoOwnSubtreeInOtherCaseFails(): void
    {
        VfsStream::setCaseSensitive(false);

        $this->assertErrorTriggered(
            fn (): bool => rename($this->root->url() . '/dir', $this->root->url() . '/DIR/sub'),
            E_USER_WARNING,
            'Invalid argument',
        );
    }

    #[Test]
    public function unlinkRemovesFileNamedInOtherCase(): void
    {
        VfsStream::setCaseSensitive(false);

        unlink($this->root->url() . '/README.MD');

        self::assertFalse($this->root->hasChild('readme.md'));
    }

    #[Test]
    public function structureReplacesEntryNamedInOtherCase(): void
    {
        VfsStream::setCaseSensitive(false);

        VfsStream::create(['README.md' => 'replaced']);

        self::assertSame(
            [['dir', 'README.md'], 'replaced'],
            [
                array_map(static fn ($child): string => $child->getName(), $this->root->getChildren()),
                file_get_contents($this->root->url() . '/readme.md'),
            ],
        );
    }

    #[Test]
    public function structureReplacesAnyEntryNamedInOtherCase(): void
    {
        VfsStream::setCaseSensitive(false);

        VfsStream::create(['DIR' => []]);

        self::assertSame(
            ['readme.md', 'DIR'],
            array_map(static fn ($child): string => $child->getName(), $this->root->getChildren()),
        );
    }

    #[Test]
    public function setCaseSensitiveRestoresExactMatching(): void
    {
        VfsStream::setCaseSensitive(false);

        VfsStream::setCaseSensitive(true);

        self::assertFalse(file_exists($this->root->url() . '/README.md'));
    }

    #[Test]
    public function resetRestoresCaseSensitivity(): void
    {
        VfsStream::setCaseSensitive(false);

        VfsStream::reset();

        self::assertTrue(VfsStream::isCaseSensitive());
    }
}
