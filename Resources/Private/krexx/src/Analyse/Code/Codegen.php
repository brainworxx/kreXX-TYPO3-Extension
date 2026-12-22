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

namespace Brainworxx\Krexx\Analyse\Code;

use Brainworxx\Krexx\Analyse\Callback\CallbackConstInterface;
use Brainworxx\Krexx\Analyse\Declaration\MethodDeclaration;
use Brainworxx\Krexx\Analyse\Model;
use Brainworxx\Krexx\Analyse\Routing\Process\ProcessConstInterface;
use Brainworxx\Krexx\Service\Factory\Pool;
use ReflectionParameter;
use UnitEnum;
use WeakMap;

/**
 * Code generation methods.
 */
class Codegen implements CallbackConstInterface, ProcessConstInterface
{
    /**
     * The equivalent of a stop bit for the code generation.
     *
     * @var string
     */
    public const CODEGEN_STOP_BIT = ';stop;';

    /**
     * The whitelist to decide if we are displaying type hints.
     *
     * @var string[]
     */
    protected const TYPE_HINT_WHITE_LIST = ['->', '::', '[', ']', '(', ')', '.'];

    /**
     * Retrieves the declared method parameters from the declaration.
     *
     * @var MethodDeclaration
     */
    protected MethodDeclaration $methodDeclaration;

    /**
     * Is the code generation allowed? We only allow it during a normal analysis.
     *
     * @var bool
     */
    protected bool $codegenAllowed = false;

    /**
     * We treat the first run of the code generation different, because then we
     * always generate a value.
     *
     * @var bool
     */
    protected bool $firstRun = true;

    /**
     * Code generation lookup table with a static instruction.
     *
     * @var WeakMap
     */
    protected WeakMap $codegenLookup;

    /**
     * Here we count haw often the code generation was disabled.
     *
     * We ony enable it, when it is 0.
     *
     * Background:
     * Some code may disable it, while it is still disabled.
     * When that code part re-enables it, it is not aware that it must not
     * re-enable it, because it was disabled beforehand.
     *
     * @var int
     */
    protected int $disableCount = 0;

    /**
     * Initialises the code generation.
     *
     * @param Pool $pool
     *   The pool, where we store the classes we need.
     */
    public function __construct(protected Pool $pool)
    {
        $this->codegenLookup = $pool->createClass(classname: WeakMap::class);
        $this->codegenLookup[CodeGenEnum::MetaConstants] = Codegen::CODEGEN_STOP_BIT;
        $this->codegenLookup[CodeGenEnum::JsonDecode] = 'json_decode(;firstMarker;)';
        $this->codegenLookup[CodeGenEnum::Base64Decode] = 'base64_decode(;firstMarker;)';

        $pool->codegenHandler = $this;
        $this->methodDeclaration = $pool->createClass(classname: MethodDeclaration::class);
    }

    /**
     * Generates PHP sourcecode.
     *
     * From the 2 connectors and from the name of name/key of the attribute
     * we can generate PHP code to actually reach the corresponding value.
     * This function generates this code.
     *
     * @param Model $model
     *   The model, which hosts all the data we need.
     *
     * @return string
     *   The generated PHP source.
     */
    public function generateSource(Model $model): string
    {
        // Do some early return stuff.
        if (!$this->codegenAllowed) {
            return static::UNKNOWN_VALUE;
        }

        // Handle the first run.
        if ($this->firstRun) {
            // We handle the first one special, because we need to add the original
            // variable name to the source generation.
            // Also, the string is already prepared for code generation, because
            // it comes directly from the source code itself.
            // And of course, there are no connectors.
            $this->firstRun = false;
            $this->addTypeHint(model: $model);
            return $this->pool->encodingService->encodeString(data: (string) $model->getName());
        }

        $type = $model->getCodeGenType();
        $result = '';
        if ($type === CodeGenEnum::Public) {
            // Public methods, debug methods.
            $result = $this->concatenation(model: $model);
        } elseif ($type !== CodeGenEnum::Empty) {
            // We go for the more complicated stuff.
            $result = $this->generateComplicatedStuff(model: $model);
        }

        // I'm not really sure if it is possible to create element names that
        // we need to escape.
        return $this->pool->encodingService->encodeString(data: $result);
    }

    /**
     * Adding the typehint to the model, on the first run.
     *
     * @param Model $model
     */
    protected function addTypeHint(Model $model): void
    {
        if (
            ($name = (string) $model->getName()) === '' || $name === '0'
            || !str_starts_with(haystack: $name, needle: '$')
        ) {
            // There is no name, no need for a hint.
            return;
        }

        if (in_array(needle:  static::TYPE_CLASS, haystack: $model->getTypes(), strict: true)) {
            // We have a class, so we can add a type hint.
            $type = $model->getNormal();
        } else {
            // Stitch together the types, so we can add a type hint.
            $type = implode(' ', $model->getTypes());
        }
        foreach (static::TYPE_HINT_WHITE_LIST as $value) {
            if (str_contains(haystack: $name, needle: $value)) {
                // We are analysing something like:
                // $this->getWhatever();
                // We can not type hint this.
                return;
            }
        }

        $model->addToJson(
            key: $this->pool->messages->getHelp(key: 'metaTypeHint'),
            value: '/** @var ' . $type . ' ' . $name . ' */'
        );
    }

