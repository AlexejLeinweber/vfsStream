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
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ValueError;

use function fopen;
use function stream_select;

use const E_WARNING;

/**
 * Test for Alein\VfsStream\StreamWrapper.
 */
class StreamWrapperStreamSelectTestCase extends TestCase
{
    use CapturesErrors;

    #[Test]
    public function selectStreamDoesNotWork(): void
    {
        $root = VfsStream::setup();
        $file = VfsStream::newFile('foo.txt')->at($root)->withContent('testContent');
        $read = [fopen(VfsStream::url('root/foo.txt'), 'rb')];
        $write = [];
        $except = [];
        $exception = null;
        self::assertErrorTriggered(
            static function () use ($read, $write, $except, &$exception): void {
                try {
                    stream_select($read, $write, $except, 1);
                } catch (ValueError $e) {
                    $exception = $e;
                }
            },
            E_WARNING,
            'stream_select(): Cannot represent a stream of type user-space as a select()able descriptor',
        );
        // after the warning PHP drops the stream and finds no stream left to select
        self::assertInstanceOf(ValueError::class, $exception);
    }
}
