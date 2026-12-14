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

namespace Brainworxx\Krexx\Tests\Unit\Service\Factory;

use Brainworxx\Krexx\Analyse\Model;
use Brainworxx\Krexx\Krexx;
use Brainworxx\Krexx\Service\Factory\AbstractFactory;
use Brainworxx\Krexx\Service\Factory\Pool;
use Brainworxx\Krexx\Service\Plugin\Registration;
use Brainworxx\Krexx\Service\Reflection\ReflectionClass;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use stdClass;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(AbstractFactory::class, 'retrieveErrorCallback')]
#[CoversMethod(AbstractFactory::class, '__construct')]
#[CoversMethod(AbstractFactory::class, 'createPool')]
#[CoversMethod(AbstractFactory::class, 'getServer')]
#[CoversMethod(AbstractFactory::class, 'getGlobals')]
#[CoversMethod(AbstractFactory::class, 'createClass')]
#[CoversMethod(AbstractFactory::class, 'createReflection')]
class AbstractFactoryTest extends AbstractHelper
{
    /**
     * {@inheritDoc}
     */
    protected function tearDown(): void
    {
        // Remove a sdtClass, which may replace the pool.
        Krexx::$pool = null;
        $this->setValueByReflection('rewriteList', [], Registration::class);
        Pool::createPool();

        parent::tearDown();
    }

    /**
     * Test the creation of a reflection class.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testCreateReflection(): void
    {
        $reflection = Krexx::$pool->createReflection(stdClass::class);
        $this->assertInstanceOf(ReflectionClass::class, $reflection);
        $this->assertSame(stdClass::class, $reflection->getName());

        // Test the creation of a reflection class with a rewrite.
        // This is an eval'd class, I am too lazy to create a real one, so we will just mock it.
        $reflectionMock = $this->createMock(ReflectionClass::class);
        Krexx::$pool->rewrite[ReflectionClass::class] = $reflectionMock::class;
        $reflection = Krexx::$pool->createReflection(stdClass::class);
        $this->assertInstanceOf($reflectionMock::class, $reflection);
    }

    /**
     * Testing the creation of a class with and without rewrites.
     */
    public function testCreateClass(): void
    {

        $this->assertInstanceOf(
            stdClass::class,
            Krexx::$pool->createClass(stdClass::class)
        );

        Krexx::$pool->rewrite[stdClass::class] = Model::class;
        $this->assertInstanceOf(
            Model::class,
            Krexx::$pool->createClass(stdClass::class)
        );
    }

    /**
     * Test the retrieval of the super variable globals.
     */
    public function testGetGlobals(): void
    {
        $this->assertSame($GLOBALS, Krexx::$pool->getGlobals());
        $this->assertSame($GLOBALS['_ENV'], Krexx::$pool->getGlobals('_ENV'));
    }

    /**
     * Test the retrieval of the superglobal SERVER.
     */
    public function testGetServer(): void
    {
        $this->assertSame($GLOBALS['_SERVER'], Krexx::$pool->getServer());
    }

    /**
     * Test the creation of a new pool.
     */
    public function testCreatePool(): void
    {
        // Pool already exists, test do nothing.
        $oldPool = Krexx::$pool;
        AbstractFactory::createPool();
        $this->assertSame($oldPool, Krexx::$pool);

        // Pool is gone, create a new one.
        Krexx::$pool = null;
        Registration::addRewrite('SomeClass', 'RewriteClass');
        AbstractFactory::createPool();
        $this->assertNotSame($oldPool, Krexx::$pool);
         // Test the retrieval of the rewrites.
        $this->assertEquals(
            ['SomeClass' => 'RewriteClass'],
            Krexx::$pool->rewrite
        );

        // Pool is gone, create a rewrite for it
        Registration::addRewrite(Pool::class, \Brainworxx\Krexx\Tests\Helpers\Pool::class);
        Krexx::$pool = null;
        AbstractFactory::createPool();
        $this->assertInstanceOf(\Brainworxx\Krexx\Tests\Helpers\Pool::class, Krexx::$pool);
    }

    /**
     * Test the retrieval of the error callback, as well as running it.
     */
    public function testRetrieveErrorCallback(): void
    {
        $pool = new Pool();
        $callback = $pool->retrieveErrorCallback();
        $this->assertTrue($callback(1234, 'Barf!'), 'Must do nothing, and return TRUE');
    }
}
