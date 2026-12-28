<?php

namespace Webkul\Shop\Http\Controllers\API;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use Webkul\Customer\Contracts\CompareItem;
use Webkul\Customer\Repositories\CompareItemRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Shop\Http\Resources\CompareItemResource;

class CompareController extends APIController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected CompareItemRepository $compareItemRepository,
        protected ProductRepository $productRepository
    ) {}

    /**
     * The products being compared: the signed-in customer's list, or the ids a guest's browser holds.
     */
    public function index(): JsonResource
    {
        $productIds = request()->input('product_ids') ?? [];

        if ($customer = auth()->guard('customer')->user()) {
            $productIds = $this->compareItemRepository
                ->findByField('customer_id', $customer->id)
                ->pluck('product_id')
                ->toArray();
        }

        $products = $this->productRepository
            ->whereIn('id', $productIds)
            ->get();

        return CompareItemResource::collection($products);
    }

    /**
     * Add a product to the signed-in customer's compare list, refusing one already in it.
     *
     * @return JsonResource|JsonResponse
     */
    public function store()
    {
        if (! auth()->guard('customer')->check()) {
            abort(401, trans('shop::app.errors.401.title'));
        }

        $this->validate(request(), [
            'product_id' => 'required|integer|exists:products,id',
        ]);

        $customerId = auth()->guard('customer')->id();

        $productId = (int) request()->input('product_id');

        $compareProduct = null;

        $alreadyAdded = $this->compareItemRepository->findOneWhere([
            'customer_id' => $customerId,
            'product_id' => $productId,
        ]);

        if (! $alreadyAdded) {
            Event::dispatch('customer.compare.create.before');

            $compareProduct = $this->compareItemRepository->addIfMissing($customerId, $productId);
        }

        if (! $compareProduct instanceof CompareItem) {
            return (new JsonResource([
                'message' => trans('shop::app.compare.already-added'),
            ]))->response()->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        Event::dispatch('customer.compare.create.after', $compareProduct);

        return new JsonResource([
            'message' => trans('shop::app.compare.item-add-success'),
        ]);
    }

    /**
     * Remove a product from the signed-in customer's compare list.
     */
    public function destroy(): JsonResource
    {
        if (! auth()->guard('customer')->check()) {
            abort(401, trans('shop::app.errors.401.title'));
        }

        $this->validate(request(), [
            'product_id' => 'required|integer',
        ]);

        $productId = request()->input('product_id');

        Event::dispatch('customer.compare.delete.before', $productId);

        $success = $this->compareItemRepository->deleteWhere([
            'customer_id' => auth()->guard('customer')->id(),
            'product_id' => $productId,
        ]);

        Event::dispatch('customer.compare.delete.after', $productId);

        if (! $success) {
            return new JsonResource([
                'message' => trans('shop::app.compare.remove-error'),
            ]);
        }

        if ($customer = auth()->guard('customer')->user()) {
            $productIds = $this->compareItemRepository
                ->findByField('customer_id', $customer->id)
                ->pluck('product_id')
                ->toArray();
        }

        $products = $this->productRepository
            ->whereIn('id', $productIds ?? [])
            ->get();

        return new JsonResource([
            'data' => CompareItemResource::collection($products),
            'message' => trans('shop::app.compare.remove-success'),
        ]);
    }

    /**
     * Empty the signed-in customer's compare list.
     */
    public function destroyAll(): JsonResource
    {
        if (! auth()->guard('customer')->check()) {
            abort(401, trans('shop::app.errors.401.title'));
        }

        Event::dispatch('customer.compare.delete-all.before');

        $success = $this->compareItemRepository->deleteWhere([
            'customer_id' => auth()->guard('customer')->id(),
        ]);

        Event::dispatch('customer.compare.delete-all.after');

        if (! $success) {
            return new JsonResource([
                'message' => trans('shop::app.compare.remove-error'),
            ]);
        }

        return new JsonResource([
            'message' => trans('shop::app.compare.remove-all-success'),
        ]);
    }
}
