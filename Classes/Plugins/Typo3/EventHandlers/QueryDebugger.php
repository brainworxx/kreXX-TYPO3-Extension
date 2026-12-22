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
 *   kreXX Copyright (C) 2014-2023 Brainworxx GmbH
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

namespace Brainworxx\Includekrexx\Plugins\Typo3\EventHandlers;

use Brainworxx\Krexx\Analyse\Callback\AbstractCallback;
use Brainworxx\Krexx\Analyse\Callback\CallbackConstInterface;
use Brainworxx\Krexx\Analyse\Model;
use Brainworxx\Krexx\Analyse\Routing\Process\ProcessConstInterface;
use Brainworxx\Krexx\Service\Factory\EventHandlerInterface;
use Brainworxx\Krexx\Service\Factory\Pool;
use Throwable;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Generic\Storage\Typo3DbQueryParser;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

/**
 * TYPO3 Query debugger.
 *
 * @event Brainworxx\Krexx\Analyse\Callback\Analyse\Objects::callMe::start
 */
class QueryDebugger implements EventHandlerInterface, CallbackConstInterface, ProcessConstInterface
{
    /**
     * {@inheritdoc}
     */
    public function __construct(protected Pool $pool)
    {
    }

    /**
     * Getting the SQL out of a query builder and adding it to the output.
     *
     * @param AbstractCallback|null $callback
     *   The calling class.
     * @param \Brainworxx\Krexx\Analyse\Model|null $model
     *   The model so far.
     *
     * @return string
     *   Return an empty string.
     */
    public function handle(?AbstractCallback $callback = null, ?Model $model = null): string
    {
        if (empty($sql = $this->retrieveSql(query: $callback->getParameters()[static::PARAM_DATA]))) {
            // Wrong object type, or problems with the SQL retrieval.
            return '';
        }

        $length = (string)strlen(string: $sql);
        $sqlEscaped = $this->pool->encodingService->encodeString(data: $sql);
        /** @var Model $model */
        $model = $this->pool->createClass(classname: Model::class)
            ->setData(data: $sqlEscaped)
            ->setHelpid(helpId: 'queryBuilderHelp')
            ->setName(name: 'SQL')
            ->addType(key: static::TYPE_STRING)
            ->addType(key: $length);

        if ($length > 50) {
            $cut = $this->pool->encodingService->encodeString(
                data: $this->pool->encodingService->mbSubStr(string: $sql, start: 0, length: 50)
            ) . static::UNKNOWN_VALUE;
            $model->setNormal(normal: $cut)->setHasExtra(value: true);
        } else {
            $model->setNormal(normal: $sqlEscaped);
        }

        // Disable source generation
        $this->pool->codegenHandler->setCodegenAllowed(bool: false);
        $result = $this->pool->render->renderExpandableChild(model: $model);

        // Enable source generation.
        $this->pool->codegenHandler->setCodegenAllowed(bool: true);

        return $result;
    }

    /**
     * Retrieve the SQL from a query builder object.
     *
     * @param object $query
     *   The callback with the QueryBuilder
     *
     * @return string
     *   The SQL, or an empty string in case of an error.
     */
    protected function retrieveSql(object $query): string
    {
        try {
            if ($query instanceof QueryInterface) {
                $query = GeneralUtility::makeInstance(Typo3DbQueryParser::class)
                    ->convertQueryToDoctrineQueryBuilder(query: $query);
            }

            if (!$query instanceof QueryBuilder) {
                return '';
            }

            // Retrieving the SQL.
            $sql = $query->getSQL();

            // Insert the parameters into the sql
            foreach ($query->getParameters() as $key => $parameter) {
                $sql = $this->replaceParameter(sql: $sql, key: ':' . $key, parameter: $parameter);
            }

            return $sql;
        } catch (Throwable $e) {
            // Tell the dev, that there is an error in the sql.
            return $this->pool->messages->getHelp(key: 'TYPO3Error') . $e->getMessage();
        }
    }

    /**
     * Replace the parameter in the SQL with the actual value.
     *
     * @param string $sql
     *   The SQL string.
     * @param string $key
     *   The key of the parameter.
     * @param mixed $parameter
     *   The value of the parameter.
     *
     * @return string
     *   The SQL with the replaced parameter.
     */
    protected function replaceParameter(string $sql, string $key, mixed $parameter): string
    {
        if (is_string(value: $parameter)) {
            $parameter = '\'' . $parameter . '\'';
        }

        $pos = strpos(haystack: $sql, needle: $key);
        if ($pos !== false) {
            $sql = substr_replace(
                string: $sql,
                replace: (string)$parameter,
                offset: $pos,
                length: strlen(string: $key)
            );
        }

        return $sql;
    }
}
