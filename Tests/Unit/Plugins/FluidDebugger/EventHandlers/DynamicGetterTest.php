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

namespace Brainworxx\Includekrexx\Tests\Unit\Plugins\FluidDebugger\EventHandlers;

use Brainworxx\Includekrexx\Plugins\FluidDebugger\EventHandlers\GetterRetriever\AbstractGetterRetriever;
use Brainworxx\Includekrexx\Plugins\FluidDebugger\EventHandlers\GetterRetriever\ContentAreaCollectionRetriever;
use Brainworxx\Includekrexx\Plugins\FluidDebugger\EventHandlers\GetterRetriever\ContentBlocksRetriever;
use Brainworxx\Includekrexx\Plugins\FluidDebugger\EventHandlers\GetterRetriever\DomainPageRetriever;
use Brainworxx\Includekrexx\Plugins\FluidDebugger\EventHandlers\GetterRetriever\DomainRecordRetriever;
use Brainworxx\Includekrexx\Plugins\FluidDebugger\EventHandlers\GetterRetriever\FlexFormRetriever;
use Brainworxx\Includekrexx\Plugins\FluidDebugger\EventHandlers\GetterRetriever\RawRecordRetriever;
use Brainworxx\Includekrexx\Plugins\FluidDebugger\EventHandlers\GetterRetriever\SettingsRetriever;
use Brainworxx\Krexx\Analyse\Callback\CallbackConstInterface;
use Brainworxx\Krexx\Analyse\Callback\Iterate\ThroughGetter;
use Brainworxx\Krexx\Krexx;
use Brainworxx\Krexx\Service\Reflection\ReflectionClass;
use Brainworxx\Krexx\Tests\Fixtures\ContainerFixture;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use Brainworxx\Includekrexx\Plugins\FluidDebugger\EventHandlers\DynamicGetter;
use Brainworxx\Krexx\Tests\Helpers\RoutingNothing;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversMethod;
use ReflectionMethod;
use stdClass;
use TYPO3\CMS\Core\Domain\Page;
use TYPO3\CMS\ContentBlocks\DataProcessing\ContentBlockData;
use TYPO3\CMS\ContentBlocks\DataProcessing\ContentBlockGridData;
use TYPO3\CMS\Core\Domain\FlexFormFieldValues;
use TYPO3\CMS\Core\Domain\RawRecord;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Domain\Record\ComputedProperties;
use TYPO3\CMS\Core\Domain\RecordPropertyClosure;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Page\ContentArea;
use TYPO3\CMS\Core\Page\ContentAreaCollection;
use TYPO3\CMS\Core\Page\ContentSlideMode;
use TYPO3\CMS\Core\Settings\Settings;

#[CoversMethod(DynamicGetter::class, 'handle')]
#[CoversMethod(DynamicGetter::class, '__construct')]
#[CoversMethod(DynamicGetter::class, 'removeFromGetter')]
#[CoversMethod(DynamicGetter::class, 'iterateResults')]
#[CoversMethod(ContentBlocksRetriever::class, 'handle')]
#[CoversMethod(DomainRecordRetriever::class, 'handle')]
#[CoversMethod(DomainRecordRetriever::class, '__construct')]
#[CoversMethod(RawRecordRetriever::class, 'handle')]
#[CoversMethod(SettingsRetriever::class, 'handle')]
#[CoversMethod(FlexFormRetriever::class, 'canHandle')]
#[CoversMethod(FlexformRetriever::class, 'handle')]
#[CoversMethod(ContentAreaCollectionRetriever::class, 'handle')]
#[CoversMethod(DomainPageRetriever::class, 'handle')]
#[CoversMethod(AbstractGetterRetriever::class, 'processObjectValues')]
#[CoversMethod(AbstractGetterRetriever::class, 'canHandle')]
class DynamicGetterTest extends AbstractHelper implements CallbackConstInterface
{
    /**
     * Test the setting of the pool.
     */
    public function testConstruct()
    {
        $getter = new DynamicGetter(Krexx::$pool);
        $this->assertEquals(Krexx::$pool, $this->retrieveValueByReflection('pool', $getter));

        foreach ($this->retrieveValueByReflection('retriever', $getter) as $retriever) {
            $this->assertTrue(
                $retriever instanceof AbstractGetterRetriever,
                'The retriever ' .  get_class($retriever) .  '  should implement the GetterRetrieverInterface.'
            );
        }
    }

