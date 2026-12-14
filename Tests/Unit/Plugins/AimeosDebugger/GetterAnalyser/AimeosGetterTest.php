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

namespace Brainworxx\Includekrexx\Tests\Unit\Plugins\AimeosDebugger\GetterAnalyser;

use Brainworxx\Includekrexx\Plugins\AimeosDebugger\AbstractAimeosHelper;
use Brainworxx\Includekrexx\Plugins\AimeosDebugger\GetterAnalyser\AimeosGetter;
use Brainworxx\Includekrexx\Tests\Unit\Plugins\AimeosDebugger\AimeosTestTrait;
use Brainworxx\Krexx\Krexx;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(AbstractAimeosHelper::class, 'retrieveProperty')]
#[CoversMethod(AimeosGetter::class, '__construct')]
#[CoversMethod(AimeosGetter::class, 'retrieveIt')]
#[CoversMethod(AimeosGetter::class, 'retrievePossibleKey')]
#[CoversMethod(AimeosGetter::class, 'retrieveValueArray')]
#[CoversMethod(AimeosGetter::class, 'hasResult')]
class AimeosGetterTest extends AbstractHelper
{
    use AimeosTestTrait;

    /**
     * Test the assigning of the pool.
     */
    public function testConstruct()
    {
        $this->skipIfAimeosIsNotInstalled();

        $getter = new AimeosGetter(Krexx::$pool);
        $this->assertEquals(Krexx::$pool, $this->retrieveValueByReflection('pool', $getter));
    }

    /**
     * Test the normal getter analysis of an Aimeos object, with an internal class.
     */
    public function testRetrieveItInternal()
    {
        $this->skipIfAimeosIsNotInstalled();

        $getter = new AimeosGetter(Krexx::$pool);
        // Test with an empty item.
        // Create a simple log item.
        $item = new \Exception('Test exception for AimeosGetterTest::testRetrieveItInternal()');
        $ref = \Krexx::$pool->createReflection($item);
        $refProperty = new \ReflectionMethod($item, 'getMessage');

        $result = $getter->retrieveIt($refProperty, $ref, 'get');
        $this->assertNull($result, 'We have no result, because the class is not an Aimeos item.');
        $this->assertFalse($getter->hasResult(), 'We have found nothing.');
    }

    /**
     * Test the normal getter analysis of an Aimeos object, with an empty object.
     */
    public function testRetrieveItEmpty()
    {
        $this->skipIfAimeosIsNotInstalled();

        $getter = new AimeosGetter(Krexx::$pool);
        // Test with an empty item.
        // Create a simple log item.
        $item = new \Aimeos\MAdmin\Log\Item\Standard([]);
        $ref = \Krexx::$pool->createReflection($item);
        $refProperty = new \ReflectionMethod($item, 'getPriority');

        $result = $getter->retrieveIt($refProperty, $ref, 'get');
        $this->assertEquals(0, $result, '0 is the default value.');
        $this->assertTrue($getter->hasResult(), 'We have found something.');
    }

    public function testRetrieveIt()
    {
        $this->skipIfAimeosIsNotInstalled();

        $values = [
            // Base class (bdata)
            'log.id' => '123456',
            'log.siteid' => '42',
            'log.mtime' => 'today',
            'log.ctime' => 'yesterday',
            'log.timestamp' => null,
            // Standard class (values)
            'log.facility' => 'kreXX',
            // Funfact: The priority should be a number, but we use a string here.
            // evilGrin();
            'log.priority' => 'high',
            'log.message' => 'testing',
            'log.request' => 'please'
        ];

        // Create a simple log item.
        $item = new \Aimeos\MAdmin\Log\Item\Standard($values);
        $ref = \Krexx::$pool->createReflection($item);

        // Create the fixture.
        $fixtures = [
            new \ReflectionMethod($item, 'getFacility'),
            new \ReflectionMethod($item, 'getTimestamp'),
            new \ReflectionMethod($item, 'getPriority'),
            new \ReflectionMethod($item, 'getMessage'),
            new \ReflectionMethod($item, 'getRequest'),
            new \ReflectionMethod($item, 'getId'),
            new \ReflectionMethod($item, 'getSiteId'),
            new \ReflectionMethod($item, 'getTimeModified'),
            new \ReflectionMethod($item, 'getTimeCreated')
        ];

        $getter = new AimeosGetter(Krexx::$pool);
        foreach ($fixtures as $refProperty) {
            $result = $getter->retrieveIt($refProperty, $ref, 'get');
            $this->assertTrue(
                in_array($result, $values),
                'Asserting, that we were able to get the right results.'
            );
        }
    }
}
