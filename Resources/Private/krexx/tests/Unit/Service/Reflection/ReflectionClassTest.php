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

namespace Brainworxx\Krexx\Tests\Unit\Service\Reflection;

use Brainworxx\Krexx\Krexx;
use Brainworxx\Krexx\Service\Config\Config;
use Brainworxx\Krexx\Service\Factory\Pool;
use Brainworxx\Krexx\Service\Reflection\HiddenProperty;
use Brainworxx\Krexx\Service\Reflection\ReflectionClass;
use Brainworxx\Krexx\Service\Reflection\UndeclaredProperty;
use Brainworxx\Krexx\Tests\Fixtures\ComplexMethodFixture;
use Brainworxx\Krexx\Tests\Fixtures\InheritDocFixture;
use Brainworxx\Krexx\Tests\Fixtures\InterfaceFixture;
use Brainworxx\Krexx\Tests\Fixtures\LazyFixture;
use Brainworxx\Krexx\Tests\Fixtures\MagicMethods;
use Brainworxx\Krexx\Tests\Fixtures\PublicFixture;
use Brainworxx\Krexx\Tests\Fixtures\SimpleFixture;
use Brainworxx\Krexx\Tests\Fixtures\TraitFixture;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use ReflectionClass as OriginalReflectionClass;
use stdClass;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(ReflectionClass::class, 'getParentClass')]
#[CoversMethod(ReflectionClass::class, 'getTraits')]
#[CoversMethod(ReflectionClass::class, 'getInterfaces')]
#[CoversMethod(ReflectionClass::class, 'retrieveValue')]
#[CoversMethod(ReflectionClass::class, 'retrieveEsotericValue')]
#[CoversMethod(ReflectionClass::class, 'isPropertyUnset')]
#[CoversMethod(ReflectionClass::class, 'getData')]
#[CoversMethod(ReflectionClass::class, '__construct')]
#[CoversMethod(ReflectionClass::class, 'getObjectVars')]
#[CoversMethod(ReflectionClass::class, 'triggerLazyLoading')]
#[CoversMethod(ReflectionClass::class, 'getLazyCallback')]
class ReflectionClassTest extends AbstractHelper
{
    use TraitFixture;

