<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream\PHPUnit;

use Alein\VfsStream\VfsStream;
use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\FinishedSubscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/**
 * Resets the global state of vfsStream after each test, see VfsStream::reset(). Register it in phpunit.xml:
 *
 *     <extensions>
 *         <bootstrap class="Alein\VfsStream\PHPUnit\ResetExtension"/>
 *     </extensions>
 */
final class ResetExtension implements Extension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $facade->registerSubscriber(new class implements FinishedSubscriber {
            public function notify(Finished $event): void
            {
                VfsStream::reset();
            }
        });
    }
}
