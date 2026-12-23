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
require_once 'Example.php';
/**
 * Test case for class Example.
 *
 * @package     Alein_VfsStream
 * @subpackage  examples
 */
class ExampleTestCaseWithVfsStream extends \PHPUnit_Framework_TestCase
{
    /**
     * root directory
     *
     * @type  Directory
     */
    protected $root;

    /**
     * set up test environmemt
     */
    public function setUp()
    {
        $this->root = VfsStream::setup('exampleDir');
    }

    /**
     * @test
     */
    public function directoryIsCreated()
    {
        $example = new Example('id');
        $this->assertFalse($this->root->hasChild('id'));
        $example->setDirectory(VfsStream::url('exampleDir'));
        $this->assertTrue($this->root->hasChild('id'));
    }
}
?>
