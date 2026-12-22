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

namespace Brainworxx\Krexx\Tests\Unit\Analyse\Callback\Analyse\Objects;

use Brainworxx\Krexx\Analyse\Model;
use Brainworxx\Krexx\Analyse\Callback\Analyse\Objects\Meta;
use Brainworxx\Krexx\Krexx;
use Brainworxx\Krexx\Service\Flow\Emergency;
use Brainworxx\Krexx\Service\Flow\Recursion;
use Brainworxx\Krexx\Tests\Fixtures\AbstractFixture;
use Brainworxx\Krexx\Tests\Fixtures\AttributeFixture;
use Brainworxx\Krexx\Tests\Fixtures\ComplexMethodFixture;
use Brainworxx\Krexx\Tests\Fixtures\EmptyInterfaceFixture;
use Brainworxx\Krexx\Tests\Fixtures\FinalFixture;
use Brainworxx\Krexx\Tests\Fixtures\InterfaceFixture;
use Brainworxx\Krexx\Tests\Fixtures\MethodsFixture;
use Brainworxx\Krexx\Tests\Fixtures\MultitraitFixture;
use Brainworxx\Krexx\Tests\Fixtures\SimpleFixture;
use Brainworxx\Krexx\Tests\Helpers\AbstractHelper;
use Brainworxx\Krexx\Tests\Helpers\RenderNothing;
use Brainworxx\Krexx\Service\Reflection\ReflectionClass;
use DateTime;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversMethod(Meta::class, 'callMe')]
#[CoversMethod(Meta::class, 'generateDomIdFromClassname')]
#[CoversMethod(Meta::class, 'analyseMeta')]
#[CoversMethod(Meta::class, 'generateMetaData')]
#[CoversMethod(Meta::class, 'generateName')]
#[CoversMethod(Meta::class, '__construct')]
class MetaTest extends AbstractHelper
{
    /**
     * @var string
     */
    protected $startEvent = 'Brainworxx\\Krexx\\Analyse\\Callback\\Analyse\\Objects\\Meta::callMe::start';

    /**
     * @var string
     */
    protected $recursionEvent = 'Brainworxx\\Krexx\\Analyse\\Callback\\Analyse\\Objects\\Meta::recursion';

    /**
     * @var string
     */
    protected $endEvent = 'Brainworxx\\Krexx\\Analyse\\Callback\\Analyse\\Objects\\Meta::analysisEnd';

    /**
     * Test if the __construct injects the pool.
     */
    public function testConstruct(): void
    {
        $object = new Meta(Krexx::$pool);

        $this->assertSame(Krexx::$pool, $this->retrieveValueByReflection('pool', $object));
    }

    /**
     * Test the recursion handling.
     */
    public function testCallMeRecursion(): void
    {
        $meta = new Meta(Krexx::$pool);
        // Setup a fixture
        $ref = Krexx::$pool->createReflection(SimpleFixture::class);

        $expectedDomId = 'k42_c_' . md5(SimpleFixture::class);

        // Test for the events
        $this->mockEventService(
            [$this->startEvent, $meta],
            [$this->recursionEvent, $meta]
        );

        // Test the Dom Id generation.
        $emergencyMock = $this->createMock(Emergency::class);
        $emergencyMock->expects($this->once())
            ->method('getKrexxCount')
            ->willReturn(42);
        Krexx::$pool->emergencyHandler = $emergencyMock;

        // Make sure that we are testing a recursion.
        $recursionMock = $this->createMock(Recursion::class);
        $recursionMock->expects($this->once())
            ->method('isInMetaHive')
            ->with($expectedDomId)
            ->willReturn(true);
        Krexx::$pool->recursionHandler = $recursionMock;

        // Short circuit the rendering process.
        $renderNothing = new RenderNothing(Krexx::$pool);
        Krexx::$pool->render = $renderNothing;

        $metaName = 'some name';
        $parameters = [
            $meta::PARAM_REF => $ref,
            $meta::PARAM_META_NAME => $metaName
        ];
        $meta->setParameters($parameters)->callMe();

        // Retrieve the model and test the results.
        /** @var Model $model */
        $model = $renderNothing->model['renderRecursion'][0];
        $this->assertEquals($expectedDomId, $model->getDomid());
        $this->assertEquals($metaName, $model->getName());
        $this->assertEquals($metaName, $model->getNormal());
        $this->assertEquals(['classInternals'], $model->getTypes());
    }