    /**
     * Testing the array casting of an object as well as creating the actual
     * reflection.
     */
    public function testConstruct(): void
    {
        $fixture = new stdClass();
        $fixture->valueOne = 'qwer';
        $fixture->valueTwo = 'asdf';

        $expectation = [
            'valueOne' => 'qwer',
            'valueTwo' => 'asdf',
        ];

        $reflection = Krexx::$pool->createReflection($fixture);
        $this->assertEquals($expectation, $this->retrieveValueByReflection('objectArray', $reflection));
        $this->assertInstanceOf(OriginalReflectionClass::class, $reflection);
        $this->assertSame($fixture, $reflection->getData());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testEverythingWithErrors()
    {
        // Triggger an error when retrieving the flags of the object.
        $fixture = $this->createMock(\ArrayObject::class);
        $fixture->expects($this->once())
            ->method('getFlags')
            ->willThrowException(new \Exception());
        $reflection = Krexx::$pool->createReflection($fixture);
        $this->assertEmpty($reflection->getObjectVars());

        // Trigger an error when resolvong the lazy loading callback.
        if (method_exists(OriginalReflectionClass::class, 'newLazyGhost')) {
            $object = new LazyFixture(123);
            $reflection = new \ReflectionClass($object);
            $callback = function () {
                throw new \RuntimeException();
            };
            $fixture = $reflection->newLazyGhost($callback);
            $krexxReflection = Krexx::$pool->createReflection($fixture);
            $this->assertSame($callback, $krexxReflection->getLazyCallback(), 'Unable to resolve the lazy loading callback.');


        }

        // Triggering errors when retrieving the parent class, interfaces and traits.
        $poolMock = $this->createMock(Pool::class);
        $poolMock->method('createReflection')
            ->willThrowException(new \ReflectionException());
        $configMock = $this->createMock(Config::class);
        if (method_exists(OriginalReflectionClass::class, 'newLazyGhost')) {
            $configMock->expects($this->once())->method('getSetting')->willReturn(true);
        } else {
            $configMock->expects($this->never())->method('getSetting');
        }

        $poolMock->config = $configMock;
        $reflection = new ReflectionClass($this, $poolMock);
        $this->assertFalse($reflection->getParentClass());
        $this->assertEmpty($reflection->getInterfaces());
        $this->assertEmpty($reflection->getTraits());
    }

    public function testConstructWithLazyGhost()
    {
        if (!method_exists(OriginalReflectionClass::class, 'newLazyGhost')) {
            $this->markTestSkipped('This test requires PHP 8.4 or higher.');
        }

        $vanillaReflection = new OriginalReflectionClass(LazyFixture::class);
        $fixture = $vanillaReflection->newLazyGhost(function (LazyFixture $object) {
            $object->__construct(42);
        });

        $reflection = Krexx::$pool->createReflection($fixture);
        $this->assertInstanceOf(OriginalReflectionClass::class, $reflection);

        $reflectionProperty = $reflection->getProperty('value');
        $this->assertEquals(42, $reflection->retrieveValue($reflectionProperty));
        $this->assertIsCallable($reflection->getLazyCallback());
    }

    /**
     * Testing the array casting of an ArrayObject as well as creating the actual
     * reflection.
     */
    public function testConstructWithArrayObject(): void
    {
        $fixture = new \ArrayObject(['key1' => 'value1', 'key2' => 'value2']);
        set_error_handler(function (){});
        // This is actually deprecated as of PHP 8.2, hence the error handler.
        $fixture->someProperty = 'someValue';
        restore_error_handler();
        $reflection = Krexx::$pool->createReflection($fixture);
        $this->assertEquals(
            ['someProperty' => 'someValue'],
            $this->retrieveValueByReflection('objectArray', $reflection),
            'ArrayObject does not expose its properties when cast to array.'
        );
        $this->assertInstanceOf(OriginalReflectionClass::class, $reflection);
        $this->assertSame($fixture, $reflection->getData());
    }

    /**
     * Simple getter tester.
     */
    public function testGetData(): void
    {
        $fixture = new stdClass();
        $reflection = Krexx::$pool->createReflection($fixture);

        $this->assertSame($fixture, $reflection->getData());
    }

    /**
     * It may not look like it, but this is the most important part of kreXX.
     * Here we retrieve the values from objects.
     */
    public function testRetrieveValue(): void
    {
        $normal = 'normal';
        $fixture = new PublicFixture();
        $fixture->{50} = 'special';
        $fixture->notSoSpecial = $normal;
        unset($fixture->value2);
        $notSoSpecial = 'notSoSpecial';
        $verySpecial = 'verySpecial';

        $reflection = Krexx::$pool->createReflection($fixture);
        $expectations = [
            'value1' => 'overwritten Value',
            'someValue' => 'whatever',
            'value2' => null,
            'value3' => '3',
            'value4' => 4,
            'value5' => 'dont\'t look at me!',
            'static' => 'static stuff',
            50 => 'special',
            $notSoSpecial => $normal,
            $verySpecial => null,
        ];

        foreach ($expectations as $name => $expectation) {
            if ($name === 'value5') {
                // That is a private in a deeper class.
                $refProperty = $reflection->getParentClass()->getProperty($name);
            } elseif ($name === 50) {
                // This one is dynamically declared.
                $refProperty = new UndeclaredProperty($reflection, 50);
            } elseif ($name === $notSoSpecial) {
                $refProperty = new UndeclaredProperty($reflection, $notSoSpecial);
            } elseif ($name === $verySpecial) {
                $refProperty = new HiddenProperty($reflection, $verySpecial);
            } else {
                $refProperty = $reflection->getProperty($name);
            }

            $this->assertEquals($expectation, $reflection->retrieveValue($refProperty));
            if ($name === 'value2') {
                $this->assertTrue($reflection->isPropertyUnset($refProperty));
            } else {
                $this->assertFalse($reflection->isPropertyUnset($refProperty));
            }
        }
    }

    /**
     * We deliberately throw an error when retrieving the value.
     */
    public function testRetrieveValueWithErrors(): void
    {
        // Doing it with an undeclared property.
        $reflectionMock = $this->createMock(UndeclaredProperty::class);
        $reflectionMock->expects($this->exactly(2))
            ->method('getName')
            ->willReturn('5');
        $reflectionMock->expects($this->once())
            ->method('isStatic')
            ->willThrowException(new \Exception());
        $reflection = Krexx::$pool->createReflection(new \stdClass());

        $this->assertNull(
            $reflection->retrieveValue($reflectionMock),
            'There never was a value in the first place.'
        );

        // Again, but with a hidden property.
        $reflectionMock = $this->createMock(HiddenProperty::class);
        $reflectionMock->expects($this->exactly(2))
            ->method('getName')
            ->willReturn('Tobi');
        $reflectionMock->expects($this->once())
            ->method('isStatic')
            ->willThrowException(new \Exception());
        $fixture = $this->createMock(MagicMethods::class);
        $fixture->expects($this->once())
            ->method('__get')
            ->willThrowException(new \Exception());

        $reflection = Krexx::$pool->createReflection($fixture);
        $this->assertNull(
            $reflection->retrieveValue($reflectionMock),
            'There never was a value in the first place.'
        );
    }

    /**
     * Test the retrieval of the actually implemented interfaces of this class.
     */
    public function testGetInterfaces(): void
    {
        $fixture = new PublicFixture();
        $reflection = Krexx::$pool->createReflection($fixture);
        $this->assertEmpty($reflection->getInterfaces(), 'There are no interfaces in there.');

        $fixture = new InheritDocFixture();
        $reflection = Krexx::$pool->createReflection($fixture);
        $this->assertEmpty($reflection->getInterfaces(), 'There are only some underlying interfaces.');

        $fixture = new ComplexMethodFixture();
        $reflection = Krexx::$pool->createReflection($fixture);
        $interfaces = $reflection->getInterfaces();
        $this->assertCount(1, $interfaces, 'There is only one direct interface in here.');
        $this->assertArrayHasKey(InterfaceFixture::class, $interfaces);
    }

    /**
     * Test the retrieval of the traits.
     */
    public function testGetTraits(): void
    {
        $fixture = new ComplexMethodFixture();
        $reflection = Krexx::$pool->createReflection($fixture);
        $result = $reflection->getTraits();
        $this->assertCount(1, $result);
        $this->assertInstanceOf(ReflectionClass::class, array_shift($result));

        $fixture = new SimpleFixture();
        $reflection = Krexx::$pool->createReflection($fixture);
        $this->assertEmpty($reflection->getTraits());
    }

    /**
     * Test the retrieval and caching of the parent class.
     */
    public function testGetParentClass(): void
    {
        $fixture = new SimpleFixture();
        $reflection = Krexx::$pool->createReflection($fixture);
        $this->assertFalse($reflection->getParentClass());

        $fixture = new ComplexMethodFixture();
        $reflection = Krexx::$pool->createReflection($fixture);
        $result = $reflection->getParentClass();
        $this->assertInstanceOf(ReflectionClass::class, $result);
    }

    /**
     * Test the retrieval of the object vars.
     */
    public function testGetObjectVars(): void
    {
        $simple = new SimpleFixture();
        $reflection = Krexx::$pool->createReflection($simple);
        $vars = $reflection->getObjectVars();
        $this->assertCount(2, $vars);
        $this->assertArrayHasKey('value1', $vars);
        $this->assertArrayHasKey('value2', $vars);

        $public = new PublicFixture();
        $public->notSoSpecial = 'normal';

        $reflection = Krexx::$pool->createReflection($public);
        $vars = $reflection->getObjectVars();
        $this->assertCount(4, $vars);
        $this->assertArrayHasKey('value1', $vars);
        $this->assertArrayHasKey('value2', $vars);
        $this->assertArrayHasKey('someValue', $vars);
        $this->assertArrayHasKey('notSoSpecial', $vars);
    }
}
