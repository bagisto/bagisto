<?php

namespace Webkul\Admin\Http\Controllers\Sales\RMA;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mime\MimeTypes;
use Webkul\Admin\DataGrids\Sales\RMA\OrderRMADataGrid;
use Webkul\Admin\DataGrids\Sales\RMA\RMADataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\RMA\Contracts\RMA as RMAContract;
use Webkul\RMA\Contracts\RMAReasonResolution;
use Webkul\RMA\Enums\DefaultRMAResolution;
use Webkul\RMA\Enums\DefaultRMAStatusEnum;
use Webkul\RMA\Helpers\Attachment;
use Webkul\RMA\Helpers\Helper as RMAHelper;
use Webkul\RMA\Repositories\RMAAdditionalFieldRepository;
use Webkul\RMA\Repositories\RMAImageRepository;
use Webkul\RMA\Repositories\RMAItemRepository;
use Webkul\RMA\Repositories\RMAMessageRepository;
use Webkul\RMA\Repositories\RMAReasonRepository;
use Webkul\RMA\Repositories\RMAReasonResolutionRepository;
use Webkul\RMA\Repositories\RMARepository;
use Webkul\RMA\Repositories\RMAStatusRepository;
use Webkul\Sales\Exceptions\InvalidRefundQuantityException;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderItemRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\RefundRepository;
use Webkul\Shop\Mail\Customer\RMA\AdminToCustomerConversationNotification;
use Webkul\Shop\Mail\Customer\RMA\CustomerRMARequestNotification;
use Webkul\Shop\Mail\Customer\RMA\CustomerRMAStatusNotification;

