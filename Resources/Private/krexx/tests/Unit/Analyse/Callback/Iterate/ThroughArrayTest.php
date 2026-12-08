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

namespace Brainworxx\Krexx\Tests\Unit\Analyse\Callback\Iterate;

use Brainworxx\Krexx\Analyse\Code\CodeGenEnum;
use Brainworxx\Krexx\Analyse\Model;
use Brainworxx\Krexx\Analyse\Callback\Iterate\ThroughArray;
use Brainworxx\Krexx\Analyse\Code\Codegen;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use Brainworxx\Krexx\Tests\Helpers\RoutingNothing;
use Brainworxx\Krexx\Krexx;
use stdClass;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(ThroughArray::class, 'callMe')]
#[CoversMethod(ThroughArray::class, 'prepareModel')]
#[CoversMethod(ThroughArray::class, '__construct')]
class ThroughArrayTest extends AbstractHelper
{
    /**
     * Injecting the routing nothing class.
     */
    protected function setUp(): void
    {
        parent::setUp();
        Krexx::$pool->routing = new RoutingNothing(Krexx::$pool);
    }

    /**
     * Test if the __construct injects the pool.
     */
    public function testConstruct(): void
    {
        $object = new ThroughArray(Krexx::$pool);

        $this->assertSame(Krexx::$pool, $this->retrieveValueByReflection('pool', $object));
    }

    /**
     * Test the normal array iteration.
     */
    public function testCallMe(): void
    {
        // Listen for the start event.
        $throughArray = new ThroughArray(Krexx::$pool);
        $this->mockEventService(
            ['Brainworxx\\Krexx\\Analyse\\Callback\\Iterate\\ThroughArray::callMe::start', $throughArray]
        );

        $fixture = [
           'multiline' => true,
           'data' => [
               0 => 'some value',
               'one' => new stdClass()
           ]
        ];

        // Run the test.
        $throughArray->setParameters($fixture)
            ->callMe();

        // Check the result
        /** @var Model[] $models */
        $models = Krexx::$pool->routing->model;
        $this->assertCount(2, $models);

        // Test for multiline
        $this->assertEquals(CodeGenEnum::IteratorToArray, $models[0]->getCodeGenType());
        $this->assertEquals(CodeGenEnum::IteratorToArray, $models[1]->getCodeGenType());
        // Test the names
        $this->assertEmpty($models[0]->getName());
        $this->assertEquals('one', $models[1]->getName());
        // Test the connectors.
        $this->assertEquals('[', $models[0]->getConnectorLeft());
        $this->assertEquals(']', $models[0]->getConnectorRight());
        $this->assertEquals('[\'', $models[1]->getConnectorLeft());
        $this->assertEquals('\']', $models[1]->getConnectorRight());
    }

    /**
     * Testing the special handling of a PHP bug.
     */
    public function testCallMeInaccessibleArray(): void
    {
        // Listen for the start event.
        $throughArray = new ThroughArray(Krexx::$pool);
        $this->mockEventService(
            ['Brainworxx\\Krexx\\Analyse\\Callback\\Iterate\\ThroughArray::callMe::start', $throughArray]
        );

        $arrayCast = new stdClass();
        $arrayCast->{5} = 'hidden';
        $fixture = [
            'multiline' => false,
            'data' => (array) $arrayCast
        ];

        // Run the test.
        $throughArray->setParameters($fixture)
            ->callMe();

        // Check the result
        /** @var Model[] $models */
        $models = Krexx::$pool->routing->model;
        $this->assertCount(1, $models);
        // This bug may or may not be fixed on the used PHP version.
        // Hence, we need to test it
        if (array_key_exists(5, $fixture['data'])) {
            $this->assertEquals(CodeGenEnum::Public, $models[0]->getCodeGenType());
        } else {
            $this->assertEquals(CodeGenEnum::ArrayValuesAccess, $models[0]->getCodeGenType());
        }
        $this->assertEquals(5, $models[0]->getName());
    }
}
