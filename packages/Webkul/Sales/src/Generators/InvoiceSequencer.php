<?php

namespace Webkul\Sales\Generators;

use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Repositories\SequenceCounterRepository;

class InvoiceSequencer extends Sequencer
{
    /**
     * The code of the counter invoice numbers are reserved from.
     */
    public const COUNTER_CODE = 'invoice';

    /**
     * Create invoice sequencer instance.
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
        $this->prefix = core()->getConfigData('sales.invoice_settings.invoice_number.invoice_number_prefix');

        $this->length = core()->getConfigData('sales.invoice_settings.invoice_number.invoice_number_length');

        $this->suffix = core()->getConfigData('sales.invoice_settings.invoice_number.invoice_number_suffix');

        $this->generatorClass = core()->getConfigData('sales.invoice_settings.invoice_number.invoice_number_generator_class');

        $this->lastId = $this->getLastId();
    }

    /**
     * Get last id.
     *
     * @return int
     */
    public function getLastId()
    {
        $lastOrder = Invoice::query()->orderBy('id', 'desc')->limit(1)->first();

        return $lastOrder ? $lastOrder->id : 0;
    }

    /**
     * Reserve and return the next invoice number, which no concurrent invoice can reserve too. It is never
     * below the one after the newest invoice, as before.
     */
    public function generate(): string
    {
        $this->lastId = app(SequenceCounterRepository::class)->reserve(self::COUNTER_CODE, $this->getLastId() + 1) - 1;

        return parent::generate();
    }
}