    public function testHandle()
    {
        if (!class_exists(ContentBlockData::class)) {
            $this->markTestSkipped('ContentBlockData class is not available in this context.');
        }

        $payload = [
            'class' => ContentBlockData::class,
            'method' => 'get',
            'args' => [1],
        ];

        $errorClosure = new RecordPropertyClosure(
            function () {
                throw new \RuntimeException('This is a test error.');
            }
        );
        $troublePayload = [
            'uid' => 1,
            'pid' => 2,
            'error' => $errorClosure,
            'someData' => 'wat'
        ];
        $gridPayload = [
            'someGrid' => new RecordPropertyClosure(
                function () {
                    return [new stdClass(), new stdClass()];
                }
            )
        ];
        $troubleRaw = new RawRecord(1, 2, $troublePayload, new ComputedProperties(), 'unit_test.1');
        $troubleRecord = new Record($troubleRaw, $payload);

        $computedProperties = new ComputedProperties();
        $rawRecord = new RawRecord(1, 2, $payload, $computedProperties, 'unit_test');
        $record = new Record($rawRecord, $payload);
        $contentBlockData = new ContentBlockData($record, 'unit_test');
        $settings = new Settings($payload);
        $flexForm = new FlexFormFieldValues([
            'justAsheet' => [
                'field1' => 'value1',
                'field2' => 'value2',
                'field3' => 'value3'
            ],
            'anotherSheet' => [
                'field3' => 'anotherValue1'
            ]
        ]);

        $testSubjects = [
            // The computed properties are not handled at all.
            \Krexx::$pool->createReflection($computedProperties),
            // The raw record is handled by the RawRecordRetriever.
            \Krexx::$pool->createReflection($rawRecord),
            // The record is handled by the DomainRecordRetriever.
            \Krexx::$pool->createReflection($record),
            // The content block data is handled by the ContentBlocksRetriever.
            \Krexx::$pool->createReflection($contentBlockData),
            // The settings are handled by the SettingsRetriever.
            \Krexx::$pool->createReflection($settings),
            // The trouble record does exactly this, causes trouble.
            \Krexx::$pool->createReflection($troubleRecord),
            // The grid data is handled by the GridDataRetriever.
            \Krexx::$pool->createReflection(new ContentBlockGridData($gridPayload)),
        ];

        // The page record is handled by the DomainPageRetriever in TYPO3 14.0 and higher.
        $page = new Page(['uid' => 1, 'pid' => 2, 'title' => 'Test Page']);
        $testSubjects[] = \Krexx::$pool->createReflection($page);

        if (class_exists(ContentAreaCollection::class)) {
            $contentPayload = [
                'contentArea1' => new ContentArea('', '', 0, ContentSlideMode::None, [], [], [], [new stdClass()]),
            ];
            // The ContentAreaCollection is a special case, because we transform it into
            // an array. We do not test the internal workings of the ContentAreaCollection,
            // we only test if we can get the array out of it.
            $contentAreaCollection = new ContentAreaCollection($contentPayload);
            $testSubjects[] = \Krexx::$pool->createReflection($contentAreaCollection);
        }

        // We do not add the flexform retriever to the list in TYPO3 14.0 and higher,
        // because there was a getter added directly to the FlexFormFieldValues class.
        if (!method_exists($flexForm, 'getSheets')) {
            $testSubjects[] = \Krexx::$pool->createReflection($flexForm);
        }

        $getter = new DynamicGetter(Krexx::$pool);
        /**
         * @var int $key
         * @var ReflectionClass $subject
         */
        foreach ($testSubjects as $key => $subject) {
            $callBack = new ThroughGetter(Krexx::$pool);
            Krexx::$pool->routing = new RoutingNothing(Krexx::$pool);

            $reflectionMethod = new ReflectionMethod(new ContainerFixture(), 'getSomething');
            $getters = [0 => $reflectionMethod];
            $callBack->setParameters([
                CallbackConstInterface::PARAM_REF => $subject,
                CallbackConstInterface::PARAM_NORMAL_GETTER => $getters
            ]);
            $getter->handle($callBack);
            $this->assertEquals(
                $getters,
                $callBack->getParameters()[CallbackConstInterface::PARAM_NORMAL_GETTER],
                $key . ' should have a getter.'
            );
            $result = Krexx::$pool->routing->model;

            $subjectClass = get_class($subject->getData());
            switch ($subjectClass) {
                case ContentBlockData::class:
                    $this->testResultContentBlockData($result);
                    break;
                case ComputedProperties::class:
                    $this->testResultComputedProperties($result);
                    break;
                case Settings::class:
                case Record::class:
                case RawRecord::class:
                    $this->testResultNormal($result);
                    break;

                case ContentBlockGridData::class:
                    $this->testContentBlockGridData($result);
                    break;
                case FlexFormFieldValues::class:
                    $this->assertCount(3, $result);
                    $this->assertEquals('field1', $result[0]->getName());
                    $this->assertEquals('value1', $result[0]->getData());
                    $this->assertEquals('field2', $result[1]->getName());
                    $this->assertEquals('value2', $result[1]->getData());
                    $this->assertEquals('field3', $result[2]->getName());
                    $this->assertNull($result[2]->getData(), 'The field3 is duplicated, so its value must be null.');
                    $messages = Krexx::$pool->messages->getMessages();
                    $this->assertCount(1, $messages, 'There should be one message about the broken flexform.');
                    break;
                case Page::class:
                    $typo3Version = new Typo3Version();
                    if ($typo3Version->getMajorVersion() >= 14) {
                        $this->assertCount(3, $result);
                        $this->assertEquals('uid', $result[0]->getName());
                        $this->assertEquals(1, $result[0]->getData());
                        $this->assertEquals('pid', $result[1]->getName());
                        $this->assertEquals(2, $result[1]->getData());
                        $this->assertEquals('title', $result[2]->getName());
                        $this->assertEquals('Test Page', $result[2]->getData());
                    } else {
                        $this->assertEmpty($result, 'In TYPO3 versions below 14.0 the Page record is not handled.');
                    }
                    break;
                case ContentAreaCollection::class:
                    $this->assertCount(1, $result);
                    $this->assertEquals('contentArea1', $result[0]->getName());
                    $this->assertSame($contentPayload['contentArea1'], $result[0]->getData());
                    break;
                default:
                    $this->fail('Unknown subject class: ' . $subjectClass);
            }
        }
    }

