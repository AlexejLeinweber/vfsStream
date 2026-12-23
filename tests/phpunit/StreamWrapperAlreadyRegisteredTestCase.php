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
use bovigo\callmap\NewInstance;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\expect;
use function in_array;
use function stream_get_wrappers;
use function stream_wrapper_register;
use function stream_wrapper_unregister;

/**
 * Helper class for the test.
 *
 * Required to be able to reset the internal state of StreamWrapper.
 */
class TestStreamWrapper extends StreamWrapper
{
    /**
     * unregisters StreamWrapper
     */
    public static function unregister(): void
    {
        if (in_array(VfsStream::SCHEME, stream_get_wrappers()) === true) {
            stream_wrapper_unregister(VfsStream::SCHEME);
        }

        self::$registered = false;
    }
}

/**
 * Test for Alein\VfsStream\StreamWrapper.
 */
class StreamWrapperAlreadyRegisteredTestCase extends TestCase
{
    /**
     * clean up test environment
     */
    protected function tearDown(): void
    {
        TestStreamWrapper::unregister();
    }

    /** @test */
    #[Test]
    public function registerOverAnotherStreamWrapperThrowsException(): void
    {
        TestStreamWrapper::unregister();
        stream_wrapper_register(
            VfsStream::SCHEME,
            NewInstance::classname(StreamWrapper::class),
        );
        expect(static function (): void {
            StreamWrapper::register();
        })
          ->throws(VfsStreamException::class);
    }
}
