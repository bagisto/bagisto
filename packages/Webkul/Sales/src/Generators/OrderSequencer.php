<?php

namespace Webkul\Sales\Generators;

use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\SequenceCounterRepository;

class OrderSequencer extends Sequencer
{
    /**
     * The code of the counter order numbers are reserved from.
     */
    public const COUNTER_CODE = 'order';

    /**
     * Create order sequencer instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->setAllConfigs();
    }

    /**
     * Set all configs.
     *
     * @return void
     */
    public function setAllConfigs()
    {
        $this->prefix = core()->getConfigData('sales.order_settings.order_number.order_number_prefix');

        $this->length = core()->getConfigData('sales.order_settings.order_number.order_number_length');

        $this->suffix = core()->getConfigData('sales.order_settings.order_number.order_number_suffix');

        $this->generatorClass = core()->getConfigData('sales.order_settings.order_number.order_number_generator');

        $this->lastId = $this->getLastId();
    }

    /**
     * Get last id.
     *
     * @return int
     */
    public function getLastId()
    {
        $lastOrder = Order::query()->orderBy('id', 'desc')->limit(1)->first();

        return $lastOrder ? $lastOrder->id : 0;
    }

    /**
     * Reserve and return the next order number, which no concurrent checkout can reserve too. It is never
     * below the one after the newest order, as before.
     */
    public function generate(): string
    {
        $this->lastId = app(SequenceCounterRepository::class)->reserve(self::COUNTER_CODE, $this->getLastId() + 1) - 1;

        return parent::generate();
    }
}
