<?php

namespace Webkul\Admin\Http\Controllers\Marketing\Promotions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\DataGrids\Marketing\Promotions\CartRuleDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Http\Requests\CartRuleRequest;
use Webkul\CartRule\Repositories\CartRuleRepository;

class CartRuleController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected CartRuleRepository $cartRuleRepository) {}

    /**
     * Display a listing of the resource.
     *
     * @return View|JsonResponse|BinaryFileResponse
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(CartRuleDataGrid::class)->process();
        }

        return view('admin::marketing.promotions.cart-rules.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return View
     */
    public function create()
    {
        return view('admin::marketing.promotions.cart-rules.create');
    }

    /**
     * Copy a given Cart Rule id. Always make the copy is inactive so the
     * user is able to configure it before setting it live.
     *
     * @return View
     */
    public function copy(int $cartRuleId)
    {
        $cartRule = $this->cartRuleRepository->with(['cart_rule_channels', 'cart_rule_customer_groups'])->findOrFail($cartRuleId);

        $copiedCartRule = $cartRule->replicate()->fill([
            'status' => 0,
            'name' => trans('admin::app.marketing.promotions.cart-rules.index.datagrid.copy-of', ['value' => $cartRule->name]),
        ]);

        $copiedCartRule->save();

        foreach ($copiedCartRule->cart_rule_channels as $channel) {
            $copiedCartRule->cart_rule_channels()->save($channel);
        }

        foreach ($copiedCartRule->cart_rule_customer_groups as $group) {
            $copiedCartRule->cart_rule_customer_groups()->save($group);
        }

        return view('admin::marketing.promotions.cart-rules.edit', [
            'cartRule' => $copiedCartRule,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return RedirectResponse
     */
    public function store(CartRuleRequest $cartRuleRequest)
    {
        try {
            Event::dispatch('promotions.cart_rule.create.before');

            $cartRule = $this->cartRuleRepository->create($cartRuleRequest->all());

            Event::dispatch('promotions.cart_rule.create.after', $cartRule);

            session()->flash('success', trans('admin::app.marketing.promotions.cart-rules.create.create-success'));

            return redirect()->route('admin.marketing.promotions.cart_rules.index');
        } catch (ValidationException $e) {
            if ($firstError = collect($e->errors())->first()) {
                session()->flash('error', $firstError[0]);
            }
        }

        return redirect()->back();
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return View
     */
    public function edit(int $id)
    {
        $cartRule = $this->cartRuleRepository->findOrFail($id);

        return view('admin::marketing.promotions.cart-rules.edit', compact('cartRule'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return RedirectResponse
     */
    public function update(CartRuleRequest $cartRuleRequest, int $id)
    {
        try {
            $cartRule = $this->cartRuleRepository->findOrFail($id);

            if ($cartRule->coupon_type) {
                $primaryCoupon = $cartRule->cart_rule_coupon()->where('is_primary', 1)->first();

                $this->validate(request(), [
                    'coupon_code' => 'required_if:use_auto_generation,==,0|max:255|unique:cart_rule_coupons,code,'.($primaryCoupon?->id ?? 'NULL'),
                ]);
            }

            Event::dispatch('promotions.cart_rule.update.before', $id);

            $cartRule = $this->cartRuleRepository->update($cartRuleRequest->all(), $id);

            Event::dispatch('promotions.cart_rule.update.after', $cartRule);

            session()->flash('success', trans('admin::app.marketing.promotions.cart-rules.edit.update-success'));

            return redirect()->route('admin.marketing.promotions.cart_rules.index');
        } catch (ValidationException $e) {
            if ($firstError = collect($e->errors())->first()) {
                session()->flash('error', $firstError[0]);
            }
        }

        return redirect()->back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->cartRuleRepository->findOrFail($id);

        try {
            Event::dispatch('promotions.cart_rule.delete.before', $id);

            $this->cartRuleRepository->delete($id);

            Event::dispatch('promotions.cart_rule.delete.after', $id);

            return new JsonResponse([
                'message' => trans('admin::app.marketing.promotions.cart-rules.delete-success'
                )]);
        } catch (Exception) {
        }

        return new JsonResponse([
            'message' => trans('admin::app.marketing.promotions.cart-rules.delete-failed'
            )], 400);
    }
}
