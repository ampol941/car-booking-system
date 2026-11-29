<?php

namespace App\Http\Controllers\Admin;

use App\Exports\BookingsExport;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\VehicleAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->query('q');
        $status = $request->query('status');

        $bookings = Booking::with(['vehicle', 'driver'])
            ->search($q)
            ->status($status)
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
            ->orderBy('travel_date')
            ->orderBy('depart_time')
            ->paginate(15)
            ->withQueryString();

        $counts = Booking::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', [
            'bookings' => $bookings,
            'q' => $q,
            'status' => $status,
            'stats' => [
                'all' => $counts->sum(),
                'pending' => $counts[Booking::STATUS_PENDING] ?? 0,
                'approved' => $counts[Booking::STATUS_APPROVED] ?? 0,
                'rejected' => $counts[Booking::STATUS_REJECTED] ?? 0,
            ],
        ]);
    }

    public function show(Booking $booking): View
    {
        $booking->load(['vehicle', 'driver', 'reviewer', 'user']);

        return view('admin.show', [
            'booking' => $booking,
            'vehicles' => Vehicle::ordered()
                ->where(fn ($q) => $q->usable()->orWhere('id', $booking->vehicle_id))
                ->get(),
            // รถที่ถูกจัดให้การจองอื่น (อนุมัติแล้ว) ในวันเดียวกัน: [vehicle_id => [booking_code, ...]]
            'busy' => VehicleAvailability::queuedBookings(
                $booking->travel_date->toDateString(),
                ($booking->return_date ?? $booking->travel_date)->toDateString(),
                $booking->id
            )->whereNotNull('vehicle_id')
                ->groupBy('vehicle_id')
                ->map(fn ($g) => $g->pluck('booking_code')->all()),
            'drivers' => Driver::where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    /** ปุ่มด่วน อนุมัติ / ไม่อนุมัติ / คืนเป็นรออนุมัติ */
    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Booking::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $booking->fill([
            'status' => $data['status'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        if ($request->has('admin_note')) {
            $booking->admin_note = $data['admin_note'];
        }
        $booking->save();

        return back()->with('success', "อัปเดตสถานะการจอง {$booking->booking_code} เป็น \"{$booking->statusLabel()}\" แล้ว");
    }

    /** มอบหมายคันรถ / คนขับ (และอนุมัติไปพร้อมกันได้) */
    public function assign(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'vehicle_id' => ['nullable', Rule::exists('vehicles', 'id')->where(fn ($q) => $q->where('status', Vehicle::STATUS_NORMAL)->orWhere('id', $booking->vehicle_id))],
            'driver_id' => ['nullable', 'exists:drivers,id'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'approve' => ['nullable', 'boolean'],
        ]);

        $booking->fill([
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'driver_id' => $data['driver_id'] ?? null,
            'admin_note' => $data['admin_note'] ?? null,
        ]);

        if ($request->boolean('approve')) {
            $booking->status = Booking::STATUS_APPROVED;
            $booking->reviewed_by = $request->user()->id;
            $booking->reviewed_at = now();
        }

        $booking->save();

        return back()->with('success', "บันทึกการมอบหมายรถ/คนขับของการจอง {$booking->booking_code} แล้ว");
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $code = $booking->booking_code;
        $booking->delete();

        return redirect()->route('admin.dashboard')->with('success', "ลบรายการจอง {$code} เรียบร้อยแล้ว");
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filename = 'bookings-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(
            new BookingsExport($request->query('q'), $request->query('status')),
            $filename
        );
    }
}
