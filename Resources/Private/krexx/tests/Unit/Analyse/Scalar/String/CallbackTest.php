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

namespace Brainworxx\Krexx\Tests\Unit\Analyse\Scalar\String;

use Brainworxx\Krexx\Analyse\Callback\Iterate\ThroughMeta;
use Brainworxx\Krexx\Analyse\Declaration\FunctionDeclaration;
use Brainworxx\Krexx\Analyse\Model;
use Brainworxx\Krexx\Analyse\Scalar\String\AbstractScalarAnalysis;
use Brainworxx\Krexx\Analyse\Scalar\String\Callback;
use Brainworxx\Krexx\Service\Plugin\PluginConfigInterface;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use Brainworxx\Krexx\Tests\Helpers\CallbackCounter;
use Krexx;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(Callback::class, 'canHandle')]
#[CoversMethod(AbstractScalarAnalysis::class, 'callMe')]
#[CoversMethod(Callback::class, 'handle')]
#[CoversMethod(Callback::class, 'isActive')]
#[CoversMethod(FunctionDeclaration::class, 'retrieveDeclaration')]
#[CoversMethod(Callback::class, 'insertParameters')]
#[CoversMethod(Callback::class, '__construct')]
#[CoversMethod(AbstractScalarAnalysis::class, 'dispatchStartEvent')]
#[CoversMethod(AbstractScalarAnalysis::class, 'dispatchCanHandleEvent')]
class CallbackTest extends AbstractHelper
{
    /**
     * Test if the __construct injects the pool.
     */
    public function testConstruct(): void
    {
        $object = new Callback(Krexx::$pool);

        $this->assertSame(Krexx::$pool, $this->retrieveValueByReflection('pool', $object));
    }

    /**
     * Test if the callback analyser can identify a callback.
     */
    public function testCanHandle()
    {
        $stringCallback = new Callback(Krexx::$pool);
        $model = new Model(Krexx::$pool);
        $this->assertFalse($stringCallback->canHandle('strpos', $model), 'A predefined php function. We don\'t handle these');
        $this->assertTrue($stringCallback->canHandle('krexx', $model), 'This is our shorthand, we handle it.');
        $this->assertEquals('krexx', $this->retrieveValueByReflection('handledValue', $stringCallback));
        $this->assertFalse($stringCallback->canHandle('sdfsd dsf sdf ', $model), 'Just a random string.');
    }

    /**
     * Test the analysis of a callback.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testCallMeNormal()
    {
        $this->mockEmergencyHandler();

        // Prepare the guinea pig.
        $stringCallback = new Callback(Krexx::$pool);
        $stringCallback->canHandle('myLittleCallback', new Model(Krexx::$pool));

        // Test the calling of the events.
        $this->mockEventService(
            [Callback::class . PluginConfigInterface::START_EVENT, $stringCallback],
            [Callback::class . '::callMe' . Callback::EVENT_MARKER_END, $stringCallback]
        );

        Krexx::$pool->rewrite = [
            ThroughMeta::class => CallbackCounter::class
        ];

        $stringCallback->callMe();
        $result = CallbackCounter::$staticParameters[0][Callback::PARAM_DATA];
        $this->assertEquals(1, CallbackCounter::$counter);

        $originalString = CallbackCounter::$staticParameters[0][Callback::PARAM_VALUE];
        $this->assertEquals($originalString, 'myLittleCallback');

        $this->assertStringStartsWith('Fixture for the callback analysis.', $result['Comment']);
        $this->assertStringContainsString(
            'tests' . DIRECTORY_SEPARATOR . 'Fixtures' . DIRECTORY_SEPARATOR . 'Callback.php',
            $result['Declared in']
        );
        $this->assertStringContainsString('in line: 45', $result['Declared in']);
        $this->assertEquals('string $justAString', $result['Parameter #1']);
    }

    public function testCanHandleWithError()
    {
        $isCallableMock = $this->getFunctionMock('\\Brainworxx\\Krexx\\Analyse\\Scalar\\String\\', 'is_callable');
        $isCallableMock->expects($this->once())
            ->willReturn(true);
        $stringCallback = new Callback(Krexx::$pool);
        $result = $stringCallback->canHandle('callMeMaybe', new Model(Krexx::$pool));

        $this->assertFalse($result, 'The callback should not be handled due to an error in the callback.');
    }

    /**
     * It is always active.
     */
    public function testIsActive()
    {
        $this->assertTrue(Callback::isActive());
    }
}
