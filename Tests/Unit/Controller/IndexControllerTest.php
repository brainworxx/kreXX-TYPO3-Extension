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
use Brainworxx\Includekrexx\Tests\Helpers\ModuleTemplate14;
use Brainworxx\Krexx\Krexx;
use Brainworxx\Includekrexx\Tests\Helpers\ModuleTemplate;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Core\ApplicationContext;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Http\ResponseFactory;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Extbase\Mvc\Exception\StopActionException;
use TYPO3\CMS\Extbase\Mvc\Exception\UnsupportedRequestTypeException;
use TYPO3\CMS\Fluid\View\AbstractTemplateView;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(IndexController::class, 'dispatchAction')]
#[CoversMethod(AbstractController::class, 'dispatchFile')]
#[CoversMethod(IndexController::class, 'saveAction')]
#[CoversMethod(AbstractController::class, 'retrieveKrexxMessages')]
#[CoversMethod(Settings::class, 'prepareFileName')]
#[CoversMethod(IndexController::class, 'indexAction')]
#[CoversMethod(AbstractController::class, 'checkProductiveSetting')]
#[CoversMethod(AbstractController::class, 'moduleTemplateRender')]
#[CoversMethod(IndexController::class, '__construct')]
class IndexControllerTest extends AbstractHelper
{
    protected const NO_MORE_MESSAGES = 'No more messages here.';
    protected const CONTROLLER_NAMESPACE = '\\Brainworxx\\Includekrexx\\Controller\\';
    protected const REDIRECT_MESSAGE = 'We did have an redirect here.';

    protected $indexController;

    /**
     * Creating a new controller instance.
     */
    public function setUp(): void
    {
        parent::setUp();

        $configMock = $this->createMock(Configuration::class);
        $formConfigMock = $this->createMock(FormConfiguration::class);
        $settings = $this->createMock(Settings::class);
        $pageRenderer = $this->createMock(PageRenderer::class);
        $iconFactory = $this->createMock(IconFactory::class);
        $codeExamples = $this->createMock(CodeExamples::class);
        $access = $this->createMock(AccessCheck::class);
        $access->method('hasAccess')
            ->willReturn(true);

        $this->indexController = new IndexController($settings, $access);
        $this->indexController->injectConfiguration($configMock);
        $this->indexController->injectFormConfiguration($formConfigMock);
        $this->indexController->injectCodeExamples($codeExamples);
        $this->indexController->injectPageRenderer($pageRenderer);
        $this->indexController->injectIconFactory($iconFactory);
    }

