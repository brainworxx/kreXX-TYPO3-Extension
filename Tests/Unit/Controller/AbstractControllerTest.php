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

namespace Brainworxx\Includekrexx\Tests\Unit\Controller;

use Brainworxx\Includekrexx\Collectors\CodeExamples;
use Brainworxx\Includekrexx\Collectors\Configuration;
use Brainworxx\Includekrexx\Collectors\FormConfiguration;
use Brainworxx\Includekrexx\Controller\AbstractController;
use Brainworxx\Includekrexx\Controller\IndexController;
use Brainworxx\Includekrexx\Domain\Model\Settings;
use Brainworxx\Includekrexx\Service\AccessCheck;
use Brainworxx\Includekrexx\Tests\Helpers\AbstractHelper;
use Brainworxx\Includekrexx\Tests\Helpers\ModuleTemplate14 as ModuleTemplateUnit14;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\DocHeaderComponent;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use Brainworxx\Includekrexx\Tests\Helpers\ModuleTemplateFactory as ModuleTemplateFactoryUnit;
use Brainworxx\Krexx\Krexx;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Core\Page\PageRenderer;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(AbstractController::class, 'initializeAction')]
#[CoversMethod(AbstractController::class, '__construct')]
#[CoversMethod(AbstractController::class, 'addControls')]
#[CoversMethod(AbstractController::class, 'injectIconFactory')]
#[CoversMethod(AbstractController::class, 'injectPageRenderer')]
#[CoversMethod(AbstractController::class, 'injectCodeExamples')]
#[CoversMethod(AbstractController::class, 'injectFormConfiguration')]
#[CoversMethod(AbstractController::class, 'injectConfiguration')]
class AbstractControllerTest extends AbstractHelper
{
    /**
     * Test the creation of the pool and its assigning to the class.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testConstruct()
    {
        $configMock = $this->createMock(Configuration::class);
        $formConfigMock = $this->createMock(FormConfiguration::class);
        $settings = $this->createMock(Settings::class);
        $pageRenderer = $this->createMock(PageRenderer::class);
        $iconFactory = $this->createMock(IconFactory::class);
        $codeExamples = $this->createMock(CodeExamples::class);
        $access = $this->createMock(AccessCheck::class);

        $indexController = new IndexController($settings, $access);
        $indexController->injectConfiguration($configMock);
        $indexController->injectFormConfiguration($formConfigMock);
        $indexController->injectCodeExamples($codeExamples);
        $indexController->injectPageRenderer($pageRenderer);
        $indexController->injectIconFactory($iconFactory);

        $this->assertSame(Krexx::$pool, $this->retrieveValueByReflection('pool', $indexController));
        $this->assertSame($configMock, $this->retrieveValueByReflection('configuration', $indexController));
        $this->assertSame($formConfigMock, $this->retrieveValueByReflection('formConfiguration', $indexController));
        $this->assertSame($settings, $this->retrieveValueByReflection('settingsModel', $indexController));
        $this->assertSame($pageRenderer, $this->retrieveValueByReflection('pageRenderer', $indexController));
        $this->assertSame($iconFactory, $this->retrieveValueByReflection('iconFactory', $indexController));
        $this->assertSame($codeExamples, $this->retrieveValueByReflection('codeExamples', $indexController));
        $this->assertSame($access, $this->retrieveValueByReflection('accessCheck', $indexController));
    }

    /**
     * Test if the initialize action can produce the module template
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testInitializeAction()
    {
        $configMock = $this->createMock(Configuration::class);
        $formConfigMock = $this->createMock(FormConfiguration::class);
        $settings = $this->createMock(Settings::class);
        $pageRenderer = $this->createMock(PageRenderer::class);
        $iconFactory = $this->createMock(IconFactory::class);
        $codeExamples = $this->createMock(CodeExamples::class);
        $access = $this->createMock(AccessCheck::class);

        $indexController = new IndexController($settings, $access);
        $indexController->injectConfiguration($configMock);
        $indexController->injectFormConfiguration($formConfigMock);
        $indexController->injectCodeExamples($codeExamples);
        $indexController->injectPageRenderer($pageRenderer);
        $indexController->injectIconFactory($iconFactory);
        $mtMock = $this->createMock(ModuleTemplateUnit14::class);

        // We are using the ModuleTemplateFactory.
        $mtFactoryMock = $this->createMock(ModuleTemplateFactoryUnit::class);
        $mtFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($mtMock);

        $docHeaderMock = $this->createMock(DocHeaderComponent::class);
        $mtMock->expects($this->once())
            ->method('getDocHeaderComponent')
            ->willReturn($docHeaderMock);
        $buttonBarMock = $this->createMock(ButtonBar::class);
        $docHeaderMock->expects($this->once())
            ->method('getButtonBar')
            ->willReturn($buttonBarMock);
        $buttonBarMock->expects($this->exactly(3))
            ->method('addButton')
            ->willReturnSelf();

        $this->injectIntoGeneralUtility(ModuleTemplateFactory::class, $mtFactoryMock);
        $requestMock = $this->createMock(RequestInterface::class);
        $this->setValueByReflection('request', $requestMock, $indexController);

        $indexController->initializeAction();
    }
}
