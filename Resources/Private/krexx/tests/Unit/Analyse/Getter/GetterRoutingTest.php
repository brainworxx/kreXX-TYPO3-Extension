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

namespace Unit\Analyse\Getter;

use Brainworxx\Krexx\Analyse\Getter\ByMethodName;
use Brainworxx\Krexx\Analyse\Getter\GetterRouting;
use Brainworxx\Krexx\Krexx;
use Brainworxx\Krexx\Service\Plugin\Registration;
use Brainworxx\Krexx\Service\Reflection\ReflectionClass;
use Brainworxx\Krexx\Tests\Fixtures\DeepGetterFixture;
use Brainworxx\Krexx\Tests\Fixtures\GetterFixture;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(GetterRouting::class, '__construct')]
#[CoversMethod(GetterRouting::class, 'retrieveIt')]
#[CoversMethod(GetterRouting::class, 'hasResult')]
class GetterRoutingTest extends AbstractHelper
{
    /**
     * Test the construct
     */
    public function testConstruct(): void
    {
        Registration::addAdditionalGetterAnalyser(ByMethodName::class);
        $routing = new GetterRouting(\Krexx::$pool);
        $this->assertSame(\Krexx::$pool, $this->retrieveValueByReflection('pool', $routing));
        $router = $this->retrieveValueByReflection('getterAnalyser', $routing);
        $this->assertIsArray($router);
        $this->assertNotEmpty($router);
        $this->assertCount(5, $router, 'We need 5 getter analysers, as we added one additional analyser.');
    }

    /**
     * Test the retrieveIt method when nothing is found.
     */
    public function testRetrieveItNothing()
    {
        $routing = new GetterRouting(\Krexx::$pool);
        $fixture = new DeepGetterFixture();
        $reflectionClass = Krexx::$pool->createReflection($fixture);
        $reflectionMethod = $reflectionClass->getMethod('getLiterallyNoting');
        $prefix = 'get';

        $result = $routing->retrieveIt($reflectionMethod, $reflectionClass, $prefix);
        $this->assertNull($result, 'There is nothing to be found.');
        $this->assertFalse($routing->hasResult(), 'The routing should indicate that it has not found a result.');
    }

    /**
     * We test the calling of the router.
     *
     * @return void
     */
    public function testRetrieveIt(): void
    {
        $routing = new GetterRouting(\Krexx::$pool);

        $analyser01 = $this->createMock(ByMethodName::class);
        $analyser01->expects($this->once())
            ->method('retrieveIt')
            ->willReturn(null);
        $analyser01->expects($this->once())
            ->method('hasResult')
            ->willReturn(false);
        $analyser02 = $this->createMock(ByMethodName::class);
        $analyser02->expects($this->once())
            ->method('retrieveIt')
            ->willReturn(true);
        $analyser02->expects($this->once())
            ->method('hasResult')
            ->willReturn(true);
        $analyser = [
            $analyser01,
            $analyser02,
        ];
        $this->setValueByReflection('getterAnalyser', $analyser, $routing);

        $class = new GetterFixture();
        $reflectionClass = Krexx::$pool->createReflection($class);
        $reflectionMethod = $reflectionClass->getMethod('getSomething');
        $prefix = 'get';

        $result = $routing->retrieveIt($reflectionMethod, $reflectionClass, $prefix);
        $this->assertTrue($result, 'The result should be true, as the second analyser returns true.');
        $this->assertTrue($routing->hasResult(), 'The routing should indicate that it has found a result.');
    }
}