class RequestController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected OrderItemRepository $orderItemRepository,
        protected OrderRepository $orderRepository,
        protected RefundRepository $refundRepository,
        protected RMAAdditionalFieldRepository $rmaAdditionalFieldRepository,
        protected RMAHelper $rmaHelper,
        protected RMAImageRepository $rmaImageRepository,
        protected RMAItemRepository $rmaItemRepository,
        protected RMAMessageRepository $rmaMessageRepository,
        protected RMAReasonRepository $rmaReasonRepository,
        protected RMAReasonResolutionRepository $rmaReasonResolutionRepository,
        protected RMARepository $rmaRepository,
        protected RMAStatusRepository $rmaStatusRepository,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            return datagrid(RMADataGrid::class)->process();
        }

        return view('admin::sales.rma.returns.index');
    }

    /**
     * Display the specified resource.
     */
    public function view(int $rmaId): View|RedirectResponse
    {
        $rma = $this->rmaRepository->with(['item', 'order'])->findOrFail($rmaId);

        $statusArray = $this->rmaStatusForRequest($rma);

        $canReopenRma = $this->rmaRepository->canReopenRma($rma);

        return view('admin::sales.rma.returns.view', compact('rma', 'statusArray', 'canReopenRma'));
    }

    /**
     * Re-open RMA request.
     */
    public function reOpenRequest(int $id): RedirectResponse
    {
        $data = request()->only(['close_rma']);

        $rma = $this->rmaRepository->findOrFail($id);

        if (! $this->rmaRepository->canReopenRma($rma)) {
            session()->flash('error', trans('admin::app.sales.rma.all-rma.view.reopen-not-allowed'));

            return back();
        }

        if (! empty($data['close_rma'])) {
            $rma->update(['rma_status_id' => DefaultRMAStatusEnum::PENDING->value]);

            $this->rmaMessageRepository->create([
                'message' => trans('admin::app.sales.rma.all-rma.view.conversation-process'),
                'rma_id' => $id,
                'is_admin' => 1,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

            try {
                Mail::queue(new CustomerRMAStatusNotification($rma));
            } catch (\Exception) {
            }
        }

        session()->flash('success', trans('admin::app.sales.rma.all-rma.view.update-success'));

        return back();
    }

    /**
     * Show a photo attached to a return.
     */
    public function showImage(int $id)
    {
        return app(Attachment::class)->inline($this->rmaImageRepository->findOrFail($id)->path);
    }

    /**
     * Download an attachment of a message on a return.
     */
    public function downloadAttachment(int $id)
    {
        return app(Attachment::class)->download($this->rmaMessageRepository->findOrFail($id));
    }

    /**
     * Get messages for RMA conversation.
     */
    public function getMessages(): JsonResponse
    {
        $messages = $this->rmaMessageRepository->where('rma_id', request()->input('id'))
            ->orderBy('id', 'desc')
            ->paginate(request()->input('limit') ?? 5);

        return new JsonResponse([
            'messages' => $messages,
        ]);
    }

    /**
     * Send message in RMA conversation.
     */
    public function sendMessage(): JsonResponse
    {
        $this->validate(request(), [
            'file' => 'nullable|file|mimetypes:'.core()->getConfigData('sales.rma.setting.allowed_file_extension'),
        ]);

        $requestData = request()->input();

        $storedMessage = $this->rmaMessageRepository->create($requestData);

        if (! empty($storedMessage)) {
            $removedKeys = explode(',', request()->input('removed_key'));

            array_shift($removedKeys);

            if (! empty(request()->file('file'))) {
                $file = request()->file('file');

                $extension = MimeTypes::getDefault()->getExtensions($file->getMimeType())[0] ?? null;

                $path = $file->storeAs(
                    'rmas/'.$storedMessage->rma_id.'/conversations/'.$storedMessage->id,
                    Str::random(40).($extension ? '.'.$extension : ''),
                    'private'
                );

                $this->rmaMessageRepository->update([
                    'attachment_path' => $path,
                    'attachment' => $file->getClientOriginalName(),
                ], $storedMessage->id);
            }

            try {
                Mail::queue(new AdminToCustomerConversationNotification($storedMessage));
            } catch (\Exception) {
            }

            return new JsonResponse([
                'message' => trans('admin::app.sales.rma.all-rma.view.send-message-success'),
            ]);
        }

        return new JsonResponse([
            'message' => trans('admin::app.sales.rma.all-rma.view.failed'),
        ]);
    }

    /**
     * Display the RMA creation form.
     */
    public function create(): View|JsonResponse
    {
        if (request()->ajax()) {
            return datagrid(OrderRMADataGrid::class)->process();
        }

        return view('admin::sales.rma.returns.create');
    }

    /**
     * Store RMA created by admin. The requested quantity is capped against the trusted order item,
     * so a crafted request cannot return or cancel more than the order actually allows.
     */
    public function store(): RedirectResponse|JsonResponse
    {
        $this->validate(request(), [
            'order_id' => 'required|exists:orders,id',
            'order_item_id' => 'required',
            'rma_qty' => 'required|integer|min:1',
            'resolution_type' => 'required',
            'rma_reason_id' => 'required',
            'information' => 'nullable|string',
            'images' => 'nullable|array|min:1',
            'images.*' => 'nullable|file|mimetypes:'.core()->getConfigData('sales.rma.setting.allowed_file_extension'),
        ], [], ['images.*' => trans('admin::app.catalog.products.edit.images.title')]);

        $data = request()->only([
            'order_id',
            'order_item_id',
            'variant',
            'rma_qty',
            'resolution_type',
            'rma_reason_id',
            'information',
            'images',
            'package_condition',
        ]);

        $orderItem = $this->orderItemRepository->findOneWhere([
            'id' => $data['order_item_id'],
            'order_id' => $data['order_id'],
        ]);

        $rma = $orderItem
            ? $this->orderItemRepository->withItemLock($orderItem->id, fn (): ?RMAContract => $this->createRequest($data))
            : null;

        if (! $rma) {
            session()->flash('error', trans('admin::app.sales.rma.create-rma.failed'));

            return response()->json([
                'redirect_url' => route('admin.sales.rma.requests.create'),
            ]);
        }

        if (
            ! empty($data['images'])
            && ! empty(implode(',', $data['images']))
        ) {
            $this->rmaImageRepository->manageImages($data['images'], $rma);
        }

        $customAttributes = request('customAttributes', []);

        if (! empty($customAttributes)) {
            $this->rmaAdditionalFieldRepository->createManyForRma($rma->id, $customAttributes);
        }

        Event::dispatch('sales.rma.request.create.after', $rma);

        try {
            Mail::queue(new CustomerRMARequestNotification($rma));
        } catch (\Exception) {
        }

        session()->flash('success', trans('admin::app.sales.rma.create-rma.create-success'));

        return response()->json([
            'redirect_url' => route('admin.sales.rma.requests.view', $rma->id),
        ]);
    }

    /**
     * Get order items for RMA creation.
     */
    public function getOrderItems(int $orderId): Collection
    {
        return $this->rmaHelper->getOrderItems($orderId)
            ->each(function ($orderItem): void {
                $orderItem->formatted_price = core()->formatBasePrice($orderItem->base_price);
            });
    }

    /**
     * Get RMA reason by resolution type.
     */
    public function getResolutionReasons(string $resolutionType): RMAReasonResolution|Collection
    {
        return $this->rmaReasonRepository->getRMAReasonsByResolutionType($resolutionType);
    }

    /**
     * Get RMA status for request. The order-linked actions are left out, as they belong on the item
     * as contextual buttons rather than among the neutral status steps.
     */
    public function rmaStatusForRequest($rma): array
    {
        $activeStatusIds = $this->rmaStatusRepository
            ->where('status', 1)
            ->pluck('id');

        if ($rma->rma_status_id === DefaultRMAStatusEnum::PENDING->value) {
            return $this->rmaStatusRepository
                ->whereIn('id', $activeStatusIds->intersect([
                    DefaultRMAStatusEnum::ACCEPT->value,
                    DefaultRMAStatusEnum::DECLINED->value,
                ]))
                ->pluck('title', 'id')
                ->toArray();
        }

        $hasCancel = $rma->item->resolution === DefaultRMAResolution::CANCEL_ITEMS->value;

        $excludedStatuses = $hasCancel
            ? [
                DefaultRMAStatusEnum::ACCEPT->value,
                DefaultRMAStatusEnum::DECLINED->value,
                DefaultRMAStatusEnum::PENDING->value,
                DefaultRMAStatusEnum::DISPATCHED_PACKAGE->value,
                DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
                DefaultRMAStatusEnum::SOLVED->value,
                DefaultRMAStatusEnum::ITEM_CANCELED->value]
            : [
                DefaultRMAStatusEnum::ITEM_CANCELED->value,
                DefaultRMAStatusEnum::ACCEPT->value,
                DefaultRMAStatusEnum::DECLINED->value,
                DefaultRMAStatusEnum::PENDING->value,
                DefaultRMAStatusEnum::SOLVED->value,
                DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
            ];

        return $this->rmaStatusRepository
            ->whereIn('id', $activeStatusIds->diff($excludedStatuses))
            ->pluck('title', 'id')
            ->toArray();
    }

    /**
     * Update a request's status, the only field this form changes, so a posted order or note is ignored.
     */
    public function updateStatus(int $id): JsonResponse
    {
        $this->validate(request(), [
            'rma_status_id' => 'required|integer|exists:rma_statuses,id',
        ]);

        $data = request()->only(['rma_status_id']);

        $rma = $this->rmaRepository->findOrFail($id);

        $totalCount = $this->rmaItemRepository
            ->where('rma_id', $id)
            ->sum('quantity');

        if (empty($totalCount)) {
            return $this->finalizeRmaUpdate($rma, $data);
        }

        $statusId = (int) $data['rma_status_id'];

        return match ($statusId) {
            DefaultRMAStatusEnum::RECEIVED_PACKAGE->value => $this->handleReceivedPackage($rma, $data),
            DefaultRMAStatusEnum::ITEM_CANCELED->value => $this->handleItemCancellation($rma, $data),
            default => $this->finalizeRmaUpdate($rma, $data),
        };
    }

    /**
     * Create the request for the order's item, refusing more than the requests already made leave of it.
     *
     * @param  array<string, mixed>  $data
     */
    protected function createRequest(array $data): ?RMAContract
    {
        $maxQty = $this->rmaHelper->requestableQuantity((int) $data['order_id'], (int) $data['order_item_id'], $data['resolution_type']);

        if (is_null($maxQty)) {
            return null;
        }

        $this->validate(request(), [
            'rma_qty' => 'integer|min:1|max:'.$maxQty,
        ]);

        Event::dispatch('sales.rma.request.create.before', $data);

        $rma = $this->rmaRepository->create([
            'order_id' => $data['order_id'],
            'rma_status_id' => DefaultRMAStatusEnum::PENDING->value,
            'information' => $data['information'] ?? null,
            'package_condition' => $data['package_condition'] ?? null,
        ]);

        $this->rmaItemRepository->create([
            'rma_id' => $rma->id,
            'rma_reason_id' => $data['rma_reason_id'],
            'order_item_id' => $data['order_item_id'],
            'variant_id' => ! empty($data['variant']) ? $data['variant'] : null,
            'quantity' => $data['rma_qty'],
            'resolution' => $data['resolution_type'],
        ]);

        $this->rmaMessageRepository->create([
            'rma_id' => $rma->id,
            'message' => trans('shop::app.rma.mail.customer-conversation.process'),
            'is_admin' => 1,
        ]);

        return $rma;
    }

    /**
     * Handle received package status.
     */
    private function handleReceivedPackage($rma, array $data): JsonResponse
    {
        try {
            DB::beginTransaction();

            $refundData = $this->prepareRefundDataFromRmaItem($rma);

            if (! $this->processOrderRefund($rma->order, $refundData)) {
                throw new \Exception(trans('admin::app.sales.rma.all-rma.view.refund-failed'));
            }

            $result = $this->finalizeRmaUpdate($rma, $data);

            DB::commit();

            return $result;
        } catch (\Exception $e) {
            DB::rollBack();

            return new JsonResponse([
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle item cancellation status.
     */
    private function handleItemCancellation($rma, array $data): JsonResponse
    {
        try {
            DB::beginTransaction();

            $this->cancelRmaItem($rma);

            $result = $this->finalizeRmaUpdate($rma, $data);

            DB::commit();

            return $result;
        } catch (\Exception $e) {
            DB::rollBack();

            return new JsonResponse([
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Cancel RMA items and update order.
     */
    private function cancelRmaItem($rma): void
    {
        if ($rma->item) {
            $orderItem = $rma->item->orderItem;

            if (! $orderItem) {
                return;
            }

            $this->cancelNonInvoicedItem($rma->item, $orderItem);
        }

        $this->orderRepository->updateOrderStatus($rma->order);

        Event::dispatch('sales.order.cancel.after', $rma->order);
    }

    /**
     * Cancel a Non-Invoiced item and restore inventory.
     */
    private function cancelNonInvoicedItem($rmaItem, $orderItem): void
    {
        $this->orderItemRepository->returnQtyToProductInventory($orderItem);

        $cancelableQty = max(
            0,
            (int) $orderItem->qty_ordered - (int) $orderItem->qty_invoiced - (int) $orderItem->qty_canceled
        );

        $quantity = min((int) $rmaItem->quantity, $cancelableQty);

        if ($orderItem->qty_ordered) {
            $orderItem->qty_canceled += $quantity;
            $orderItem->save();

            if (
                $orderItem->parent
                && $orderItem->parent->qty_ordered
            ) {
                $orderItem->parent->qty_canceled += $orderItem->parent->qty_to_cancel;
                $orderItem->parent->save();
            }
        } else {
            $orderItem->parent->qty_canceled += $orderItem->parent->qty_to_cancel;
            $orderItem->parent->save();
        }
    }

    /**
     * Process refund for an order.
     *
     * @param  array<string, mixed>  $refundData
     */
    private function processOrderRefund($order, array $refundData): bool
    {
        if (! $order->canRefund()) {
            session()->flash('error', trans('admin::app.sales.refunds.create.creation-error'));

            return false;
        }

        try {
            $totals = $this->refundRepository->getOrderItemsRefundSummary(
                $refundData['refund'],
                $order->id
            );

            if (! $totals) {
                throw new InvalidRefundQuantityException(
                    trans('admin::app.sales.refunds.create.invalid-qty')
                );
            }

            $validation = $this->validateRefundAmount($order, $totals);

            if (! $validation['valid']) {
                session()->flash('error', $validation['message']);

                return false;
            }

            $refund = $this->refundRepository->create(
                array_merge($refundData, ['order_id' => $order->id])
            );

            return (bool) $refund;

        } catch (InvalidRefundQuantityException $e) {
            session()->flash('error', $e->getMessage());

            return false;
        }
    }

    /**
     * Validate refund amount against order limits.
     *
     * @param  array<string, mixed>  $totals
     */
    private function validateRefundAmount($order, array $totals): array
    {
        $maxRefundAmount = round($order->baseRefundableAmount(), 2);

        $refundAmount = round($totals['grand_total']['price'], 2);

        if ($refundAmount <= 0) {
            return [
                'valid' => false,
                'message' => trans('admin::app.sales.refunds.create.invalid-refund-amount-error'),
            ];
        }

        if ($refundAmount > $maxRefundAmount) {
            return [
                'valid' => false,
                'message' => trans('admin::app.sales.refunds.create.refund-limit-error', [
                    'amount' => core()->formatBasePrice($maxRefundAmount),
                ]),
            ];
        }

        return ['valid' => true];
    }

    /**
     * Prepare refund data from RMA item.
     *
     * @return array<string, array<string, mixed>>
     */
    private function prepareRefundDataFromRmaItem($rma): array
    {
        $item = [
            $rma->item->order_item_id => $rma->item->quantity,
        ];

        return [
            'refund' => [
                'shipping' => request('shipping', 0),
                'adjustment_refund' => 0,
                'adjustment_fee' => 0,
                'items' => $item,
            ],
        ];
    }

    /**
     * Finalize RMA update with message and notification. The confirmation is flashed so it survives
     * the reload the front end performs once the status has been updated.
     */
    private function finalizeRmaUpdate($rma, array $data): JsonResponse
    {
        $rma->update($data);

        $this->rmaMessageRepository->create([
            'message' => trans('admin::app.sales.rma.all-rma.view.status-message', [
                'id' => $rma->id,
                'status' => $rma->fresh()->status->title,
            ]),
            'rma_id' => $rma->id,
            'is_admin' => 1,
        ]);

        try {
            Mail::queue(new CustomerRMAStatusNotification($rma));
        } catch (\Exception) {
        }

        session()->flash('success', trans('admin::app.sales.rma.all-rma.view.update-success'));

        return new JsonResponse([
            'messages' => trans('admin::app.sales.rma.all-rma.view.update-success'),
        ]);
    }
}
