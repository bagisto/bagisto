<?php

namespace Webkul\Shop\Http\Controllers\Customer\Account;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;
use Symfony\Component\Mime\MimeTypes;
use Webkul\Admin\Mail\Admin\RMA\CustomerToAdminConversationNotification;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\RMA\Contracts\RMA as RMAContract;
use Webkul\RMA\Contracts\RMAReason;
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
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderItemRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Shop\DataGrids\RMA\OrderDataGrid;
use Webkul\Shop\DataGrids\RMA\RMADataGrid;
use Webkul\Shop\Http\Controllers\Controller;
use Webkul\Shop\Mail\Customer\RMA\CustomerRMARequestNotification;

class RMAController extends Controller
{
    /**
     * Configurable product type constant.
     *
     * @var string
     */
    public const CONFIGURABLE = 'configurable';

    /**
     * Supported product types for RMA.
     *
     * @var array
     */
    public const PRODUCT_TYPE = ['virtual', 'downloadable', 'booking', 'configurable'];

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected OrderItemRepository $orderItemRepository,
        protected OrderRepository $orderRepository,
        protected ProductRepository $productRepository,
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

        return view('shop::customers.account.rma.index');
    }

    /**
     * Display the specified resource.
     */
    public function view(int $id): View|RedirectResponse
    {
        $rma = $this->rmaRepository
            ->with(['item', 'order'])
            ->whereHas('order', function ($query) {
                $query->where('customer_id', auth()->guard('customer')->id());
            })
            ->find($id);

        if (! $rma) {
            abort(404);
        }

        $canCloseRma = $this->rmaRepository->canCloseRma($rma);

        $canReopenRma = $this->rmaRepository->canReopenRma($rma);

        $isExpired = $this->rmaRepository->isRmaExpired($rma);

        $rmaStatus = $this->rmaStatusRepository->findOrFail($rma->rma_status_id);

        return view('shop::customers.account.rma.view', compact('rma', 'canCloseRma', 'canReopenRma', 'isExpired', 'rmaStatus'));
    }

    /**
     * Create rma for customer. This page will first show order list to select order.
     * Then after selecting order, it will show order items to create rma.
     */
    public function create(): JsonResponse|View
    {
        if (request()->ajax()) {
            return datagrid(OrderDataGrid::class)->process();
        }

        return view('shop::customers.account.rma.create');
    }

    /**
     * Store an RMA request for an item of the customer's order, created while the item's row is held so two
     * requests cannot both claim the quantity left to return or cancel.
     */
    public function store(): JsonResponse|RedirectResponse
    {
        $this->validate(request(), [
            'order_id' => 'required|exists:orders,id',
            'order_item_id' => 'required',
            'rma_qty' => 'required|integer|min:1',
            'resolution_type' => ['required', new Enum(DefaultRMAResolution::class)],
            'rma_reason_id' => 'required',
            'information' => 'nullable|string',
            'package_condition' => 'nullable|in:open,packed',
            'images' => 'nullable|array|min:1',
            'images.*' => 'nullable|file|mimetypes:'.core()->getConfigData('sales.rma.setting.allowed_file_extension'),
            'agreement' => 'accepted',
        ], [], ['images.*' => trans('shop::app.customers.account.rma.create.images')]);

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

        $order = $this->orderRepository->findOneWhere([
            'id' => $data['order_id'],
            'customer_id' => auth()->guard('customer')->id(),
        ]);

        if (! $order) {
            return new JsonResponse([
                'messages' => trans('shop::app.rma.response.invalid-order'),
                'redirect' => route('shop.customers.account.rma.create'),
            ]);
        }

        $orderItem = $this->orderItemRepository->findOneWhere([
            'id' => $data['order_item_id'],
            'order_id' => $order->id,
        ]);

        $rma = $orderItem
            ? $this->orderItemRepository->withItemLock($orderItem->id, fn () => $this->createRequest($order, $data))
            : null;

        if (! $rma) {
            return new JsonResponse([
                'messages' => trans('shop::app.rma.response.invalid-item'),
                'redirect' => route('shop.customers.account.rma.create'),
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

        Event::dispatch('customer.rma.request.create.after', $rma);

        if ($rma->item) {
            try {
                Mail::queue(new CustomerRMARequestNotification($rma));
            } catch (\Exception) {
            }

            session()->flash('success', trans('shop::app.rma.response.create-success'));

            return new JsonResponse([
                'redirect' => route('shop.customers.account.rma.view', $rma->id),
            ]);
        } else {
            session()->flash('error', trans('shop::app.rma.response.invalid-item'));

            return new JsonResponse([
                'redirect' => route('shop.customers.account.rma.create'),
            ]);
        }
    }

    /**
     * Get the items of a customer's order an RMA can be raised for, each with its product image url.
     */
    public function getOrderItems(int $orderId)
    {
        $order = $this->orderRepository->findOneWhere([
            'id' => $orderId,
            'customer_id' => auth()->guard('customer')->id(),
        ]);

        if (! $order) {
            abort(404);
        }

        $orderItems = $this->rmaHelper->getOrderItems($orderId);

        $products = $this->productRepository
            ->findWhereIn('id', $orderItems->pluck('product_id')->filter()->unique()->all())
            ->keyBy('id');

        return $orderItems->each(function ($orderItem) use ($products, $order) {
            $orderItem->base_image_url = product_image()->getProductBaseImage($products->get($orderItem->product_id))['small_image_url'] ?? null;

            $orderItem->formatted_price = core()->formatPrice($orderItem->price, $order->order_currency_code);
        });
    }

    /**
     * Get resolution reasons based on resolution type.
     */
    public function getResolutionReasons(string $resolutionType): RMAReason|Collection
    {
        return $this->rmaReasonRepository->getRMAReasonsByResolutionType($resolutionType);
    }

    /**
     * Update RMA status.
     */
    public function updateStatus(int $id): RedirectResponse
    {
        $data = request()->only(['close_rma']);

        $rma = $this->rmaRepository->findOrFail($id);

        if ($rma->order->customer_id != auth()->guard('customer')->id()) {
            abort(404);
        }

        if (
            $this->rmaRepository->isRmaExpired($rma)
            || ! $this->rmaRepository->canCloseRma($rma)
        ) {
            session()->flash('error', trans('shop::app.rma.response.close-not-allowed'));

            return back();
        }

        if (! empty($data['close_rma'])) {
            Event::dispatch('customer.rma.request.update.before', $id);

            $rma->update(['rma_status_id' => DefaultRMAStatusEnum::SOLVED->value]);

            Event::dispatch('customer.rma.request.update.after', $rma);

            $this->rmaMessageRepository->create([
                'message' => trans('shop::app.rma.mail.customer-conversation.solved'),
                'rma_id' => $id,
                'is_admin' => 1,
            ]);
        }

        session()->flash('success', trans('shop::app.rma.response.update-success'));

        return redirect()->back();
    }

    /**
     * Re-open RMA request.
     */
    public function reOpenRequest(int $id): RedirectResponse
    {
        $data = request()->only(['reopen_rma']);

        $rma = $this->rmaRepository->findOrFail($id);

        if ($rma->order->customer_id != auth()->guard('customer')->id()) {
            abort(404);
        }

        if (
            $this->rmaRepository->isRmaExpired($rma)
            || ! $this->rmaRepository->canReopenRma($rma)
        ) {
            session()->flash('error', trans('shop::app.rma.response.reopen-not-allowed'));

            return back();
        }

        if (! empty($data['reopen_rma'])) {
            Event::dispatch('customer.rma.request.update.before', $id);

            $rma->update(['rma_status_id' => DefaultRMAStatusEnum::PENDING->value]);

            Event::dispatch('customer.rma.request.update.after', $rma);

            $this->rmaMessageRepository->create([
                'message' => trans('shop::app.rma.mail.customer-conversation.process'),
                'rma_id' => $id,
                'is_admin' => 1,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }

        session()->flash('success', trans('shop::app.rma.response.update-success'));

        return back();
    }

    /**
     * Cancel RMA request.
     */
    public function cancelRequest(int $id): JsonResponse
    {
        $rma = $this->rmaRepository->findOrFail($id);

        if ($rma->order->customer_id != auth()->guard('customer')->id()) {
            return response()->json([
                'message' => trans('shop::app.rma.response.already-cancel'),
            ]);
        }

        if ($rma->rma_status_id == DefaultRMAStatusEnum::CANCELED->value) {
            return response()->json([
                'message' => trans('shop::app.rma.response.already-cancel'),
            ]);
        }

        if (! $this->rmaRepository->canCancelRma($rma)) {
            return response()->json([
                'message' => trans('shop::app.rma.response.cancel-not-allowed'),
            ]);
        }

        Event::dispatch('customer.rma.request.update.before', $id);

        $rma->update(['rma_status_id' => DefaultRMAStatusEnum::CANCELED->value]);

        Event::dispatch('customer.rma.request.update.after', $rma);

        return response()->json([
            'message' => trans('shop::app.rma.response.cancel-success'),
        ]);
    }

    /**
     * Show a photo attached to the customer's own return.
     */
    public function showImage(int $id)
    {
        $image = $this->rmaImageRepository->findOrFail($id);

        if ($image->rma?->order?->customer_id != auth()->guard('customer')->id()) {
            abort(404);
        }

        return app(Attachment::class)->inline($image->path);
    }

    /**
     * Download an attachment of a message on the customer's own return.
     */
    public function downloadAttachment(int $id)
    {
        $message = $this->rmaMessageRepository->findOrFail($id);

        if ($message->rma?->order?->customer_id != auth()->guard('customer')->id()) {
            abort(404);
        }

        return app(Attachment::class)->download($message);
    }

    /**
     * Get messages for rma conversation.
     */
    public function getMessages(): JsonResponse
    {
        $rma = $this->rmaRepository->findOrFail(request()->input('id'));

        if ($rma->order->customer_id != auth()->guard('customer')->id()) {
            return new JsonResponse([
                'messages' => [],
            ]);
        }

        $messages = $this->rmaMessageRepository
            ->where('rma_id', request()->input('id'))
            ->orderBy('id', 'desc')
            ->paginate(request()->input('limit') ?? 5);

        return new JsonResponse([
            'messages' => $messages,
        ]);
    }

    /**
     * Send message in rma conversation.
     */
    public function sendMessage(): JsonResponse
    {
        $this->validate(request(), [
            'rma_id' => 'required|integer|exists:rma,id',
            'message' => 'nullable|string',
            'file' => 'nullable|file|mimetypes:'.core()->getConfigData('sales.rma.setting.allowed_file_extension'),
        ]);

        $rma = $this->rmaRepository->findOrFail(request()->input('rma_id'));

        if ($rma->order->customer_id != auth()->guard('customer')->id()) {
            return new JsonResponse([
                'messages' => trans('shop::app.customer.signup-form.failed'),
            ]);
        }

        $storedMessage = $this->rmaMessageRepository->create([
            'rma_id' => $rma->id,
            'message' => request()->input('message'),
            'is_admin' => 0,
        ]);

        if (! empty($storedMessage)) {
            if (request()->hasFile('file')) {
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
                Mail::queue(new CustomerToAdminConversationNotification($storedMessage));
            } catch (\Exception) {
            }

            return new JsonResponse([
                'messages' => trans('shop::app.rma.response.send-message', [
                    'name' => trans('shop::app.rma.mail.customer-conversation.message'),
                ]),
            ]);
        }

        return new JsonResponse([
            'messages' => trans('shop::app.customer.signup-form.failed'),
        ]);
    }

    /**
     * Create the request for an item still eligible for one, its quantity capped at what the item has left to
     * return or cancel, as read while the caller holds the item's row.
     */
    protected function createRequest(OrderContract $order, array $data): ?RMAContract
    {
        $eligibleItem = $this->rmaHelper->getOrderItems($order->id)
            ->firstWhere('order_item_id', (int) $data['order_item_id']);

        if (! $eligibleItem) {
            return null;
        }

        $resolutionMax = $data['resolution_type'] === DefaultRMAResolution::CANCEL_ITEMS->value
            ? (int) $eligibleItem->forCancelQuantity
            : (int) $eligibleItem->forReturnQuantity;

        $maxQty = max(0, min($resolutionMax, (int) $eligibleItem->currentQuantity));

        $this->validate(request(), [
            'rma_qty' => 'integer|min:1|max:'.$maxQty,
        ]);

        Event::dispatch('customer.rma.request.create.before', $data);

        $rma = $this->rmaRepository->create([
            'order_id' => $order->id,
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
}
