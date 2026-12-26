<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

use Alein\VfsStream\Internal\Stat;

use function trigger_error;

use const E_USER_WARNING;

/**
 * File to trigger errors on specific actions.
 *
 * Allows for throwing an error during fopen, fwrite, etc.
 */
final class ErroneousFile extends File
{
    /** @param string[] $errorMessages Formatted as [action => message], e.g. ['open' => 'error message'] */
    public function __construct(string $name, private readonly array $errorMessages, int|null $permissions = null)
    {
        parent::__construct($name, $permissions);
    }

    /**
     * @internal
     *
     * @return bool whether an error is configured for the action and was triggered
     */
    public function triggerError(string $action): bool
    {
        if (! isset($this->errorMessages[$action])) {
            return false;
        }

        trigger_error($this->errorMessages[$action], E_USER_WARNING);

        return true;
    }

    public function size(): int
    {
        if (isset($this->errorMessages['stat'])) {
            trigger_error($this->errorMessages['stat'], E_USER_WARNING);

            return Stat::UNKNOWN;
        }

        return parent::size();
    }

    public function filemtime(): int
    {
        if (isset($this->errorMessages['stat'])) {
            trigger_error($this->errorMessages['stat'], E_USER_WARNING);

            return Stat::UNKNOWN;
        }

        return parent::filemtime();
    }

    public function fileatime(): int
    {
        if (isset($this->errorMessages['stat'])) {
            trigger_error($this->errorMessages['stat'], E_USER_WARNING);

            return Stat::UNKNOWN;
        }

        return parent::fileatime();
    }

    public function filectime(): int
    {
        if (isset($this->errorMessages['stat'])) {
            trigger_error($this->errorMessages['stat'], E_USER_WARNING);

            return Stat::UNKNOWN;
        }

        return parent::filectime();
    }
}
