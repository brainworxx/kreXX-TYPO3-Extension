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

namespace Brainworxx\Includekrexx\Tests\Unit\Service;

use Brainworxx\Includekrexx\Controller\ControllerConstInterface;
use Brainworxx\Includekrexx\Service\AccessCheck;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use PHPUnit\Framework\Attributes\CoversMethod;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

#[CoversMethod(AccessCheck::class, 'hasAccess')]
#[CoversMethod(AccessCheck::class, 'generateResponse')]
class AccessCheckTest extends AbstractHelper
{
    public function testHasAccess()
    {
        $accessCheck = new AccessCheck();

        $this->assertFalse(
            $accessCheck->hasAccess(),
            'Without any configuration, we should not have access to anything'
        );

        $backendUserAuth = $this->createMock(BackendUserAuthentication::class);
        $backendUserAuth->expects($this->once())
            ->method('check')
            ->willReturn(true);
        $GLOBALS[ControllerConstInterface::BE_USER] = $backendUserAuth;

        $this->assertTrue(
            $accessCheck->hasAccess(),
            'With a valid backend user, we should have access to everything'
        );
    }

    public function testGenerateResponse()
    {
        $accessCheck = new AccessCheck();
        $response = $accessCheck->generateResponse();

        $this->assertEquals(403, $response->getStatusCode(), 'Response should have a 403 status code');
    }
}
