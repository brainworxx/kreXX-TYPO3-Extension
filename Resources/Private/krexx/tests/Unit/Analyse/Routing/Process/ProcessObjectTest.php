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

use Brainworxx\Krexx\Analyse\Model;
use Brainworxx\Krexx\Analyse\Routing\AbstractRouting;
use Brainworxx\Krexx\Analyse\Routing\Process\AbstractProcessNoneScalar;
use Brainworxx\Krexx\Analyse\Routing\Process\ProcessConstInterface;
use Brainworxx\Krexx\Analyse\Routing\Process\ProcessObject;
use Brainworxx\Krexx\Krexx;
use Brainworxx\Krexx\Service\Flow\Emergency;
use Brainworxx\Krexx\Service\Plugin\PluginConfigInterface;
use Brainworxx\Krexx\Tests\Fixtures\SimpleFixture;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use Brainworxx\Krexx\Tests\Helpers\RenderNothing;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use stdClass;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(ProcessObject::class, 'handleNoneScalar')]
#[CoversMethod(ProcessObject::class, 'canHandle')]
#[CoversMethod(AbstractProcessNoneScalar::class, 'handle')]
#[CoversMethod(AbstractRouting::class, 'dispatchProcessEvent')]
#[CoversMethod(AbstractRouting::class, 'generateDomIdFromObject')]
#[CoversMethod(ProcessObject::class, '__construct')]
class ProcessObjectTest extends AbstractHelper
{
    /**
     * Test if the __construct injects the pool.
     */
    public function testConstruct(): void
    {
        $object = new ProcessObject(Krexx::$pool);

        $this->assertSame(Krexx::$pool, $this->retrieveValueByReflection('pool', $object));
    }

    /**
     * Testing the initial object processing.
     */
    public function testProcess()
    {
        Krexx::$pool->render = new RenderNothing(Krexx::$pool);
        $emergencyMock = $this->createMock(Emergency::class);
        $emergencyMock->expects($this->once())
            ->method('upOneNestingLevel');
        $emergencyMock->expects($this->once())
            ->method('downOneNestingLevel');
        Krexx::$pool->emergencyHandler = $emergencyMock;

        $fixture = new SimpleFixture();
        $model = new Model(Krexx::$pool);
        $model->setData($fixture);
        $model->setName('$myObject');

        $processor = new ProcessObject(Krexx::$pool);
        $this->mockEventService(
            [ProcessObject::class . PluginConfigInterface::START_PROCESS, null, $model]
        );
        $processor->canHandle($model);
        $processor->handle();

        $this->assertEquals([ProcessConstInterface::TYPE_CLASS], $model->getTypes());
        $this->assertEquals('\\' . SimpleFixture::class, $model->getNormal());
        $this->assertNotEmpty($model->getDomid());
        $parameters = $model->getParameters();
        $this->assertEquals($parameters[ProcessObject::PARAM_DATA], $fixture);
        $this->assertEquals('$myObject', $parameters[ProcessObject::PARAM_NAME]);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testProcessWithProxy()
    {
        if (!method_exists(\ReflectionClass::class, 'newLazyGhost')) {
            $this->markTestSkipped('Wrtong PHP version. This test requires PHP 8.4 or higher.');
        }
        Krexx::$pool->render = new RenderNothing(Krexx::$pool);
        $this->mockEmergencyHandler();
        $object = new SimpleFixture();
        $reflection = new \ReflectionClass($object);
        $fixture = $reflection->newLazyGhost(
            static function ($proxy, $method, $parameters, &$initializer) use ($object) {
                $initializer = null;
                foreach (get_object_vars($object) as $name => $value) {
                    $proxy->$name = $value;
                }
            }
        );
        $model = new Model(Krexx::$pool);
        $model->setData($fixture);
        $model->setName('$myObject');

        $processor = new ProcessObject(Krexx::$pool);
        $this->mockEventService(
            [ProcessObject::class . PluginConfigInterface::START_PROCESS, null, $model]
        );
        $processor->canHandle($model);
        $processor->handle();
        $this->assertEquals(['lazy', ProcessConstInterface::TYPE_CLASS], $model->getTypes());
    }

    /**
     * Test the check if we can handle the array processing.
     */
    public function testCanHandle()
    {
        $processor = new ProcessObject(Krexx::$pool);
        $model = new Model(Krexx::$pool);
        $fixture = new stdClass();

        $this->assertTrue($processor->canHandle($model->setData($fixture)));
        $fixture = 'abc';
        $this->assertFalse($processor->canHandle($model->setData($fixture)));
    }
}
