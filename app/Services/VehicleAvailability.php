<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * คำนวณคิวรถ: รถแต่ละคันว่างหรือไม่ในช่วงวันที่กำหนด
 *
 * กติกา: รถ 1 คันรับได้ 1 คำขอต่อวัน — คำขอที่ "รออนุมัติ" หรือ "อนุมัติ" นับเป็นคิว
 * (คำขอ "ไม่อนุมัติ" ไม่นับ) และรถที่ "ชำรุด/ซ่อมอยู่" จองไม่ได้
 */
class VehicleAvailability
{
    public const FREE = 'free';
    public const BUSY = 'busy';
    public const REPAIR = 'repair';

    public const QUEUE_STATUSES = [Booking::STATUS_PENDING, Booking::STATUS_APPROVED];

    /** คำขอที่อยู่ในคิว (รอ/อนุมัติ) และมีวันเดินทางทับช่วง [start, end] */
    public static function queuedBookings(string $start, string $end, ?int $exceptBookingId = null): EloquentCollection
    {
        return Booking::query()
            ->whereIn('status', self::QUEUE_STATUSES)
            ->whereDate('travel_date', '<=', $end)
            ->whereRaw('date(COALESCE(return_date, travel_date)) >= ?', [$start])
            ->when($exceptBookingId, fn ($q) => $q->whereKeyNot($exceptBookingId))
            ->orderBy('travel_date')
            ->orderBy('depart_time')
            ->get();
    }

    /**
     * สถานะรถทุกคันสำหรับช่วงวันที่
     *
     * @return Collection<int, array{vehicle: Vehicle, state: string, bookings: Collection}>
     */
    public static function forRange(string $start, ?string $end = null, ?int $exceptBookingId = null): Collection
    {
        $end = $end && $end >= $start ? $end : $start;
        $queued = self::queuedBookings($start, $end, $exceptBookingId)->whereNotNull('vehicle_id')->groupBy('vehicle_id');

        return Vehicle::ordered()->get()->map(function (Vehicle $v) use ($queued) {
            $bookings = $queued->get($v->id, collect());

            return [
                'vehicle' => $v,
                'state' => $v->isUnderRepair() ? self::REPAIR : ($bookings->isEmpty() ? self::FREE : self::BUSY),
                'bookings' => $bookings,
            ];
        });
    }

    /** รถคันนี้ว่างและสภาพปกติในช่วงวันที่หรือไม่ */
    public static function isBookable(Vehicle $vehicle, string $start, ?string $end = null, ?int $exceptBookingId = null): bool
    {
        $end = $end && $end >= $start ? $end : $start;

        return ! $vehicle->isUnderRepair()
            && self::queuedBookings($start, $end, $exceptBookingId)->where('vehicle_id', $vehicle->id)->isEmpty();
    }
}
