<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use Alein\VfsStream\StreamWrapper;
use Alein\VfsStream\VfsStream;
use Alein\VfsStream\VfsStreamException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function stream_wrapper_register;
use function stream_wrapper_unregister;

class StreamWrapperAlreadyRegisteredTestCase extends TestCase
{
    protected function tearDown(): void
    {
        stream_wrapper_unregister(VfsStream::SCHEME);
    }

    #[Test]
    public function registerOverAnotherStreamWrapperThrowsException(): void
    {
        StreamWrapper::register();
        StreamWrapper::unregister();
        stream_wrapper_register(
            VfsStream::SCHEME,
            ForeignStreamWrapper::class,
        );
        $this->expectException(VfsStreamException::class);

        StreamWrapper::register();
    }
}
