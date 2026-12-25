<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\Tests;

use function restore_error_handler;
use function set_error_handler;

trait CapturesErrors
{
    /**
     * Returns the last error only: stream wrapper calls often trigger the
     * wrapper's own warning followed by the one PHP adds.
     */
    protected static function captureLastError(callable $code): TriggeredError|null
    {
        $error = null;
        set_error_handler(static function (int $level, string $message) use (&$error): bool {
            $error = new TriggeredError($level, $message);

            return true;
        });

        try {
            $code();
        } finally {
            restore_error_handler();
        }

        return $error;
    }

    /** @return list<string> messages of all errors triggered while the code ran, in order */
    protected static function captureErrorMessages(callable $code): array
    {
        $messages = [];
        set_error_handler(static function (int $level, string $message) use (&$messages): bool {
            $messages[] = $message;

            return true;
        });

        try {
            $code();
        } finally {
            restore_error_handler();
        }

        return $messages;
    }

    protected static function assertErrorTriggered(
        callable $code,
        int|null $level = null,
        string|null $message = null,
    ): TriggeredError {
        $error = self::captureLastError($code);
        if ($error === null) {
            self::fail('Failed asserting that an error was triggered.');
        }

        if ($level !== null) {
            self::assertSame($level, $error->level, 'Unexpected error level.');
        }

        if ($message !== null) {
            self::assertSame($message, $error->message, 'Unexpected error message.');
        }

        return $error;
    }
}
