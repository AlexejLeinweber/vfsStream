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
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function stream_get_wrappers;
use function stream_wrapper_register;
use function stream_wrapper_unregister;

/**
 * Test for Alein\VfsStream\StreamWrapper.
 */
class StreamWrapperUnregisterTestCase extends TestCase
{
    #[Test]
    public function unregisterRegisteredUrlWrapper(): void
    {
        StreamWrapper::register();
        StreamWrapper::unregister();
        self::assertNotContains(VfsStream::SCHEME, stream_get_wrappers());
    }

    #[Test]
    #[RunInSeparateProcess]
    public function canNotUnregisterThirdPartyVfsScheme(): void
    {
        // Unregister possible registered URL wrapper.
        StreamWrapper::unregister();

        stream_wrapper_register(
            VfsStream::SCHEME,
            ForeignStreamWrapper::class,
        );
        $this->expectException(VfsStreamException::class);

        StreamWrapper::unregister();
    }

    #[Test]
    #[RunInSeparateProcess]
    public function canNotUnregisterWhenNotInRegisteredState(): void
    {
        StreamWrapper::register();
        stream_wrapper_unregister(VfsStream::SCHEME);
        $this->expectException(VfsStreamException::class);

        StreamWrapper::unregister();
    }

    #[Test]
    #[DoesNotPerformAssertions]
    public function unregisterWhenNotRegisteredDoesNotFail(): void
    {
        // Unregister possible registered URL wrapper.
        StreamWrapper::unregister();
        StreamWrapper::unregister();
    }
}
