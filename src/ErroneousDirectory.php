<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

use function trigger_error;

use const E_USER_WARNING;

/**
 * Directory to trigger errors on specific actions through vfs:// URLs; changes through the API always succeed.
 *
 * Actions: open (opendir(), scandir()), read (readdir()), create (an entry by mkdir(), fopen(), touch() or
 * rename() into the directory) and remove (an entry by unlink(), rmdir() or rename() out of the directory).
 */
final class ErroneousDirectory extends Directory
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
}
