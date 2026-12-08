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

namespace Brainworxx\Includekrexx\Tests\Unit\Plugins\FluidDebugger\Rewrites\Code;

use Brainworxx\Includekrexx\Plugins\FluidDebugger\Rewrites\Code\Connectors;
use Brainworxx\Krexx\Analyse\Code\ConnectorsEnum;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(Connectors::class, 'getConnectorRight')]
#[CoversMethod(Connectors::class, '__construct')]
class ConnectorsTest extends AbstractHelper
{
    /**
     * Test the update of the connectors array.
     */
    public function testConstruct()
    {
        $expected = new \WeakMap();
        $expected[ConnectorsEnum::Nothing] = ['', ''];
        $expected[ConnectorsEnum::Method] = ['.', '(@param@)'];
        $expected[ConnectorsEnum::StaticMethod] = ['.', '(@param@)'];
        $expected[ConnectorsEnum::NormalArray] = ['.', ''];
        $expected[ConnectorsEnum::AssociativeArray] = ['.', ''];
        $expected[ConnectorsEnum::Constant] = ['.', ''];
        $expected[ConnectorsEnum::NormalProperty] = ['.', ''];
        $expected[ConnectorsEnum::StaticProperty] = ['.', ''];
        $expected[ConnectorsEnum::SpecialCharsProperty] = ['.', ''];

        $connector = new Connectors(\Krexx::$pool);

        $this->assertEquals($expected, $this->retrieveValueByReflection('connectors', $connector));
    }

    /**
     * Test the handling of the do-nothing approach.
     */
    public function testGetConnectorRight()
    {
        $connector = new Connectors(\Krexx::$pool);
        $this->assertEquals('', $connector->getConnectorRight(42));

        // And now with some parameters.
        $connector->setParameters('whatever');
        $connector->setType(ConnectorsEnum::Method);
        $this->assertEquals('(whatever)', $connector->getConnectorRight(42));
    }
}