    /**
     * The more obscure stuff for the code generation.
     *
     * @param Model $model
     *   The model, which hosts all the data we need.
     *
     * @return string
     *   The generated PHP source.
     */
    protected function generateComplicatedStuff(Model $model): string
    {
        $type = $model->getCodeGenType();
        if ($type !== null && isset($this->codegenLookup[$type])) {
            return $this->codegenLookup[$type];
        }

        // Define a fallback value.
        $result = static::UNKNOWN_VALUE;

        // And now for the more serious stuff.
        switch ($type) {
            case CodeGenEnum::IteratorToArray:
                $result = 'iterator_to_array(;firstMarker;)' . $this->concatenation(model: $model);
                break;

            case CodeGenEnum::ArrayValuesAccess:
                $result = 'array_values(;firstMarker;)[' . $model->getConnectorParameters() . ']';
                break;

            default:
                if ($this->pool->scope->testModelForCodegen(model: $model)) {
                    // Test if we are inside the scope. Everything within our scope is reachable.
                    $result = $this->concatenation(model: $model);
                }
        }

        return $result;
    }

    /**
     * In case we need to wrap everything until this point into something.
     * Right now, this is not used for PHP, only for Fluid.
     *
     * @return string
     *   Return an empty string.
     */
    public function generateWrapperLeft(): string
    {
        return '';
    }

    /**
     * In case we need to wrap everything until this point into something.
     * Right now, this is not used for PHP, only for Fluid.
     *
     * @return string
     *   Return an empty string.
     */
    public function generateWrapperRight(): string
    {
        return '';
    }

    /**
     * Simple concatenation of all parameters.
     *
     * @param Model $model
     *
     * @return string
     *   The generated code.
     */
    protected function concatenation(Model $model): string
    {
        // We simply add the connectors for public access.
        return $model->getConnectorLeft() .
            $this->pool->encodingService->encodeStringForCodeGeneration(name: $model->getName()) .
            $model->getConnectorRight();
    }

    /**
     * Set, if we are allowed to generate code to reach the stuff inside
     * the analysis.
     *
     * @param bool $bool
     */
    public function setCodegenAllowed(bool $bool): void
    {
        if (!$bool) {
            $this->codegenAllowed = false;
            ++$this->disableCount;
            return;
        }

        --$this->disableCount;
        if ($this->disableCount < 1) {
            $this->codegenAllowed = true;
        }


        if ($this->disableCount < 0) {
            $this->disableCount = 0;
        }
    }

    /**
     * Getter for the allowance of the code generation.
     *
     * @return bool
     */
    public function isCodegenAllowed(): bool
    {
        return $this->codegenAllowed;
    }

    /**
     * Transform a reflection parameter into a human-readable form.
     *
     * @param \ReflectionParameter $reflectionParameter
     *   The reflection parameter we want to wrap.
     *
     * @return string
     *   The parameter data in a human-readable form.
     */
    public function parameterToString(ReflectionParameter $reflectionParameter): string
    {
        // Retrieve the type and the name, without calling a possible autoloader.
        $prefix = '';
        if ($reflectionParameter->isPassedByReference()) {
            $prefix = '&';
        }

        $name = $this->methodDeclaration->retrieveParameterType(reflectionParameter: $reflectionParameter) .
            $prefix . '$' . $reflectionParameter->getName();

        // Retrieve the default value, if available.
        if ($reflectionParameter->isDefaultValueAvailable()) {
            $default = $reflectionParameter->getDefaultValue();
            $name .= ' = ' . $this->translateDefaultValue(default: $default);
        }

        // Escape it, just in case.
        return $this->pool->encodingService->encodeString(data: $name);
    }

    /**
     * Translate the default value into something human-readable.
     *
     * @param mixed $default
     *
     * @return string
     *   The type in a human-readable form.
     */
    protected function translateDefaultValue(mixed $default): string
    {
        if (is_string(value: $default)) {
            $default = '\'' . str_replace(search: '\'', replace: '\\\'', subject: $default) . '\'';
        } elseif (is_array(value: $default)) {
            $default = 'array()';
        } elseif ($default ===  true) {
            $default = 'TRUE';
        } elseif ($default === false) {
            $default = 'FALSE';
        } elseif ($default === null) {
            $default = 'NULL';
        } elseif ($default instanceof UnitEnum) {
            $default = $default::class . '::' . $default->name;
        } elseif (is_object(value: $default)) {
            $default = 'new \\' .  $default::class . '()';
        } else {
            // Not sure if this is even possible, but I'm not taking my chances.
            $default = gettype(value: $default);
        }

        return $default;
    }
}
