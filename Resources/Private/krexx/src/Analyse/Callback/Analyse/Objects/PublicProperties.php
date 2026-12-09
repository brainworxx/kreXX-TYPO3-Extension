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

namespace Brainworxx\Krexx\Analyse\Callback\Analyse\Objects;

use Brainworxx\Krexx\Service\Factory\Pool;
use Brainworxx\Krexx\Service\Reflection\HiddenProperty;
use Brainworxx\Krexx\Service\Reflection\UndeclaredProperty;
use Brainworxx\Krexx\Service\Reflection\ReflectionClass;
use ReflectionProperty;

/**
 * Analysis of public properties.
 *
 * @uses mixed data
 *   The class we are currently analysing.
 * @uses \Brainworxx\Krexx\Service\Reflection\ReflectionClass ref
 *   A reflection of the class we are currently analysing.
 */
class PublicProperties extends AbstractObjectAnalysis
{
    /**
     * Inject the pool.
     *
     * @param Pool $pool
     */
    public function __construct(protected Pool $pool)
    {
    }

    /**
     * Dump all public properties.
     *
     * @return string
     *   The generated HTML markup.
     */
    public function callMe(): string
    {
        $output = $this->dispatchStartEvent();

        /** @var ReflectionClass $ref */
        $ref = $this->parameters[static::PARAM_REF];
        $data = $ref->getData();
        $publicProps = [];

        // Adding undeclared public properties to the dump.
        // Those are properties which are not visible with
        // ReflectionProperty::IS_PUBLIC
        // but are in get_object_vars
        //
        // 1. Make a list of all properties
        // 2. Remove those that are listed in
        // ReflectionProperty::IS_PUBLIC
        //
        // What is left are those special properties that were dynamically
        // set during runtime, but were not declared in the class.
        foreach ($ref->getProperties(filter: ReflectionProperty::IS_PUBLIC) as $refProp) {
            $publicProps[$refProp->name] = $refProp;
        }

        $refProps = $this->handleUndeclaredProperties(data: $data, publicProps: $publicProps, ref: $ref);
        if ($refProps === []) {
            return $output;
        }

        usort(array:$refProps, callback: [$this, static::REFLECTION_SORTING]);
        // Adding an HR to reflect that the following stuff are not public
        // properties any more.
        return $output .
            $this->getReflectionPropertiesData(refProps: $refProps, ref: $ref) .
            $this->pool->render->renderSingeChildHr();
    }

    /**
     * Handle the dynamic (undeclared) properties.
     *
     * Also: Take care of the \DateTime properties anomaly.
     *
     * @param object $data
     * @param ReflectionProperty[] $publicProps
     * @param ReflectionClass $ref
     * @return array
     */
    protected function handleUndeclaredProperties(
        object $data,
        array $publicProps,
        ReflectionClass $ref
    ): array {
        // For every not-declared property, we add another reflection.
        // Those are simply added during runtime
        foreach (array_keys(array: array_diff_key($ref->getObjectVars(), $publicProps)) as $key) {
            $publicProps[$key] = new UndeclaredProperty(declaringClass: $ref, propertyName: $key);
        }

        // Test for hidden properties
        $missingProperties = [];
        foreach (HiddenProperty::HIDDEN_LIST as $className => $propertyNames) {
            if ($data instanceof $className) {
                $missingProperties = array_diff($propertyNames, $publicProps);
                break;
            }
        }

        foreach ($missingProperties as $propertyName) {
            $publicProps[$propertyName] = new HiddenProperty(declaringClass: $ref, propertyName: $propertyName);
        }

        return $publicProps;
    }
}