    /**
     * We feed the DynamicGetters with thins that are either unsupported or
     * cause errors. We expect that the DynamicGetter will not throw any exceptions,
     * but will return an empty array instead.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testHandleWithErrors()
    {
        // ContentAreaCollectionRetriever
        $cacRetriever = new ContentAreaCollectionRetriever();
        $wrongSubject = new stdClass();
        $wrongRef = \Krexx::$pool->createReflection($wrongSubject);
        $this->assertSame(
            [],
            $cacRetriever->handle($wrongRef),
            'The ContentAreaCollectionRetriever should return an empty array for unsupported subjects.'
        );
        $cacErrorMock = $this->createMock(ReflectionClass::class);
        $cacErrorMock->expects($this->exactly(2))
            ->method('hasProperty')
            ->willReturn(true);
        $cacErrorMock->method('getData')
            ->willThrowException(new \RuntimeException('This is a test error.'));
        $this->assertSame(
            [],
            $cacRetriever->handle($cacErrorMock),
            'The ContentAreaCollectionRetriever should return an empty array when an exception is thrown.'
        );

        // DomainPageRetriever
        $dpRetriever = new DomainPageRetriever(\Krexx::$pool);
        $this->assertSame(
            [],
            $dpRetriever->handle($wrongRef),
            'The DomainPageRetriever should return an empty array for unsupported subjects.'
        );

        // DomainRecordRetriever
        $drRetriever = new DomainRecordRetriever(\Krexx::$pool);
        $this->assertSame(
            [],
            $drRetriever->handle($wrongRef),
            'The DomainRecordRetriever should return an empty array for unsupported subjects.'
        );
        $refMock = $this->createMock(ReflectionClass::class);
        $refMock->expects($this->exactly(2))
            ->method('hasProperty')
            ->willReturnOnConsecutiveCalls(false, true);
        $rawRecordMock = $this->createMock(RawRecord::class);
        $rawRecordMock->expects($this->once())
            ->method('getFullType')
            ->willThrowException(new \RuntimeException('This is a test error.'));
        $refPropertyMock = $this->createMock(\ReflectionProperty::class);
        $refMock->expects($this->once())
            ->method('retrieveValue')
            ->willReturn($rawRecordMock);
        $refMock->expects($this->once())
            ->method('getProperty')
            ->willReturn($refPropertyMock);

        $this->assertSame(
            [],
            $drRetriever->handle($refMock),
            'The DomainRecordRetriever should return an empty array when an exception is thrown.'
        );

        // Settings retriever
        $settingsRetriever = new SettingsRetriever();
        $this->assertSame(
            [],
            $settingsRetriever->handle($wrongRef),
            'The SettingsRetriever should return an empty array for unsupported subjects.'
        );
    }

    /**
     * @param \Brainworxx\Krexx\Analyse\Model[] $result
     */
    protected function testContentBlockGridData(array $result): void
    {
        $this->assertCount(1, $result);
        $this->assertEquals('someGrid', $result[0]->getName());
        $this->assertCount(2, $result[0]->getData());
        $this->assertInstanceOf(stdClass::class, $result[0]->getData()[0]);
        $this->assertInstanceOf(stdClass::class, $result[0]->getData()[1]);
    }

