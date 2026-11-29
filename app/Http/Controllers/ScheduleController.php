<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Vehicle;
use App\Services\VehicleAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** หน้าสาธารณะ: ตรวจสอบสถานะรถ และตารางจองรถรายวัน */
class ScheduleController extends Controller
{
    /** ตรวจสอบสถานะรถ: รถทุกคัน + สภาพ (ปกติ/ซ่อม) + การใช้งานวันนี้ */
    public function vehicles(): View
    {
        $today = now()->toDateString();

        // การจองที่อนุมัติแล้วและมีรถในวันนี้ จัดกลุ่มตามคันรถ
        $todayJobs = Booking::onDate($today)
            ->where('status', Booking::STATUS_APPROVED)
            ->whereNotNull('vehicle_id')
            ->orderBy('depart_time')
            ->get()
            ->groupBy('vehicle_id');

        $vehicles = Vehicle::ordered()->get();

        return view('schedule.vehicles', [
            'vehicles' => $vehicles,
            'todayJobs' => $todayJobs,
            'today' => now(),
            'stats' => [
                'all' => $vehicles->count(),
                'normal' => $vehicles->where('status', Vehicle::STATUS_NORMAL)->count(),
                'repair' => $vehicles->where('status', Vehicle::STATUS_REPAIR)->count(),
                'busy' => $todayJobs->count(),
            ],
        ]);
    }

    /**
     * ตารางคิวรถรายสัปดาห์: แถว = รถแต่ละคัน, คอลัมน์ = 7 วัน
     * ช่องว่าง → กดไปยื่นคำขอได้ทันที (กรอกวันที่และรถให้อัตโนมัติ)
     */
    public function schedule(Request $request): View
    {
        $input = $request->query('start', $request->query('date'));
        $start = rescue(fn () => Carbon::createFromFormat('!Y-m-d', (string) $input), null, false) ?? now()->startOfDay();
        $days = collect(range(0, 6))->map(fn ($i) => $start->copy()->addDays($i));
        $end = $days->last()->toDateString();

        $queued = VehicleAvailability::queuedBookings($start->toDateString(), $end)->load('vehicle');

        // [vehicle_id][Y-m-d] => Collection<Booking>
        $grid = [];
        foreach ($queued->whereNotNull('vehicle_id') as $b) {
            $from = $b->travel_date->copy();
            $to = ($b->return_date ?? $b->travel_date)->copy();
            for ($d = $from; $d->lte($to); $d->addDay()) {
                $grid[$b->vehicle_id][$d->toDateString()][] = $b;
            }
        }

        return view('schedule.index', [
            'start' => $start,
            'days' => $days,
            'vehicles' => Vehicle::ordered()->get(),
            'grid' => $grid,
            'unassigned' => $queued->whereNull('vehicle_id')->values(),
            'today' => now()->toDateString(),
        ]);
    }
}
