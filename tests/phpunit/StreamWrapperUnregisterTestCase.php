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
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function bovigo\assert\assertThat;
use function bovigo\assert\expect;
use function bovigo\assert\predicate\doesNotContain;
use function stream_get_wrappers;
use function stream_wrapper_register;
use function stream_wrapper_unregister;

/**
 * Test for Alein\VfsStream\StreamWrapper.
 */
class StreamWrapperUnregisterTestCase extends TestCase
{
    /** @test */
    #[Test]
    public function unregisterRegisteredUrlWrapper(): void
    {
        StreamWrapper::register();
        StreamWrapper::unregister();
        assertThat(stream_get_wrappers(), doesNotContain(VfsStream::SCHEME));
    }

    /**
     * @test
     * @runInSeparateProcess
     */
    #[Test]
    #[RunInSeparateProcess]
    public function canNotUnregisterThirdPartyVfsScheme(): void
    {
        // Unregister possible registered URL wrapper.
        StreamWrapper::unregister();

        stream_wrapper_register(
            VfsStream::SCHEME,
            NewInstance::classname(StreamWrapper::class),
        );
        expect(static function (): void {
            StreamWrapper::unregister();
        })
          ->throws(VfsStreamException::class);
    }

    /**
     * @test
     * @runInSeparateProcess
     */
    #[Test]
    #[RunInSeparateProcess]
    public function canNotUnregisterWhenNotInRegisteredState(): void
    {
        StreamWrapper::register();
        stream_wrapper_unregister(VfsStream::SCHEME);
        expect(static function (): void {
            StreamWrapper::unregister();
        })
          ->throws(VfsStreamException::class);
    }

    /** @test */
    #[Test]
    public function unregisterWhenNotRegisteredDoesNotFail(): void
    {
        // Unregister possible registered URL wrapper.
        StreamWrapper::unregister();
        expect(static function (): void {
            StreamWrapper::unregister();
        })
          ->doesNotThrow();
    }
}
