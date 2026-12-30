<?php

namespace Webkul\Admin\Helpers;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Webkul\Admin\Helpers\Reporting\Customer;
use Webkul\Admin\Helpers\Reporting\Product;
use Webkul\Admin\Helpers\Reporting\Sale;

class Dashboard
{
    /**
     * Create a helper instance.
     */
    public function __construct(
        protected Sale $saleReporting,
        protected Product $productReporting,
        protected Customer $customerReporting
    ) {}

    /**
     * Returns the overall statistics.
     *
     * @return array<string, mixed[]>
     */
    public function getOverAllStats(): array
    {
        return [
            'total_customers' => $this->customerReporting->getTotalCustomersProgress(),
            'total_orders' => $this->saleReporting->getTotalOrdersProgress(),
            'total_sales' => $this->saleReporting->getTotalSalesProgress(),
            'avg_sales' => $this->saleReporting->getAverageSalesProgress(),
            'total_unpaid_invoices' => [
                'total' => $total = $this->saleReporting->getTotalPendingInvoicesAmount(),
                'formatted_total' => core()->formatBasePrice($total),
            ],
        ];
    }

    /**
     * Returns the today statistics.
     *
     * @return array<string, mixed>
     */
    public function getTodayStats(): array
    {
        $orders = $this->saleReporting->getTodayOrders();

        $orders = $orders->map(function ($order): array {
            return [
                'id' => $order->id,
                'increment_id' => $order->increment_id,
                'status' => $order->status,
                'status_label' => trans('admin::app.sales.orders.view.'.str_replace('_', '-', $order->status)),
                'payment_method' => core()->getConfigData('sales.payment_methods.'.$order->payment->method.'.title'),
                'base_grand_total' => $order->base_grand_total,
                'formatted_base_grand_total' => core()->formatBasePrice($order->base_grand_total),
                'channel_name' => $order->channel_name,
                'customer_email' => $order->customer_email,
                'customer_name' => $order->customer_full_name,
                'items' => view('admin::sales.orders.items', compact('order'))->render(),
                'billing_address' => $order?->billing_address->city.($order?->billing_address->country ? ', '.core()->countryName($order?->billing_address->country) : ''),
                'created_at' => $order->created_at->format('d M Y, H:i:s'),
            ];
        });

        return [
            'total_sales' => $this->saleReporting->getTodaySalesProgress(),
            'total_orders' => $this->saleReporting->getTodayOrdersProgress(),
            'total_customers' => $this->customerReporting->getTodayCustomersProgress(),
            'orders' => $orders,
        ];
    }

    /**
     * Returns the five stock-managed products with the lowest stock, per inventory source.
     *
     * @return Collection
     */
    public function getStockThresholdProducts()
    {
        $products = $this->productReporting->getStockThresholdProducts(5);

        $products = $products->map(function ($product): array {
            return [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'price' => $product->price,
                'formatted_price' => core()->formatBasePrice($product->price),
                'total_qty' => $product->total_qty,
                'image' => $product->base_image_url,
                'inventory_source_name' => $product->inventory_source_name,
            ];
        });

        return $products;
    }

    /**
     * Returns sales statistics.
     *
     * @return array<string, mixed[]>
     */
    public function getSalesStats(): array
    {
        return [
            'total_orders' => $this->saleReporting->getTotalOrdersProgress(),
            'total_sales' => $this->saleReporting->getTotalSalesProgress(),
            'over_time' => $this->saleReporting->getCurrentTotalSalesOverTime(),
        ];
    }

    /**
     * Returns top selling products statistics.
     */
    public function getTopSellingProducts(): Collection
    {
        return $this->productReporting->getTopSellingProductsByRevenue(5);
    }

    /**
     * Returns top customers statistics.
     */
    public function getTopCustomers(): EloquentCollection
    {
        $customers = $this->customerReporting->getCustomersWithMostSales(5);

        $customers->map(function ($customer): void {
            $customer->formatted_total = core()->formatBasePrice($customer->total);
        });

        return $customers;
    }

    /**
     * Get the start date.
     */
    public function getStartDate(): Carbon
    {
        return $this->saleReporting->getStartDate();
    }

    /**
     * Get the end date.
     */
    public function getEndDate(): Carbon
    {
        return $this->saleReporting->getEndDate();
    }

    /**
     * Returns the date range.
     */
    public function getDateRange(): string
    {
        return $this->getStartDate()->translatedFormat('d M').' - '.$this->getEndDate()->translatedFormat('d M');
    }
}
