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

use Brainworxx\Krexx\Service\Factory\Pool;
use WeakMap;

/**
 * Generating the connectors for code generation.
 */
class Connectors
{
    /**
     * List of the combinations of connectors.
     *
     * @deprecated
     *   Since 7.0.0, use $this->connectors instead.
     *
     * @var string[][]
     */
    protected array $connectorArray  = [
        ConnectorsConstInterface::CONNECTOR_NOTHING => ['', ''],
        ConnectorsConstInterface::CONNECTOR_METHOD => ['->', '()'],
        ConnectorsConstInterface::CONNECTOR_STATIC_METHOD => ['::', '()'],
        ConnectorsConstInterface::CONNECTOR_NORMAL_ARRAY => ['[', ']'],
        ConnectorsConstInterface::CONNECTOR_ASSOCIATIVE_ARRAY => ['[\'', '\']'],
        ConnectorsConstInterface::CONNECTOR_CONSTANT => ['::', ''],
        ConnectorsConstInterface::CONNECTOR_NORMAL_PROPERTY => ['->', ''],
        ConnectorsConstInterface::CONNECTOR_STATIC_PROPERTY => ['::', ''],
        ConnectorsConstInterface::CONNECTOR_SPECIAL_CHARS_PROP => ['->{\'', '\'}'],
    ];

    protected WeakMap $connectors;

    /**
     * The name of the language here. Will be used as the source generation
     * button inside the SmokyGrey skin.
     *
     * @var string
     */
    protected string $language = 'php';

    /**
     * Parameters, in case we are connecting a method or closure.
     *
     * @var string|int
     */
    protected string|int $params;

    /**
     * The type of connectors we are rendering.
     *
     * @var ConnectorsEnumInterface
     */
    protected ConnectorsEnumInterface $type = ConnectorsEnum::Nothing;

    /**
     * Special snowflake connectorLeft. will be uses in case it is set.
     *
     * @var null|string
     */
    protected ?string $customConnectorLeft = null;

    /**
     * The return type of the method. Not used for code generation.
     *
     * @var string
     */
    protected string $returnType = '';

    /**
     * Connectors constructor.
     *
     * @param Pool $pool
     *   The pool service.
     */
    public function __construct(Pool $pool)
    {
        $this->connectors = $pool->createClass(classname: WeakMap::class);
        $this->connectors[ConnectorsEnum::Nothing]  = ['', ''];
        $this->connectors[ConnectorsEnum::Method]  = ['->', '()'];
        $this->connectors[ConnectorsEnum::StaticMethod]  = ['::', '()'];
        $this->connectors[ConnectorsEnum::NormalArray]  = ['[', ']'];
        $this->connectors[ConnectorsEnum::AssociativeArray]  = ['[\'', '\']'];
        $this->connectors[ConnectorsEnum::Constant]  = ['::', ''];
        $this->connectors[ConnectorsEnum::NormalProperty]  = ['->', ''];
        $this->connectors[ConnectorsEnum::StaticProperty]  = ['::', ''];
        $this->connectors[ConnectorsEnum::SpecialCharsProperty] = ['->{\'', '\'}'];
    }

    /**
     * Setter for the $params. It is used in case we are connection a method or
     * closure.
     *
     * @param string|int $params
     *   The parameters as a sting.
     */
    public function setParameters(string|int $params): void
    {
        $this->params = $params;
    }

    /**
     * Getter for the connection parameters.
     *
     * @return string|int
     *   The connection parameters.
     */
    public function getParameters(): string|int
    {
        return $this->params;
    }

    /**
     * Setter for the type we are rendering, using the class constants.
     *
     * @param ConnectorsEnumInterface $type
     *   The type.
     */
    public function setType(ConnectorsEnumInterface $type): void
    {
        $this->type = $type;
    }

    /**
     * Getting the connectorLeft, according to the type.
     *
     * @return string
     *   The PHP connector, what else?
     */
    public function getConnectorLeft(): string
    {
        if ($this->customConnectorLeft === null) {
            return $this->connectors[$this->type][0];
        }

        return $this->customConnectorLeft;
    }

    /**
     * Getting the connectorLeft, according to the type.
     *
     * @param int $cap
     *   Maximum length of all parameters. 0 means no cap.
     *
     * @return string
     *   The PHP connector, what else?
     */
    public function getConnectorRight(int $cap): string
    {
        if (
            !isset($this->params) || in_array($this->params, ['', '0', 0], true) ||
            ($this->type !== ConnectorsEnum::Method && $this->type !== ConnectorsEnum::StaticMethod)
        ) {
            return $this->connectors[$this->type][1];
        }

        // Capping the parameters for a better readability.
        if ($cap > 0 && strlen(string: (string) $this->params) > $cap) {
            return '(' . substr(string: (string) $this->params, offset: 0, length: $cap) . ' . . . )';
        }

        return '(' . $this->params . ')';
    }

    /**
     * Sets the special snowflake connectorLeft.
     *
     * @param string $customConnectorLeft
     *   The string we want to set.
     */
    public function setCustomConnectorLeft(string $customConnectorLeft): void
    {
        $this->customConnectorLeft = $customConnectorLeft;
    }

    /**
     * Getter for the language value (php)
     *
     * @return string
     */
    public function getLanguage(): string
    {
        return $this->language;
    }

    /**
     * Setter for the return type.
     *
     * @param string $returnType
     */
    public function setReturnType(string $returnType): void
    {
        $this->returnType = $returnType;
    }

    /**
     * Getter for the return type.
     *
     * @return string
     */
    public function getReturnType(): string
    {
        return $this->returnType;
    }
}
