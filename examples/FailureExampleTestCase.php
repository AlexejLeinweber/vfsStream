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
require_once 'FailureExample.php';
/**
 * Test case for class FailureExample.
 */
class FailureExampleTestCase extends \PHPUnit_Framework_TestCase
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
    public function returnsOkOnNoFailure()
    {
        $example = new FailureExample(VfsStream::url('exampleDir/test.txt'));
        $this->assertSame('ok', $example->writeData('testdata'));
        $this->assertTrue($this->root->hasChild('test.txt'));
        $this->assertSame('testdata', $this->root->getChild('test.txt')->getContent());
    }

    /**
     * @test
     */
    public function returnsErrorMessageIfWritingToFileFails()
    {
        $file = VfsStream::newFile('test.txt', 0000)
                         ->withContent('notoverwritten')
                         ->at($this->root);
        $example = new FailureExample(VfsStream::url('exampleDir/test.txt'));
        $this->assertSame('could not write data', $example->writeData('testdata'));
        $this->assertTrue($this->root->hasChild('test.txt'));
        $this->assertSame('notoverwritten', $this->root->getChild('test.txt')->getContent());
    }
}
?>
