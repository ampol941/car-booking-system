<?php

namespace App\Http\Controllers;

use Illuminate\Validation\Rule;
use App\Models\Booking;
use App\Models\Vehicle;
use App\Services\VehicleAvailability;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function home(): View
    {
        return view('home', [
            'stats' => [
                'total' => Booking::count(),
                'approved' => Booking::where('status', Booking::STATUS_APPROVED)->count(),
                'pending' => Booking::where('status', Booking::STATUS_PENDING)->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        // มาจากตารางคิว: ?date=YYYY-MM-DD&vehicle=ID
        $date = self::validDate($request->query('date'));

        return view('bookings.create', [
            'user' => $request->user(),
            'departments' => Booking::DEPARTMENTS,
            'prefillDate' => $date && $date >= now()->toDateString() ? $date : null,
            'prefillVehicle' => (int) $request->query('vehicle') ?: null,
        ]);
    }

    /** ส่วนเลือกรถ (HTML) ตามช่วงวันที่ — ฟอร์มจองเรียกผ่าน fetch เมื่อเปลี่ยนวันที่ */
    public function availability(Request $request): View
    {
        $start = self::validDate($request->query('start'));
        $end = self::validDate($request->query('end')) ?? $start;

        return view('bookings._vehicle_picker', [
            'start' => $start,
            'end' => $end,
            'items' => $start ? VehicleAvailability::forRange($start, $end) : collect(),
            'selected' => (int) $request->query('selected') ?: null,
        ]);
    }

    private static function validDate(mixed $value): ?string
    {
        return rescue(fn () => Carbon::createFromFormat('!Y-m-d', (string) $value)->toDateString(), null, false);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'requester_name' => ['required', 'string', 'max:255'],
            'department' => ['required', 'string', Rule::in(Booking::departmentList())],
            'phone' => ['required', 'string', 'regex:/^[0-9\-\s+]{9,20}$/'],
            'purpose' => ['required', 'string', 'max:1000'],
            'destination' => ['required', 'string', 'max:255'],
            'travel_date' => ['required', 'date', 'after_or_equal:today'],
            'depart_time' => ['required', 'date_format:H:i'],
            'return_date' => ['nullable', 'date', 'after_or_equal:travel_date'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'passengers' => ['required', 'integer', 'min:1', 'max:60'],
            'note' => ['nullable', 'string', 'max:1000'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
        ], [
            'vehicle_id.required' => 'กรุณาเลือกยานพาหนะที่ว่างจากตารางคิว',
            'phone.regex' => 'รูปแบบเบอร์โทรศัพท์ไม่ถูกต้อง',
            'travel_date.after_or_equal' => 'วันที่เดินทางต้องไม่เป็นวันที่ผ่านมาแล้ว',
            'return_date.after_or_equal' => 'วันที่กลับต้องไม่ก่อนวันที่เดินทาง',
        ]);

        // ตรวจคิวซ้ำอีกครั้งตอนบันทึก (กันกรณีมีคนจองตัดหน้า)
        $booking = DB::transaction(function () use ($data, $request) {
            $vehicle = Vehicle::findOrFail($data['vehicle_id']);
            $start = Carbon::parse($data['travel_date'])->toDateString();
            $end = isset($data['return_date']) ? Carbon::parse($data['return_date'])->toDateString() : $start;

            if (! VehicleAvailability::isBookable($vehicle, $start, $end)) {
                throw ValidationException::withMessages([
                    'vehicle_id' => $vehicle->isUnderRepair()
                        ? "รถ {$vehicle->plate_number} อยู่ระหว่างชำรุด/ซ่อม ไม่สามารถจองได้"
                        : "รถ {$vehicle->plate_number} มีคิวในวันที่เลือกแล้ว กรุณาเลือกคันอื่นหรือเปลี่ยนวัน",
                ]);
            }

            return Booking::create($data + [
                'user_id' => $request->user()->id,
                'status' => Booking::STATUS_PENDING,
            ]);
        });

        return redirect()
            ->route('status', ['code' => $booking->booking_code])
            ->with('success', "ระบบได้รับคำขอใช้รถของท่านเรียบร้อยแล้ว รหัสการจองคือ {$booking->booking_code} โปรดเก็บรหัสนี้ไว้สำหรับตรวจสอบสถานะ");
    }

    public function mine(Request $request): View
    {
        $bookings = $request->user()->bookings()
            ->with(['vehicle', 'driver'])
            ->status($request->query('status'))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('bookings.mine', compact('bookings'));
    }

    public function status(Request $request): View
    {
        $code = trim((string) $request->query('code', ''));
        $booking = $code !== ''
            ? Booking::with(['vehicle', 'driver'])->where('booking_code', $code)->first()
            : null;

        return view('bookings.status', compact('code', 'booking'));
    }
}