    /**
     * @param \Brainworxx\Krexx\Analyse\Model[] $result
     */
    protected function testResultContentBlockData(array $result): void
    {
        // The special additional payload from ContentBlockData
        $this->assertEquals('uid', $result[0]->getName());
        $this->assertEquals(1, $result[0]->getData());
        $this->assertEquals('pid', $result[1]->getName());
        $this->assertEquals(2, $result[1]->getData());

        // Our standard payload data
        $this->assertEquals('class', $result[2]->getName());
        $this->assertEquals(ContentBlockData::class, $result[2]->getData());
        $this->assertEquals('method', $result[3]->getName());
        $this->assertEquals('get', $result[3]->getData());
        $this->assertEquals('args', $result[4]->getName());
        $this->assertEquals([1], $result[4]->getData());

        // Additional stuff from the ContentBlockData.
        $this->assertEquals('_name', $result[5]->getName());
        $this->assertEquals('unit_test', $result[5]->getData());
        $this->assertEquals('_grids', $result[6]->getName());
        $this->assertEmpty($result[6]->getData());

        $this->assertFalse(isset($result[7]), 'There should be no seventh element in the result.');
    }

    protected function testResultComputedProperties(array $result): void
    {
        $this->assertEmpty($result, 'The ComputedProperties ComputedProperties can not be handled.');
    }

    protected function testResultNormal(array $result): void
    {
        /** @var \Brainworxx\Krexx\Analyse\Model $model */
        $this->assertEquals('class', $result[0]->getName());
        $this->assertEquals(ContentBlockData::class, $result[0]->getData());
        $this->assertEquals('method', $result[1]->getName());
        $this->assertEquals('get', $result[1]->getData());
        $this->assertEquals('args', $result[2]->getName());
        $this->assertEquals([1], $result[2]->getData());

        if (empty($result[3])) {
            return;
        }

        // Handling the trouble record.
        $this->assertEquals('uid', $result[3]->getName());
        $this->assertEquals(1, $result[3]->getData());
        $this->assertEquals('pid', $result[4]->getName());
        $this->assertEquals(2, $result[4]->getData());
        $this->assertfalse(isset($result[5]), 'There should be no "error" property in the result. As well as no "someData" property.');
    }
}
