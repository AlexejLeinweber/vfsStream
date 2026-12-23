<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\vfsStream;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\expect;
use function fopen;
use function stream_select;

use const E_WARNING;

/**
 * Test for Alein\VfsStream\vfsStreamWrapper.
 *
 * @since  0.9.0
 * @group  issue_3
 */
#[Group('issue_3')]
class vfsStreamWrapperStreamSelectTestCase extends TestCase
{
    /** @test */
    #[Test]
    public function selectStreamDoesNotWork(): void
    {
        $root = vfsStream::setup();
        $file = vfsStream::newFile('foo.txt')->at($root)->withContent('testContent');
        $read = [fopen(vfsStream::url('root/foo.txt'), 'rb')];
        $write = [];
        $except = [];
        expect(static function () use ($read, $write, $except): void {
            stream_select($read, $write, $except, 1);
        })->triggers(E_WARNING)
            ->withMessage('stream_select(): Cannot represent a stream of type user-space as a select()able descriptor');
    }
}