    /**
     * Normal test of the index action.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testIndexAction()
    {
        $jsCssFileContent = 'file content';

        $fileGetContents =  $this->getFunctionStub(static::CONTROLLER_NAMESPACE, 'file_get_contents');
        $fileGetContents->willReturn($jsCssFileContent);

        // Prepare a BE user.
        $this->mockBeUser();

        // Prepare a productive setting.
        $contextMock = $this->createMock(ApplicationContext::class);
        $contextMock->expects($this->once())
            ->method('isProduction')
            ->willReturn(true);
        $this->setValueByReflection('context', $contextMock, Environment::class);

        // Prepare a message from kreXX.
        $messageFromKrexx = 'some key';
        Krexx::$pool->messages->addMessage($messageFromKrexx);

        // Prepare the model
        $settingsModel = new Settings();

        // Mock the view.
        $viewMock = $this->createMock(ModuleTemplate14::class);

        $moduleTemplateMock = $this->createMock(ModuleTemplate::class);
        $moduleTemplateMock->expects($this->exactly(1))
            ->method('assignMultiple');


        // Prepare the collectors
        $configurationMock = $this->createMock(Configuration::class);
        $configFeMock = $this->createMock(FormConfiguration::class);
        $configurationMock->expects($this->once())
            ->method('assignData')
            ->with($moduleTemplateMock);
        $configFeMock->expects($this->once())
            ->method('assignData')
            ->with($moduleTemplateMock);
        $pageRenderer = $this->createMock(PageRenderer::class);
        $codeExamples = $this->createMock(CodeExamples::class);
        $codeExamples->expects($this->once())
            ->method('assignData')
            ->with($moduleTemplateMock);
        $access = $this->createMock(AccessCheck::class);
        $access->method('hasAccess')
            ->willReturn(true);

        // Inject it, like there is no tomorrow.
        $iconFactory = $this->createMock(IconFactory::class);
        $this->indexController = new IndexController($settingsModel, $access);
        $this->indexController->injectConfiguration($configurationMock);
        $this->indexController->injectFormConfiguration($configFeMock);
        $this->indexController->injectCodeExamples($codeExamples);
        $this->indexController->injectPageRenderer($pageRenderer);
        $this->indexController->injectIconFactory($iconFactory);

        $this->setValueByReflection('moduleTemplate', $moduleTemplateMock, $this->indexController);
        $this->indexController->injectResponseFactory(new ResponseFactory());

        $this->initFlashMessages($this->indexController);
        $this->setValueByReflection('view', $viewMock, $this->indexController);

        // Run it through like a tunnel on a marathon route.
        $this->simulatePackage('includekrexx', 'includekrexx/');
        $this->indexController->indexAction();

        // Test for the kreXX messages.
        $this->assertEquals(
            'debugpreset.warning.message',
            $this->flashMessageQueue->getMessages()[0]->getMessage(),
            'Simulation productive settings.'
        );
        $this->assertEquals(
            $messageFromKrexx,
            $this->flashMessageQueue->getMessages()[1]->getMessage(),
            'A message from kreXX'
        );
        $this->assertArrayNotHasKey(2, $this->flashMessageQueue->getMessages(), static::NO_MORE_MESSAGES);
    }

    /**
     * Test the file writing with an error.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testSaveActionError()
    {
        $this->mockBeUser();

        $this->initFlashMessages($this->indexController);
        $this->prepareRedirect($this->indexController);

        $iniContent = 'oh joy, even more settings . . .';
        $pathParts = pathinfo(Krexx::$pool->config->getPathToConfigFile());
        $configFilePath = $pathParts['dirname'] . DIRECTORY_SEPARATOR . $pathParts['filename'] . '.json';

        $settingsMock = $this->createMock(Settings::class);
        $settingsMock->expects($this->once())
            ->method('generateContent')
            ->willReturn($iniContent);
        $settingsMock->expects($this->once())
            ->method('prepareFileName')
            ->willReturn($configFilePath);

        $filePutContentsMock = $this->getFunctionMock(static::CONTROLLER_NAMESPACE, 'file_put_contents');
        $filePutContentsMock->expects($this->once())
            ->with($configFilePath, $iniContent)
            ->willReturn(false);

        $this->indexController->saveAction($settingsMock);
        $this->assertEquals(
            'file.not.writable',
            $this->flashMessageQueue->getMessages()[0]->getMessage(),
            'Expecting the success message here.'
        );
    }

    /**
     * Test the save action without settings.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testSaveActionWithoutSettings()
    {
        $this->mockBeUser();
        $this->prepareRedirect($this->indexController);

        $result = $this->indexController->saveAction();
        $this->assertInstanceOf(RedirectResponse::class, $result);
    }

    /**
     * Testing the saving of the ini file.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testSaveAction()
    {
        $this->mockBeUser();

        $this->initFlashMessages($this->indexController);
        $this->prepareRedirect($this->indexController);

        $iniContent = 'oh joy, even more settings . . .';
        $pathParts = pathinfo(Krexx::$pool->config->getPathToConfigFile());
        $configFilePath = $pathParts['dirname'] . DIRECTORY_SEPARATOR . $pathParts['filename'] . '.json';

        $settingsMock = $this->createMock(Settings::class);
        $settingsMock->expects($this->once())
            ->method('generateContent')
            ->willReturn($iniContent);
        $settingsMock->expects($this->once())
            ->method('prepareFileName')
            ->willReturn($configFilePath);

        $filePutContentsMock = $this->getFunctionMock(static::CONTROLLER_NAMESPACE, 'file_put_contents');
        $filePutContentsMock->expects($this->once())
            ->with($configFilePath, $iniContent)
            ->willReturn(true);

        try {
            $exceptionWasThrown = !empty($this->indexController->saveAction($settingsMock));
        } catch (UnsupportedRequestTypeException) {
            // We expect this one.
            $exceptionWasThrown = true;
        } catch (StopActionException) {
            // We expect this one.
            $exceptionWasThrown = true;
        }
        $this->assertTrue($exceptionWasThrown, static::REDIRECT_MESSAGE);

        $this->assertEquals(
            'save.success.text',
            $this->flashMessageQueue->getMessages()[0]->getMessage(),
            'Expecting the success message here.'
        );
        $this->assertArrayNotHasKey(1, $this->flashMessageQueue->getMessages(), static::NO_MORE_MESSAGES);
    }

    /**
     * Testing the normal dispatching of a file.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testDispatchAction()
    {
        $this->mockBeUser();

        // Use the files inside the fixture folder.
        $this->setValueByReflection(
            'directories',
            ['log' => __DIR__ . '/../../Fixtures/'],
            \Krexx::$pool->config
        );

        $this->expectOutputString('Et dico vide nec, sed in mazim phaedrum voluptatibus. Eum clita meliore tincidunt ei, sed utinam pertinax theophrastus ad. Porro quodsi detracto ea pri. Et vis mollis voluptaria. Per ut saperet intellegam.');

        // Prevent the dispatcher from doing something stupid.
        $headerMock = $this->getFunctionMock(static::CONTROLLER_NAMESPACE, 'header');
        $headerMock->expects($this->exactly(2));
        $this->getFunctionMock(static::CONTROLLER_NAMESPACE, 'ob_flush');
        $this->getFunctionMock(static::CONTROLLER_NAMESPACE, 'flush');

        $serverRequestMock = $this->createMock(ServerRequest::class);
        $request = [
            'tx_includekrexx_tools_includekrexxkrexxconfiguration' => ['id' => 123458]
        ];
        $serverRequestMock->expects($this->once())
            ->method('getQueryParams')
            ->willReturn($request);

        $this->indexController->dispatchAction($serverRequestMock);
    }

    /**
     * Testing every action with no access.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testNoAccess()
    {
        $access = new AccessCheck();
        $settings = $this->createMock(Settings::class);
        $indexController = new IndexController($settings, $access);

        $result = $indexController->indexAction();
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(403, $result->getStatusCode());

        $result = $indexController->dispatchAction($this->createMock(ServerRequest::class));
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(403, $result->getStatusCode());

        $result = $indexController->saveAction($settings);
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(403, $result->getStatusCode());
    }
}
