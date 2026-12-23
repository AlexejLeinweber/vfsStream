<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function restore_error_handler;
use function set_error_handler;
use function trigger_error;

use const E_USER_WARNING;

class CapturesErrorsTestCase extends TestCase
{
    use CapturesErrors;

    #[Test]
    public function returnsTriggeredError(): void
    {
        $error = self::assertErrorTriggered(
            static fn () => trigger_error('foo', E_USER_WARNING),
            E_USER_WARNING,
            'foo',
        );

        self::assertEquals(new TriggeredError(E_USER_WARNING, 'foo'), $error);
    }

    #[Test]
    public function lastErrorIsCompared(): void
    {
        self::assertErrorTriggered(
            static function (): void {
                trigger_error('first', E_USER_WARNING);
                trigger_error('second', E_USER_WARNING);
            },
            E_USER_WARNING,
            'second',
        );
    }

    #[Test]
    public function failsWhenNoErrorIsTriggered(): void
    {
        $this->expectException(AssertionFailedError::class);

        self::assertErrorTriggered(static fn () => null);
    }

    #[Test]
    public function failsWhenMessageDiffers(): void
    {
        $this->expectException(ExpectationFailedException::class);

        self::assertErrorTriggered(static fn () => trigger_error('foo', E_USER_WARNING), null, 'bar');
    }

    #[Test]
    public function restoresPreviousErrorHandlerWhenCodeThrows(): void
    {
        $handler = static fn (): bool => true;
        set_error_handler($handler);

        try {
            self::captureLastError(static fn () => throw new RuntimeException());
        } catch (RuntimeException) {
        }

        $current = set_error_handler(null);
        restore_error_handler();
        restore_error_handler();

        self::assertSame($handler, $current);
    }
}
