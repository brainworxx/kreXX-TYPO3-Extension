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

namespace Brainworxx\Includekrexx\Plugins\AimeosDebugger\GetterAnalyser;

use Brainworxx\Includekrexx\Plugins\AimeosDebugger\AbstractAimeosHelper;
use Brainworxx\Includekrexx\Plugins\AimeosDebugger\ConstInterface;
use Brainworxx\Krexx\Analyse\Getter\GetterInterface;
use Brainworxx\Krexx\Service\Factory\Pool;
use Brainworxx\Krexx\Service\Reflection\ReflectionClass;
use ReflectionMethod;

class AimeosGetter extends AbstractAimeosHelper implements GetterInterface, ConstInterface
{
    protected bool $foundSomething = false;

    /**
     * The names of the internal storages if Aimeos items.
     *
     * @var string[]
     */
    protected array $aimeosDataStorages = [
        self::AIMEOS_B_DATA,
        self::AIMEOS_DATA,
        self::AIMEOS_VALUES
    ];

    /**
     * Inject the pool.
     *
     * @param \Brainworxx\Krexx\Service\Factory\Pool $pool
     */
    public function __construct(protected Pool $pool)
    {
    }

    public function retrieveIt(
        ReflectionMethod $reflectionMethod,
        ReflectionClass $reflectionClass,
        string $currentPrefix
    ): mixed {
        $this->foundSomething = false;
        if (!$reflectionMethod->isUserDefined()) {
            // We can not retrieve anything from this method, as it is not user defined.
            // Early return.
            return null;
        }

        $values = $this->retrieveValueArray(
            reflectionClass: $reflectionClass,
            reflectionMethod: $reflectionMethod
        );
        if (empty($values)) {
            // There is nothing to retrieve here.
            // Not-so-Early return.
            return '';
        }
        $possibleKey = $this->retrievePossibleKey(methodName: $reflectionMethod->name);
        foreach ($values as $key => $possibleResult) {
            $keyParts = explode(separator: '.', string: $key);
            if ($keyParts[count($keyParts) - 1] === $possibleKey) {
                // We've got ourselves a result.
                $this->foundSomething = true;
                return $possibleResult;
            }
        }

        return null;
    }

    /**
     * Retrieve the possible key of the return value from the getter name.
     *
     * @param string $methodName
     *   The name og the getter method.
     *
     * @return string
     *   The possible key.
     */
    protected function retrievePossibleKey(string $methodName): string
    {
        $possibleKey = strtolower(string: substr(string: $methodName, offset: 3));

        // Not all stored data keys can be derived directly from the getter name.
        if ($possibleKey === 'timemodified') {
            $possibleKey = 'mtime';
        } elseif ($possibleKey === 'timecreated') {
            $possibleKey = 'ctime';
        }

        return $possibleKey;
    }

    /**
     * Retrieve the data array from the class.
     *
     * @param \Brainworxx\Krexx\Service\Reflection\ReflectionClass $reflectionClass
     * @param \ReflectionMethod $reflectionMethod
     *   The reflection of the getter we are analysing.
     *
     * @return array
     *   The values array from the class.
     */
    protected function retrieveValueArray(ReflectionClass $reflectionClass, ReflectionMethod $reflectionMethod): array
    {
        $result = [];
        // Retrieve the value array from the class.
        // Everything sits in a private array, so we do not need to walk
        // through the whole class structure.
        $data = $reflectionClass->getData();
        $reflectionClass = $reflectionMethod->getDeclaringClass();

        foreach ($this->aimeosDataStorages as $propertyName) {
            $value = $this->retrieveProperty(
                reflectionClass: $reflectionClass,
                objectName: $propertyName,
                object: $data
            );
            if (is_array(value: $value)) {
                $result = array_merge($result, $value);
            }
        }

        // Read the sourcecode into a string.
        // Clean it up.
        $sourcecode = str_replace(
            ['(int)', '(string)', '(float)', '(bool)'],
            '',
            $this->pool->fileService->readFile(
                filePath: $reflectionMethod->getFileName(),
                readFrom: $reflectionMethod->getStartLine(),
                readTo: $reflectionMethod->getEndLine()
            )
        );
        // Parse the code via regex, and retrieve default values.
        preg_match(
            pattern: "/this->get\(\s*'([^']*)',\s*([0-9]+)\s*\);/",
            subject: $sourcecode,
            matches: $matches
        );
        if (count(value: $matches) === 3 && empty($result[$matches[1]])) {
            $result[$matches[1]] = trim(string: $matches[2], characters: '"\'');
        }

        return $result;
    }

    /**
     * Check if we have found a result.
     *
     * @return bool
     *   True if we have found a result, false otherwise.
     */
    public function hasResult(): bool
    {
        return $this->foundSomething;
    }
}
