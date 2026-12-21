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

namespace Brainworxx\Krexx\Analyse\Scalar\String;

use Brainworxx\Krexx\Analyse\Callback\AbstractCallback;
use Brainworxx\Krexx\Analyse\Callback\CallbackConstInterface;
use Brainworxx\Krexx\Analyse\Callback\Iterate\ThroughMeta;
use Brainworxx\Krexx\Analyse\Code\CodeGenEnum;
use Brainworxx\Krexx\Analyse\Model;
use Brainworxx\Krexx\Service\Plugin\PluginConfigInterface;

/**
 * Prepare everything for a deeper string analysis.
 */
abstract class AbstractScalarAnalysis extends AbstractCallback implements CallbackConstInterface
{
    /**
     * The code generation type constant assigned to the model.
     *
     * @var ?CodeGenEnum
     */
    protected ?CodeGenEnum $codeGenType = null;

    /**
     * Classname that renders the data.
     *
     * @var string
     */
    protected string $iteratorRenderer = ThroughMeta::class;

    /**
     * The value that we are handling.
     *
     * @var string|int|float
     */
    protected string|int|float $handledValue;

    /**
     * Is this scalar deep analysis class able to do something here?
     *
     * @param string|int|bool $string
     *   The scalar type for the deeper analysis.
     * @param Model $model
     *   The model so far.
     *
     * @return bool
     *   Got this one get handled?
     */
    abstract public function canHandle(string|int|bool $string, Model $model): bool;

    /**
     * Are all perquisites met for this class to do anything?
     *
     * If false, this class will not even get asked if it can handle something.
     *
     * @return bool
     */
    abstract public static function isActive(): bool;

    /**
     * Dispatch the canHandle event.
     *
     * We also set the handled value here, because we need it later on.
     *
     * @param string|int|bool $string
     * @param \Brainworxx\Krexx\Analyse\Model $model
     * @return void
     */
    protected function dispatchCanHandleEvent(string|int|bool $string, Model $model): void
    {
        $this->parameters[static::PARAM_DATA] = $string;
        $this->pool->eventService->dispatch(
            name: static::class . '::canHandle',
            callback: $this,
            model: $model
        );
        $this->handledValue = $this->parameters[static::PARAM_DATA];
    }

    /**
     * We need to do something special here, because there is currently no data
     * in the parameters. We need to mitigate this by setting some.
     *
     * {@inheritDoc}
     *
     */
    protected function dispatchStartEvent(): string
    {
        $this->parameters[static::PARAM_DATA] = $this->handledValue;
        parent::dispatchStartEvent();
        $this->handledValue = $this->parameters[static::PARAM_DATA];

        // We do not render anything here, because the rendering will be done by
        // the model later on. We just need to make sure that the parameters are
        // set correctly.
        return '';
    }

    /**
     * Retrieve the meta array and render it.
     *
     * @return string
     *   The rendered DOM.
     */
    public function callMe(): string
    {
        $output = $this->dispatchStartEvent();
        $meta = $this->handle();

        if ($meta === []) {
            // Nothing to render.
            return $output;
        }

        // Prepare the rendering.
        /** @var Model $model */
        $model = $this->pool->createClass(classname: Model::class)
            ->addParameter(name: static::PARAM_DATA, value: $meta)
            ->addParameter(name: static::PARAM_CODE_GEN_TYPE, value: $this->codeGenType)
            ->addParameter(name: static::PARAM_VALUE, value: $this->handledValue)
            ->injectCallback(object: $this->pool->createClass(classname: $this->iteratorRenderer));

        // We render the model directly. This class acts only as a proxy.
        return $output . $this->dispatchEventWithModel(
            name: __FUNCTION__ . static::EVENT_MARKER_END,
            model: $model
        )->renderMe();
    }

    /**
     * Stitch together the meta array for the rendering.
     *
     * @return string[]
     *   The meta array.
     */
    protected function handle(): array
    {
        return [];
    }
}
