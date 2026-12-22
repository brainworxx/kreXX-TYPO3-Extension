<?php

/**
 * kreXX: Krumo eXXtended
 *
 * kreXX is a debugging tool, which displays structured information
 * about any PHP object. It is a nice replacement for print_r() or var_dump()
 * which are used by a lot of PHP developers.
 *
 * kreXX is a fork of Krumo, which was originally written by:
 * Kaloyan K. Tsvetkov <kaloyan@kaloyan.info>
 *
 * @author
 *   brainworXX GmbH <info@brainworxx.de>
 *
 * @license
 *   http://opensource.org/licenses/LGPL-2.1
 *
 *   GNU Lesser General Public License Version 2.1
 *
 *   kreXX Copyright (C) 2014-2026 Brainworxx GmbH
 *
 *   This library is free software; you can redistribute it and/or modify it
 *   under the terms of the GNU Lesser General Public License as published by
 *   the Free Software Foundation; either version 2.1 of the License, or (at
 *   your option) any later version.
 *   This library is distributed in the hope that it will be useful, but WITHOUT
 *   ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or
 *   FITNESS FOR A PARTICULAR PURPOSE. See the GNU Lesser General Public License
 *   for more details.
 *   You should have received a copy of the GNU Lesser General Public License
 *   along with this library; if not, write to the Free Software Foundation,
 *   Inc., 59 Temple Place, Suite 330, Boston, MA 02111-1307 USA
 */

namespace Brainworxx\Krexx\Tests\Unit\Analyse\Routing\Process;

use Brainworxx\Krexx\Analyse\Callback\CallbackConstInterface;
use Brainworxx\Krexx\Analyse\Model;
use Brainworxx\Krexx\Analyse\Routing\AbstractRouting;
use Brainworxx\Krexx\Analyse\Routing\Process\ProcessConstInterface;
use Brainworxx\Krexx\Analyse\Routing\Process\ProcessString;
use Brainworxx\Krexx\Analyse\Scalar\String\AbstractScalarAnalysis;
use Brainworxx\Krexx\Analyse\Scalar\String\Base64;
use Brainworxx\Krexx\Analyse\Scalar\String\Callback;
use Brainworxx\Krexx\Analyse\Scalar\String\ClassName;
use Brainworxx\Krexx\Analyse\Scalar\String\FilePath;
use Brainworxx\Krexx\Analyse\Scalar\String\Json;
use Brainworxx\Krexx\Analyse\Scalar\String\Serialized;
use Brainworxx\Krexx\Analyse\Scalar\String\TimeStamp;
use Brainworxx\Krexx\Analyse\Scalar\String\Xml;
use Brainworxx\Krexx\Krexx;
use Brainworxx\Krexx\Service\Misc\FileinfoDummy;
use Brainworxx\Krexx\Service\Plugin\PluginConfigInterface;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use Brainworxx\Krexx\Tests\Helpers\RenderNothing;
use finfo;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(ProcessString::class, '__construct')]
#[CoversMethod(ProcessString::class, 'canHandle')]
#[CoversMethod(ProcessString::class, 'handle')]
#[CoversMethod(ProcessString::class, 'retrieveLengthAndEncoding')]
#[CoversMethod(AbstractRouting::class, 'dispatchProcessEvent')]
#[CoversMethod(ProcessString::class, 'handleStringScalar')]
#[CoversMethod(AbstractScalarAnalysis::class, 'dispatchCanHandleEvent')]
class ProcessStringTest extends AbstractHelper
{

    public const BUFFER_INFO = 'bufferInfo';
    public const ENCODING = 'some encoding';
    public const ENCODING_PREFIX = 'encoded ';

    /**
     * @var ProcessString
     */
    protected $processString;

    protected function setUp(): void
    {
        parent::setUp();

        $this->processString = new ProcessString(Krexx::$pool);
        $this->mockEmergencyHandler();
    }

