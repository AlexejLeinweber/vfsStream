<?php
/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @package  Alein\VfsStream
 */
namespace Alein\VfsStream\example;
use Alein\VfsStream\VfsStream;
require_once 'FilePermissionsExample.php';
/**
 * Test for FilePermissionsExample.
 */
class FilePermissionsExampleTestCase extends \PHPUnit_Framework_TestCase
{
    /**
     * @test
     */
    public function directoryWritable()
    {
        VfsStream::setup('exampleDir');
        $example = new FilePermissionsExample();
        $example->writeConfig(array('foo' => 'bar'),
                              VfsStream::url('exampleDir/writable.ini')
        );

        // assertions here
    }

    /**
     * @test
     */
    public function directoryNotWritable()
    {
        VfsStream::setup('exampleDir', 0444);
        $example = new FilePermissionsExample();
        $example->writeConfig(array('foo' => 'bar'),
                              VfsStream::url('exampleDir/notWritable.ini')
        );
    }
}
?>
