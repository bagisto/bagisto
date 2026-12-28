<?php

namespace Webkul\Admin\Http\Controllers\Sales;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\DataGrids\Sales\OrderInvoiceDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Http\Requests\MassUpdateRequest;
use Webkul\Core\Traits\PDFHandler;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;

class InvoiceController extends Controller
{
    use PDFHandler;

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected OrderTransactionRepository $orderTransactionRepository,
        protected InvoiceRepository $invoiceRepository,
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @return View|JsonResponse|BinaryFileResponse
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(OrderInvoiceDataGrid::class)->process();
        }

        return view('admin::sales.invoices.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return View
     */
    public function create(int $orderId)
    {
        $order = $this->orderRepository->findOrFail($orderId);

        if ($order->payment->method === 'paypal_standard') {
            abort(404);
        }

        return view('admin::sales.invoices.create', compact('order'));
    }

    /**
     * Store an invoice for the order, holding its row so a second submission waits and is then checked
     * against what the first left.
     *
     * @return RedirectResponse
     */
    public function store(int $orderId)
    {
        return DB::transaction(fn () => $this->storeInvoice($this->orderRepository->findForUpdate($orderId)));
    }

    /**
     * Show the view for the specified resource.
     *
     * @return View
     */
    public function view(int $id)
    {
        $invoice = $this->invoiceRepository->findOrFail($id);

        return view('admin::sales.invoices.view', compact('invoice'));
    }

    /**
     * Send duplicate invoice.
     *
     * @return RedirectResponse
     */
    public function sendDuplicateEmail(Request $request, int $id)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $invoice = $this->invoiceRepository->findOrFail($id);

        Event::dispatch('sales.invoice.send_duplicate_email', [
            'invoice' => $invoice,
            'duplicate_invoice_email' => request()->input('email'),
        ]);

        session()->flash('success', trans('admin::app.sales.invoices.view.invoice-sent'));

        return redirect()->route('admin.sales.invoices.view', $invoice->id);
    }

    /**
     * Print and download the for the specified resource.
     *
     * @return Response
     */
    public function printInvoice(int $id)
    {
        $invoice = $this->invoiceRepository->findOrFail($id);

        $orderCurrencyCode = $invoice->order->order_currency_code;

        return $this->downloadPDF(
            view('shop::customers.account.orders.pdf', compact('invoice', 'orderCurrencyCode'))->render(),
            'invoice-'.$invoice->created_at->format('d-m-Y')
        );
    }

    /**
     * Update the specified resource in storage.
     *
     * @return JsonResponse
     */
    public function massUpdateState(MassUpdateRequest $massUpdateRequest)
    {
        $massUpdateRequest->validate([
            'value' => [Rule::in([
                Invoice::STATUS_PENDING,
                Invoice::STATUS_PAID,
                Invoice::STATUS_OVERDUE,
            ])],
        ]);

        $state = $massUpdateRequest->input('value');

        $invoices = $this->invoiceRepository->findWhereIn('id', $massUpdateRequest->input('indices'));

        $settled = $invoices->filter(fn ($invoice): bool => $invoice->state !== $state && $this->invoiceRepository->isSettled($invoice));

        if ($settled->isNotEmpty()) {
            return new JsonResponse([
                'message' => trans('admin::app.sales.invoices.index.datagrid.mass-update-settled', [
                    'invoices' => $settled->map(fn ($invoice): string => '#'.($invoice->increment_id ?? $invoice->id))->implode(', '),
                ]),
            ], 422);
        }

        foreach ($invoices as $invoice) {
            $invoice->state = $state;

            $invoice->save();
        }

        return new JsonResponse([
            'message' => trans('admin::app.sales.invoices.index.datagrid.mass-update-success'),
        ], 200);
    }

    /**
     * Validate and create the invoice for an order whose row the caller holds, recording a payment transaction
     * for it when asked.
     *
     * @return RedirectResponse
     */
    protected function storeInvoice(OrderContract $order)
    {
        if (! $order->canInvoice()) {
            session()->flash('error', trans('admin::app.sales.invoices.create.creation-error'));

            return redirect()->back();
        }

        $this->validate(request(), [
            'invoice.items' => 'required|array',
            'invoice.items.*' => 'required|numeric|min:0',
        ]);

        if (! $order->ownsItems(array_keys((array) request()->input('invoice.items', [])))) {
            session()->flash('error', trans('admin::app.sales.invoices.create.product-error'));

            return redirect()->back();
        }

        if (! $this->invoiceRepository->haveProductToInvoice(request()->all())) {
            session()->flash('error', trans('admin::app.sales.invoices.create.product-error'));

            return redirect()->back();
        }

        if (! $this->invoiceRepository->isValidQuantity(request()->all())) {
            session()->flash('error', trans('admin::app.sales.invoices.create.invalid-qty'));

            return redirect()->back();
        }

        $invoice = $this->invoiceRepository->create(array_merge(request()->all(), [
            'order_id' => $order->id,
        ]));

        if (request()->boolean('can_create_transaction')) {
            $this->orderTransactionRepository->createForInvoice($invoice);
        }

        session()->flash('success', trans('admin::app.sales.invoices.create.create-success'));

        return redirect()->route('admin.sales.orders.view', $order->id);
    }
}