    /**
     * Test if the __construct injects the pool.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testConstruct(): void
    {
        $object = new ProcessString(Krexx::$pool);

        $this->assertSame(Krexx::$pool, $this->retrieveValueByReflection('pool', $object));
    }

    /**
     * Testing the setting of the pool and of the file info class.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testConstructWithoutFinfo(): void
    {
        // Mock the class_exists method, to return always false.
        $classExistMock = $this->getFunctionMock('\\Brainworxx\\Krexx\\Analyse\\Routing\\Process\\', 'class_exists');
        $classExistMock->expects($this->once())
            ->willReturn(false);

        $processor = new ProcessString(Krexx::$pool);
        $this->assertEquals(Krexx::$pool, $this->retrieveValueByReflection('pool', $processor));
        $this->assertInstanceOf(
            FileinfoDummy::class,
            $this->retrieveValueByReflection(static::BUFFER_INFO, $processor)
        );

        // And while we are at it, test if the internal setting was set.
        $this->assertNotNull($this->retrieveValueByReflection('scalarString', $processor));
    }

    /**
     * Testing the setting of the pool and of the file info class.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testConstructWithFinfo(): void
    {
        // Mock the class_exists method, to return always true.
        $classExistMock = $this->getFunctionMock('\\Brainworxx\\Krexx\\Analyse\\Routing\\Process\\', 'class_exists');
        $classExistMock->expects($this->once())
            ->willReturn(true);

        $processor = new ProcessString(Krexx::$pool);
        $this->assertInstanceOf(finfo::class, $this->retrieveValueByReflection(static::BUFFER_INFO, $processor));
    }

    /**
     * Testing with a normal short string.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testProcessNormal(): void
    {
        $fixture = 'short string';
        $model = $this->prepareMocksAndRunTest($fixture . '<');

        $this->assertEquals([ProcessConstInterface::TYPE_STRING], $model->getTypes());
        $this->assertEquals(13, $model->getJson()['Length']);
        $this->assertEquals($fixture . '&lt;', $model->getNormal());
        $this->assertEquals(false, $model->hasExtra());
        $this->assertArrayNotHasKey('Mimetype', $model->getJson());
    }

    /**
     * Testing with broken encoding.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testProcessBrokenEncodung(): void
    {
        $fixture = 'short string';
        $model = $this->prepareMocksAndRunTest($fixture . substr('üä', 1));

        $this->assertEquals([ProcessConstInterface::TYPE_STRING], $model->getTypes());
        $this->assertEquals(14, $model->getJson()['Length']);
        $this->assertEquals('&#115;&#104;&#111;&#114;&#116;&#32;&#115;&#116;&#114;&#105;&#110;&#103;&#63;&#228;', $model->getNormal());
        $this->assertEquals('broken', $model->getJson()['Encoding']);
        $this->assertEquals(false, $model->hasExtra());
        $this->assertArrayNotHasKey('Mimetype', $model->getJson());
    }

    /**
     * Testing with a large string.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testProcessLargerString(): void
    {
        $fixture = 'a string larger than 20 chars';
        $length = strlen($fixture);
        $fileInfo = 'some mimetype';
        $model = $this->prepareMocksAndRunTest($fixture, $fileInfo);

        $this->assertEquals([ProcessConstInterface::TYPE_STRING], $model->getTypes());
        $this->assertEquals($length, $model->getJson()['Length']);
        $this->assertEquals($fixture, $model->getNormal());
        $this->assertEquals($fileInfo, $model->getJson()['Mimetype string']);
        $this->assertEquals(false, $model->hasExtra());
        $this->assertArrayNotHasKey('Encoding', $model->getJson());
    }

    /**
     * Testing with a string larger than 50 characters.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testProcessHugeString(): void
    {
        $fixture = 'This is a very large string, bigger than 50 chars. Lorem ipsum and so on, just to fill it up.';
        $length = strlen('>' . $fixture . '<');
        $fileInfo = 'some mimetype';
        $model = $this->prepareMocksAndRunTest('>' . $fixture . '<', $fileInfo);

        $this->assertEquals([ProcessConstInterface::TYPE_STRING], $model->getTypes());
        $this->assertEquals($length, $model->getJson()['Length']);
        $this->assertEquals(
            '&gt;' . substr($fixture, 0, 49) .  CallbackConstInterface::UNKNOWN_VALUE,
            $model->getNormal()
        );
        $this->assertEquals('&gt;' . $fixture . '&lt;', $model->getData());
        $this->assertEquals($fileInfo, $model->getJson()['Mimetype string']);
        $this->assertEquals(true, $model->hasExtra());
        $this->assertArrayNotHasKey('Encoding', $model->getJson());
    }

    /**
     * Testing with linebreaks in the fixture.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testProcessWithLinebreaks(): void
    {
        $fixture = 'some' . PHP_EOL . 'string';
        $model = $this->prepareMocksAndRunTest($fixture . '&');

        $this->assertEquals([ProcessConstInterface::TYPE_STRING], $model->getTypes());
        $this->assertEquals(strlen($fixture . '&'), $model->getJson()['Length']);
        $this->assertEquals(
            $fixture . '&amp;' . CallbackConstInterface::UNKNOWN_VALUE,
            $model->getNormal()
        );
        $this->assertEquals(true, $model->hasExtra());
        $this->assertArrayNotHasKey('Mimetype', $model->getJson());
    }

    /**
     * Testing the triggering of the scalar analysis and its recursion handling.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testProcessWithScalar(): void
    {
        $fixture = '{"whatever": "okay"}';
        $renderNothing = new RenderNothing(Krexx::$pool);
        Krexx::$pool->render = $renderNothing;

        // Normal.
        $model = new Model(Krexx::$pool);
        $model->setData($fixture);
        $this->processString->canHandle($model);
        $this->processString->handle();

        // And with a recursion.
        $model = new Model(Krexx::$pool);
        $model->setData($fixture);
        $this->processString->canHandle($model);
        $this->processString->handle();

        $this->assertCount(
            1,
            $renderNothing->model['renderRecursion'],
            'We should have something in the recursion array.'
        );
        $this->assertCount(
            1,
            $renderNothing->model['renderExpandableChild'],
            'The first one should be in the expandable child.'
        );
    }

    /**
     * Prepare the mocks and run the test. Nice, huh?
     * The things you do to prevent a bad rating . . .
     *
     * @param string $fixture
     * @param $encoding
     * @param int $length
     * @param $bufferOutput
     *
     * @return Model
     */
    protected function prepareMocksAndRunTest(string $fixture, $bufferOutput = null): Model
    {
        $fileinfoMock = $this->createMock(finfo::class);
        if (empty($bufferOutput)) {
             $fileinfoMock->expects($this->never())
                ->method('buffer');
        } else {
             $fileinfoMock->expects($this->once())
                ->method('buffer')
                ->with($fixture)
                ->willReturn($bufferOutput);
        }

        $model = new Model(Krexx::$pool);
        $model->setData($fixture);

        $this->setValueByReflection(static::BUFFER_INFO, $fileinfoMock, $this->processString);
        $scalarString = $this->retrieveValueByReflection('scalarString', $this->processString);
        $analysers = $this->retrieveValueByReflection('classList', $scalarString);

        $callback = $analysers[Callback::class];
        $filePath = $analysers[FilePath::class];
        $json = $analysers[Json::class];
        $xml = $analysers[Xml::class];
        $timeStamp = $analysers[TimeStamp::class];
        $serialized = $analysers[Serialized::class];
        $base64 = $analysers[Base64::class];
        $className = $analysers[ClassName::class];

        $this->mockEventService(
            [Callback::class . '::canHandle', $callback, $model],
            [FilePath::class . '::canHandle', $filePath, $model],
            [Json::class . '::canHandle', $json, $model],
            [Xml::class . '::canHandle', $xml, $model],
            [TimeStamp::class . '::canHandle', $timeStamp, $model],
            [Serialized::class . '::canHandle', $serialized, $model],
            [Base64::class . '::canHandle', $base64, $model],
            [ClassName::class . '::canHandle', $className, $model],
            [ProcessString::class . PluginConfigInterface::START_PROCESS, null, $model]
        );
        $this->processString->canHandle($model);
        $this->processString->handle();

        return $model;
    }

    /**
     * Test the check if we can handle the array processing.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testCanHandle(): void
    {
        $processor = new ProcessString(Krexx::$pool);
        $model = new Model(Krexx::$pool);
        $fixture = 'abc';

        $this->assertTrue($processor->canHandle($model->setData($fixture)));
        $fixture = 50;
        $this->assertFalse($processor->canHandle($model->setData($fixture)));
    }
}
