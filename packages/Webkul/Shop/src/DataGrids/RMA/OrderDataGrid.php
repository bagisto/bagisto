<?php

namespace Webkul\Shop\DataGrids\RMA;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;
use Webkul\Sales\Models\Order;

class OrderDataGrid extends DataGrid
{
    /**
     * Prepare query builder.
     */
    public function prepareQueryBuilder(): Builder
    {
        $customerId = auth()->guard('customer')->user()->id;

        $tablePrefix = DB::getTablePrefix();

        $rmaItemsSubquery = DB::table('rma_items')
            ->select('order_item_id', DB::raw('SUM(quantity) as total_rma_qty'))
            ->groupBy('order_item_id');

        $queryBuilder = DB::table('orders')
            ->select([
                'orders.id',
                'orders.increment_id',
                'orders.status',
                'orders.created_at',
                'orders.grand_total',
                'orders.order_currency_code',
                'order_payment.method_title',
                DB::raw("SUM({$tablePrefix}order_items.qty_ordered) as total_qty_ordered"),
                DB::raw("COALESCE(SUM({$tablePrefix}rma_items_agg.total_rma_qty), 0) as total_rma_qty"),
            ])
            ->leftJoin('order_payment', 'orders.id', '=', 'order_payment.order_id')
            ->leftJoin('order_items', 'orders.id', '=', 'order_items.order_id')
            ->leftJoinSub($rmaItemsSubquery, 'rma_items_agg', 'order_items.id', '=', 'rma_items_agg.order_item_id');

        $queryBuilder->where('orders.customer_id', $customerId)
            ->whereNotIn('orders.status', [
                Order::STATUS_CANCELED,
                Order::STATUS_CLOSED,
                Order::STATUS_FRAUD,
                Order::STATUS_PENDING_PAYMENT,
            ]);

        /**
         * Only include items where allow_rma was explicitly enabled at order
         * placement (rma_return_period is not null) and the return window
         * has not expired. Product type eligibility is also captured at order
         * placement in rma_return_period.
         */
        $g = db_grammar();

        $queryBuilder->whereNotNull('order_items.rma_return_period')
            ->whereRaw($g->dateDiff($g->now(), "{$tablePrefix}order_items.created_at")." <= {$tablePrefix}order_items.rma_return_period");

        $queryBuilder->groupBy(
            'orders.id',
            'orders.increment_id',
            'orders.status',
            'orders.created_at',
            'orders.grand_total',
            'orders.order_currency_code',
            'order_payment.method_title'
        )
            ->havingRaw("SUM({$tablePrefix}order_items.qty_ordered) > COALESCE(SUM({$tablePrefix}rma_items_agg.total_rma_qty), 0)");

        $this->addFilter('id', 'orders.id');
        $this->addFilter('increment_id', 'orders.increment_id');
        $this->addFilter('status', 'orders.status');
        $this->addFilter('grand_total', 'orders.grand_total');
        $this->addFilter('method_title', 'order_payment.method_title');
        $this->addFilter('created_at', 'orders.created_at');

        return $queryBuilder;
    }

    /**
     * Add columns.
     */
    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'increment_id',
            'label' => trans('shop::app.customers.account.orders.order-id'),
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
            'filterable' => true,
            'closure' => function ($row): string {
                return '<span class="text-sm text-blue-500"><a href="'.route('shop.customers.account.orders.view', ['id' => $row->increment_id]).'">'.'#'.$row->increment_id.'</a></span>';
            },
        ]);

        $this->addColumn([
            'index' => 'status',
            'label' => trans('shop::app.customers.account.orders.status.title'),
            'type' => 'string',
            'filterable_type' => 'dropdown',
            'searchable' => true,
            'sortable' => true,
            'filterable' => true,
            'filterable_options' => [
                [
                    'label' => trans('shop::app.customers.account.orders.status.processing'),
                    'value' => Order::STATUS_PROCESSING,
                ], [
                    'label' => trans('shop::app.customers.account.orders.status.completed'),
                    'value' => Order::STATUS_COMPLETED,
                ], [
                    'label' => trans('shop::app.customers.account.orders.status.canceled'),
                    'value' => Order::STATUS_CANCELED,
                ], [
                    'label' => trans('shop::app.customers.account.orders.status.closed'),
                    'value' => Order::STATUS_CLOSED,
                ], [
                    'label' => trans('shop::app.customers.account.orders.status.pending'),
                    'value' => Order::STATUS_PENDING,
                ], [
                    'label' => trans('shop::app.customers.account.orders.status.pending-payment'),
                    'value' => Order::STATUS_PENDING_PAYMENT,
                ], [
                    'label' => trans('shop::app.customers.account.orders.status.fraud'),
                    'value' => Order::STATUS_FRAUD,
                ],
            ],
            'closure' => function ($row) {
                switch ($row->status) {
                    case Order::STATUS_PROCESSING:
                        return '<p class="label-processing">'.trans('shop::app.customers.account.orders.status.processing').'</p>';

                    case Order::STATUS_COMPLETED:
                        return '<p class="label-active">'.trans('shop::app.customers.account.orders.status.completed').'</p>';

                    case Order::STATUS_CANCELED:
                        return '<p class="label-canceled">'.trans('shop::app.customers.account.orders.status.canceled').'</p>';

                    case Order::STATUS_CLOSED:
                        return '<p class="label-closed">'.trans('shop::app.customers.account.orders.status.closed').'</p>';

                    case Order::STATUS_PENDING:
                        return '<p class="label-pending">'.trans('shop::app.customers.account.orders.status.pending').'</p>';

                    case Order::STATUS_PENDING_PAYMENT:
                        return '<p class="label-pending">'.trans('shop::app.customers.account.orders.status.pending-payment').'</p>';

                    case Order::STATUS_FRAUD:
                        return '<p class="label-canceled">'.trans('shop::app.customers.account.orders.status.fraud').'</p>';
                }
            },
        ]);

        $this->addColumn([
            'index' => 'grand_total',
            'label' => trans('shop::app.customers.account.orders.total'),
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
            'filterable' => true,
            'closure' => function ($row): string {
                return '<span class="text-sm">'.e(core()->formatPrice($row->grand_total, $row->order_currency_code)).'</span>';
            },
        ]);

        $this->addColumn([
            'index' => 'method_title',
            'label' => trans('shop::app.customers.account.orders.pay-via'),
            'type' => 'string',
            'filterable_type' => 'dropdown',
            'searchable' => true,
            'sortable' => true,
            'filterable' => true,
            'filterable_options' => collect(config('payment_methods'))
                ->map(fn ($type): array => ['label' => trans($type['title']), 'value' => $type['title']])
                ->values()
                ->toArray(),
            'closure' => function ($row): string {
                return '<span class="text-sm">'.trans('shop::app.customers.account.orders.pay-by', ['method' => '']).$row->method_title.'</span>';
            },
        ]);

        $this->addColumn([
            'index' => 'created_at',
            'label' => trans('shop::app.customers.account.orders.order-date'),
            'type' => 'date',
            'searchable' => true,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'date_range',
            'closure' => function ($row): string {
                return '<span class="text-sm">'.$row->created_at.'</span>';
            },
        ]);
    }

    /**
     * Prepare actions.
     */
    public function prepareActions(): void
    {
        $this->addAction([
            'icon' => 'icon-eye',
            'title' => trans('shop::app.customers.account.orders.action-view'),
            'method' => 'GET',
            'url' => function ($row): string {
                return route('shop.customers.account.orders.view', $row->id);
            },
        ]);
    }
}