    /**
     * Test the recursion handling with lazy ghost objects.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testCallMeLazy()
    {
        if (!method_exists(\ReflectionClass::class, 'getLazyInitializer')) {
            $this->markTestSkipped('Lazy ghost not supported in this PHP version.');
        }

        $meta = new Meta(Krexx::$pool);
        $reflection = new \ReflectionClass(SimpleFixture::class);
        $ref = Krexx::$pool->createReflection($reflection->newLazyGhost(
            initializer: function (object $proxy, string $method, array $parameters, &$initializer) {
                $initializer = null;
            }
        ));

        // We do not set any DOM ID here, because we add the lazy callback to
        // the output.
        $expectedDomId = '';
        // Test for the events
        $this->mockEventService(
            [$this->startEvent, $meta],
            [$this->recursionEvent, $meta]
        );

        $this->mockEmergencyHandler();

        // Make sure that we are testing a recursion.
        $recursionMock = $this->createMock(Recursion::class);
        $recursionMock->expects($this->once())
            ->method('isInMetaHive')
            ->with($expectedDomId)
            ->willReturn(true);
        Krexx::$pool->recursionHandler = $recursionMock;

        // Short circuit the rendering process.
        $renderNothing = new RenderNothing(Krexx::$pool);
        Krexx::$pool->render = $renderNothing;

        $metaName = 'some name';
        $parameters = [
            $meta::PARAM_REF => $ref,
            $meta::PARAM_META_NAME => $metaName
        ];
        $meta->setParameters($parameters)->callMe();
    }

    /**
     * Test the start of the meta analysis.
     */
    public function testCallMe(): void
    {
        $meta = new Meta(Krexx::$pool);

        // Setup a fixture
        $ref = Krexx::$pool->createReflection(ComplexMethodFixture::class);
        $expectedDomId = 'k42_c_' . md5(ComplexMethodFixture::class);

        // Test for the events
        $this->mockEventService(
            [$this->startEvent, $meta],
            [$this->endEvent, $meta]
        );

        // Test the Dom Id generation.
        $emergencyMock = $this->createMock(Emergency::class);
        $emergencyMock->expects($this->once())
            ->method('getKrexxCount')
            ->willReturn(42);
        Krexx::$pool->emergencyHandler = $emergencyMock;

        // Make sure that we are not testing a recursion.
        $recursionMock = $this->createMock(Recursion::class);
        $recursionMock->expects($this->once())
            ->method('isInMetaHive')
            ->with($expectedDomId)
            ->willReturn(false);
        Krexx::$pool->recursionHandler = $recursionMock;

        // Short circuit the rendering process.
        $renderNothing = new RenderNothing(Krexx::$pool);
        Krexx::$pool->render = $renderNothing;

        $parameters = [
            $meta::PARAM_REF => $ref,
        ];
        $meta->setParameters($parameters)->callMe();

        // Retrieve the model and test the results.
        /** @var Model $model */
        $model = $renderNothing->model['renderExpandableChild'][0];
        $this->assertEquals($expectedDomId, $model->getDomid());
        $this->assertEquals('Meta class data', $model->getName());
        $this->assertEquals(['classInternals'], $model->getTypes());

        // Retrieve the parameters and test them.
        $data = $model->getParameters()[$meta::PARAM_DATA];
        $this->assertEquals(
            'Class Brainworxx\Krexx\Tests\Fixtures\ComplexMethodFixture',
            $data['Classname']
        );
        $this->assertStringContainsString('Just another meaningless class comment.', $data['Comment']);
        $this->assertStringEndsWith(
            DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'Fixtures' .
            DIRECTORY_SEPARATOR . 'ComplexMethodFixture.php in line: 42',
            $data['Declared in']
        );
        $metaInterfaces = 'Interfaces';
        $this->assertArrayHasKey(InterfaceFixture::class, $data[$metaInterfaces]);
        $this->assertArrayNotHasKey(EmptyInterfaceFixture::class, $data[$metaInterfaces]);
        $this->assertCount(1, $data[$metaInterfaces]);
        $this->assertArrayHasKey(MultitraitFixture::class, $data['Traits']);
        $this->assertCount(1, $data['Traits']);
        $this->assertArrayHasKey(MethodsFixture::class, $data['Inherited class']);
        $this->assertCount(1, $data['Inherited class']);
    }

