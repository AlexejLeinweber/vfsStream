<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\VfsStream;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function clearstatcache;
use function file_put_contents;
use function fopen;
use function fstat;
use function uniqid;
use function unlink;

use const E_USER_WARNING;

#[Group('unlink')]
class UnlinkTestCase extends TestCase
{
    use CapturesErrors;

    #[Test]
    public function canUnlinkNonWritableFileFromWritableDirectory(): void
    {
        $structure = ['test_directory' => ['test.file' => '']];
        $root = VfsStream::setup('root', null, $structure);
        $root->getChild('test_directory')->chmod(0777);
        $root->getChild('test_directory')->getChild('test.file')->chmod(0444);
        self::assertTrue(@unlink(VfsStream::url('root/test_directory/test.file')));
    }

    #[Test]
    public function canNotUnlinkWritableFileFromNonWritableDirectory(): void
    {
        $structure = ['test_directory' => ['test.file' => '']];
        $root = VfsStream::setup('root', null, $structure);
        $root->getChild('test_directory')->chmod(0555);
        $root->getChild('test_directory')->getChild('test.file')->chmod(0777);
        self::assertErrorTriggered(
            static function (): void {
                self::assertFalse(unlink(VfsStream::url('root/test_directory/test.file')));
            },
            E_USER_WARNING,
            'unlink(vfs://root/test_directory/test.file): Permission denied',
        );
        self::assertTrue($root->getChild('test_directory')->hasChild('test.file'));
    }

    #[Test]
    public function unlinkNonExistingFileTriggersError(): void
    {
        VfsStream::setup();
        self::assertErrorTriggered(
            static function (): void {
                self::assertFalse(unlink('vfs://root/foo.txt'));
            },
            null,
            'unlink(vfs://root/foo.txt): No such file or directory',
        );
    }

    #[Test]
    public function unlinkMaintainsInode(): void
    {
        $root = VfsStream::setup('root');
        $path = $root->url() . '/test';
        file_put_contents($path, uniqid());

        $handle = fopen($path, 'r');
        $before = fstat($handle);

        unlink($path);

        // Prove that we're not getting cached stats
        clearstatcache();

        $after = fstat($handle);

        self::assertSame($before, $after);
    }
}
