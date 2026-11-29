<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $fillable = ['name', 'plate_number', 'type', 'status', 'status_note'];

    public const TYPES = [
        'van' => 'รถตู้',
        'pickup4' => 'รถกระบะ 4 ประตู',
        'truck6' => 'รถหกล้อโดยสาร',
        'cargo' => 'รถกระบะสำหรับขนของ',
    ];

    public const STATUS_NORMAL = 'normal';
    public const STATUS_REPAIR = 'repair';

    public const STATUSES = [
        self::STATUS_NORMAL => 'ปกติ',
        self::STATUS_REPAIR => 'ชำรุด/ซ่อมอยู่',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isUnderRepair(): bool
    {
        return $this->status === self::STATUS_REPAIR;
    }

    /** ชื่อที่แสดง: ใช้ชื่อเรียกถ้ามี ไม่งั้นใช้ประเภทรถ */
    public function displayName(): string
    {
        return $this->name ?: $this->typeLabel();
    }

    /** เช่น "รถตู้ (นข 1676 อุตรดิตถ์)" */
    public function label(): string
    {
        return "{$this->displayName()} ({$this->plate_number})";
    }

    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_NORMAL);
    }

    /** เรียงตามลำดับประเภทใน TYPES แล้วตามทะเบียน */
    public function scopeOrdered(Builder $query): Builder
    {
        $case = 'CASE type';
        foreach (array_keys(self::TYPES) as $i => $type) {
            $case .= " WHEN '{$type}' THEN {$i}"; // ค่าคงที่จาก TYPES ไม่ใช่ input ผู้ใช้
        }

        return $query->orderByRaw($case.' ELSE 99 END')->orderBy('plate_number');
    }
}
