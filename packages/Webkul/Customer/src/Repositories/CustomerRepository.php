<?php

namespace Webkul\Customer\Repositories;

use Illuminate\Support\Facades\Storage;
use Webkul\Core\Eloquent\Repository;
use Webkul\Customer\Contracts\Customer as CustomerContract;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerGroup;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderProxy;

class CustomerRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return CustomerContract::class;
    }

    /**
     * Check whether the customer has a pending or processing order.
     *
     * @param  Customer  $customer
     * @return bool
     */
    public function haveActiveOrders($customer)
    {
        return $customer->orders()
            ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_PROCESSING])
            ->exists();
    }

    /**
     * Returns current customer group.
     *
     * @return CustomerGroup
     */
    public function getCurrentGroup()
    {
        $customer = auth()->guard()->user();

        return $customer->group ?? core()->getGuestCustomerGroup();
    }

    /**
     * Upload customer's images.
     *
     * @param  array  $data
     * @param  Customer  $customer
     * @param  string  $type
     * @return void
     */
    public function uploadImages($data, $customer, $type = 'image')
    {
        if (isset($data[$type])) {
            $request = request();

            foreach ($data[$type] as $imageId => $image) {
                $file = $type.'.'.$imageId;
                $dir = 'customer/'.$customer->id;

                if ($request->hasFile($file)) {
                    if ($customer->{$type}) {
                        Storage::delete($customer->{$type});
                    }

                    $customer->{$type} = $request->file($file)->store($dir);
                    $customer->save();
                }
            }
        } else {
            if ($customer->{$type}) {
                Storage::delete($customer->{$type});
            }

            $customer->{$type} = null;
            $customer->save();
        }
    }

    /**
     * Give a newly verified customer the orders placed with their email that belong to no customer yet.
     *
     * @param  CustomerContract  $customer
     * @return mixed
     */
    public function syncNewRegisteredCustomerInformation($customer)
    {
        OrderProxy::query()
            ->where('customer_email', $customer->email)
            ->whereNull('customer_id')
            ->update([
                'is_guest' => 0,
                'customer_id' => $customer->id,
                'customer_type' => Customer::class,
            ]);

        $orders = OrderProxy::query()->where('customer_id', $customer->id)->get();

        $orders->each(function ($order) use ($customer): void {
            $order->addresses()->update([
                'customer_id' => $customer->id,
            ]);

            $order->shipments()->update([
                'customer_id' => $customer->id,
                'customer_type' => Customer::class,
            ]);

            $order->downloadable_link_purchased()->update([
                'customer_id' => $customer->id,
            ]);
        });
    }
}