    /**
     * Test the meta analysis with other class types.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testCallMeOthers(): void
    {
        // Make sure that we are not testing a recursion.
        $recursionMock = $this->createMock(Recursion::class);
        $recursionMock->method('isInMetaHive')
            ->willReturn(false);
        Krexx::$pool->recursionHandler = $recursionMock;

        // Short circuit the rendering process.
        $renderNothing = new RenderNothing(Krexx::$pool);
        Krexx::$pool->render = $renderNothing;

        $testCourt = [
            EmptyInterfaceFixture::class => 'Interface ' . EmptyInterfaceFixture::class,
            FinalFixture::class => 'Final Class ' . FinalFixture::class,
            MultitraitFixture::class => 'Trait ' . MultitraitFixture::class,
            AbstractFixture::class => 'Abstract Class ' . AbstractFixture::class,
            DateTime::class => 'Internal Class ' . DateTime::class,
        ];

        $count = 0;
        foreach ($testCourt as $className => $expectation) {
            $meta = new Meta(Krexx::$pool);
            // Set up the fixture.
            $ref = Krexx::$pool->createReflection($className);
            $parameters = [
                $meta::PARAM_REF => $ref,
            ];
            $meta->setParameters($parameters)->callMe();
            /** @var Model $model */
            $model = $renderNothing->model['renderExpandableChild'][$count++];
            $metaResult = $model->getParameters();
            $this->assertEquals($expectation, $metaResult['data']['Classname']);
        }
    }

    /**
     * Test attributes with enums in them. and lots of other stuff in there.
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testCallMeWithAttributes(): void
    {
        // Make sure that we are not testing a recursion.
        $recursionMock = $this->createMock(Recursion::class);
        $recursionMock->method('isInMetaHive')
            ->willReturn(false);
        Krexx::$pool->recursionHandler = $recursionMock;

        // Short circuit the rendering process.
        $renderNothing = new RenderNothing(Krexx::$pool);
        Krexx::$pool->render = $renderNothing;

        // Set up the fixture.
        $meta = new Meta(Krexx::$pool);
        $ref = Krexx::$pool->createReflection(AttributeFixture::class);
        $parameters = [
            $meta::PARAM_REF => $ref,
        ];
        $meta->setParameters($parameters)->callMe();

        /** @var Model $model */
        $model = $renderNothing->model['renderExpandableChild'][0];
        $metaResult = $model->getParameters();

        $expectations = "#[someAttribute]
#[Phobject(
    [
        'validation' => [
            'required' => FALSE,
            'maxFiles' => 1,
            'fileSize' => [
                'minimum' => '0K',
                'maximum' => '2M'
            ],
            'allowedMimeTypes' => [
                0 => 'image/jpeg',
                1 => 'image/png',
                2 => 'image/gif'
            ],
            'imageDimensions' => [
                'maxWidth' => 4096,
                'maxHeight' => 4096
            ]
        ],
        'uploadFolder' => '1:/user_upload/',
        'addRandomSuffix' => TRUE,
        'duplicationBehavior' => 'myInterface',
        'enum' => Brainworxx\Krexx\Tests\Fixtures\SuitEnumFixture::Clubs
    ],
)]
#[Brainworxx\Krexx\Tests\Fixtures\Phobject\Attributes\Stuff(
    'beep',
    NULL,
    123,
    4.56,
    TRUE,
    FALSE,
    [
        0 => 'foo',
        1 => 'bar'
    ],
    'stdClass',
    'DateTime',
    [],
    stdClass::class,
)]";
        $this->assertEquals($expectations, $metaResult['data']['Attributes']);
    }
}
