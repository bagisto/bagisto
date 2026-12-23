<?php

namespace Webkul\Admin\Http\Controllers\Sales;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\DataGrids\Sales\BookingDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\BookingProduct\Repositories\BookingRepository;

class BookingController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected BookingRepository $bookingRepository) {}

    /**
     * Display a listing of the resource.
     *
     * @return View|JsonResponse|BinaryFileResponse
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(BookingDataGrid::class)->process();
        }

        return view('admin::sales.bookings.index');
    }

    /**
     * Returns a listing of the resource.
     *
     * @return JsonResponse|BinaryFileResponse
     */
    public function get()
    {
        if (! request('view_type')) {
            return app(BookingDataGrid::class)->process();
        }

        $startDate = request()->input('startDate')
            ? Carbon::createFromTimeString(request()->input('startDate').' 00:00:01')
            : Carbon::now()->startOfWeek()->format('Y-m-d H:i:s');

        $endDate = request()->input('endDate')
            ? Carbon::createFromTimeString(request()->input('endDate').' 23:59:59')
            : Carbon::now()->endOfWeek()->format('Y-m-d H:i:s');

        $bookings = $this->bookingRepository->getBookings([Carbon::parse($startDate)->timestamp, Carbon::parse($endDate)->timestamp])
            ->map(function ($booking) {
                $booking['start'] = Carbon::createFromTimestamp($booking->start)
                    ->timezone(config('app.timezone'))
                    ->format('Y-m-d h:i A');

                $booking['end'] = Carbon::createFromTimestamp($booking->end)
                    ->timezone(config('app.timezone'))
                    ->format('Y-m-d h:i A');

                $additional = is_string($booking->item_additional)
                    ? json_decode($booking->item_additional, true)
                    : ($booking->item_additional ?? []);

                $booking['attributes'] = $additional['attributes'] ?? [];

                unset($booking['item_additional']);

                return $booking;
            });

        return response()->json([
            'bookings' => $bookings,
        ]);
    }
}
