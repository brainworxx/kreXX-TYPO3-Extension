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

declare(strict_types=1);

namespace Brainworxx\Krexx\Analyse\Callback\Iterate;

use Brainworxx\Krexx\Analyse\Callback\AbstractCallback;
use Brainworxx\Krexx\Analyse\Callback\CallbackConstInterface;
use Brainworxx\Krexx\Analyse\Code\CodegenConstInterface;
use Brainworxx\Krexx\Analyse\Code\CodeGenEnum;
use Brainworxx\Krexx\Analyse\Code\ConnectorsConstInterface;
use Brainworxx\Krexx\Analyse\Comment\Attributes;
use Brainworxx\Krexx\Analyse\Comment\Methods;
use Brainworxx\Krexx\Analyse\Comment\ReturnType;
use Brainworxx\Krexx\Analyse\Declaration\MethodDeclaration;
use Brainworxx\Krexx\Analyse\Model;
use Brainworxx\Krexx\Service\Factory\Pool;
use ReflectionClass;
use ReflectionMethod;

/**
 * Methods analysis methods. Pun not intended.
 *
 * @uses array data
 *   Array of reflection methods.
 * @uses \ReflectionClass ref
 *   Reflection of the class we are analysing.
 */
class ThroughMethods extends AbstractCallback implements
    CallbackConstInterface,
    CodegenConstInterface,
    ConnectorsConstInterface
{
    /**
     * Analysis class for method comments.
     *
     * @var Methods
     */
    protected Methods $commentAnalysis;

    /**
     * The method declaration retriever.
     *
     * @var MethodDeclaration
     */
    protected MethodDeclaration $methodDeclaration;

    /**
     * The return type comment retriever.
     *
     * @var ReturnType
     */
    protected ReturnType $returnType;

    /**
     * Analysis class for method attributes.
     *
     * @var Attributes
     */
    protected Attributes $attributes;

    /**
     * Inject the pool and get the comment analysis online.
     *
     * @param Pool $pool
     */
    public function __construct(protected Pool $pool)
    {
        $this->commentAnalysis = $pool->createClass(classname: Methods::class);
        $this->methodDeclaration = $pool->createClass(classname: MethodDeclaration::class);
        $this->returnType = $pool->createClass(classname: ReturnType::class);
        $this->attributes = $pool->createClass(classname: Attributes::class);
    }

    /**
     * Simply start to iterate through the methods.
     *
     * @return string
     *   The rendered markup.
     */
    public function callMe(): string
    {
        $result = $this->dispatchStartEvent();
        /** @var \Brainworxx\Krexx\Service\Reflection\ReflectionClass $refClass */
        $refClass = $this->parameters[static::PARAM_REF];
        $messages = $this->pool->messages;

        // Deep analysis of the methods.
        /** @var \ReflectionMethod $refMethod */
        foreach ($this->parameters[static::PARAM_DATA] as $refMethod) {
            $declaringClass = $refMethod->getDeclaringClass();
            $methodData = $this->retrieveMethodData(refMethod: $refMethod, refClass: $refClass);

            // Update the reflection method, so an event subscriber can do
            // something with it.
            $this->parameters[static::PARAM_REFLECTION_METHOD] = $refMethod;

            // Render it!
            $result .= $this->pool->render->renderExpandableChild(model: $this->dispatchEventWithModel(
                name: __FUNCTION__ . static::EVENT_MARKER_END,
                model: $this->pool->createClass(classname: Model::class)
                    ->setName(name: $refMethod->name)
                    // Remove the ',' after the last char.
                    ->setConnectorParameters(params: rtrim(
                        string: $this->retrieveParameters(reflectionMethod: $refMethod, methodData: $methodData),
                        characters: ', '
                    ))->setType(type: $this->getDeclarationKeywords(
                        reflectionMethod: $refMethod,
                        declaringClass: $declaringClass,
                        reflectionClass: $refClass
                    ) . $messages->getHelp('methodType'))
                    ->setConnectorType(type: $this->retrieveConnectorType(reflectionMethod: $refMethod))
                    ->addParameter(name: static::PARAM_DATA, value: $methodData)
                    ->setCodeGenType(codeGenType: $refMethod->isPublic() ? CodeGenEnum::Public : null)
                    ->setReturnType(returnType: $methodData[$this->pool->messages->getHelp(key: 'metaReturnType')])
                    ->injectCallback(object: $this->pool->createClass(classname: ThroughMeta::class))
            ));
        }

        return $result;
    }

    /**
     * Retrieve the method analysis data.
     *
     * @param \ReflectionMethod $refMethod
     *   Reflection of the method that we are analysing.
     * @param \ReflectionClass $refClass
     *   Reflection of the class that we are analysing right now.
     *
     * @return array
     *   The collected method data.
     */
    protected function retrieveMethodData(
        ReflectionMethod $refMethod,
        ReflectionClass $refClass
    ): array {
        $messages = $this->pool->messages;
        return [
            // Get the comment from the class, it's parents, interfaces or traits.
            $messages->getHelp(key: 'metaComment') => $this->commentAnalysis
                ->getComment(reflection: $refMethod, reflectionClass: $refClass),
            // Get the method attributes.
            $messages->getHelp(key: 'metaAttributes') => $this->attributes->getAttributes(reflection: $refMethod),
            // Get declaration place.
            $messages->getHelp(key: 'metaDeclaredIn') => $this->methodDeclaration
                ->retrieveDeclaration(reflection: $refMethod),
            // Get the return type.
            $messages->getHelp(key: 'metaReturnType') => $this->returnType
                ->getComment(reflection: $refMethod, reflectionClass: $refClass),
        ];
    }

    /**
     * Retrieve the connector type.
     *
     * @param \ReflectionMethod $reflectionMethod
     *   The reflection method.
     *
     * @return string
     *   The connector type,
     */
    protected function retrieveConnectorType(ReflectionMethod $reflectionMethod): string
    {
        return $reflectionMethod->isStatic() ? static::CONNECTOR_STATIC_METHOD : static::CONNECTOR_METHOD;
    }

    /**
     * Retrieve the parameter data from the reflection method.
     *
     * @param \ReflectionMethod $reflectionMethod
     *   The reflection method.
     * @param array $methodData
     *   The method data so far.
     *
     * @return string
     *   The human-readable parameter list.
     */
    protected function retrieveParameters(ReflectionMethod $reflectionMethod, array $methodData): string
    {
        $paramList = '';
        foreach ($reflectionMethod->getParameters() as $key => $reflectionParameter) {
            ++$key;
            $paramList .= $methodData[$this->pool->messages->getHelp(key: 'metaParamNo') . $key] = $this->pool
                ->codegenHandler->parameterToString(reflectionParameter: $reflectionParameter);
            // We add a comma to the parameter list, to separate them for a
            // better readability.
            $paramList .= ', ';
        }

        return $paramList;
    }

    /**
     * Getting the declaring keywords (and other stuff).
     *
     * @param \ReflectionMethod $reflectionMethod
     *   The reflection of the method that we are analysing.
     * @param \ReflectionClass $declaringClass
     *   The class in witch this method was declared.
     * @param \ReflectionClass $reflectionClass
     *   The class that we are currently analysing.
     *
     * @return string
     *   All declaring keywords + the info if this method was inherited.
     */
    protected function getDeclarationKeywords(
        ReflectionMethod $reflectionMethod,
        ReflectionClass $declaringClass,
        ReflectionClass $reflectionClass
    ): string {
        $messages = $this->pool->messages;
        if ($reflectionMethod->isPublic()) {
            $result = $messages->getHelp(key: 'public');
        } elseif ($reflectionMethod->isProtected()) {
            $result = $messages->getHelp(key: 'protected');
        } else {
            $result = $messages->getHelp(key: 'private');
        }

        $result .= $declaringClass->getName() === $reflectionClass->getName() ? '' :
            ' ' . $messages->getHelp(key: 'inherited');
        $result .= $reflectionMethod->isStatic() ? ' ' . $messages->getHelp(key: 'static') : '';
        $result .= $reflectionMethod->isFinal() ? ' ' . $messages->getHelp(key: 'final') : '';

        return $result;
    }
}
