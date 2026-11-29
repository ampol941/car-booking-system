<?php

namespace App\Exports;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BookingsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        private ?string $search = null,
        private ?string $status = null,
    ) {}

    public function query(): Builder
    {
        return Booking::query()
            ->with(['vehicle', 'driver'])
            ->search($this->search)
            ->status($this->status)
            ->orderBy('travel_date')
            ->orderBy('depart_time');
    }

    public function headings(): array
    {
        return [
            'รหัสการจอง', 'ชื่อผู้จอง', 'แผนกวิชา/ฝ่าย', 'เบอร์โทร', 'วัตถุประสงค์', 'ปลายทาง',
            'วันที่เดินทาง', 'เวลาออกเดินทาง', 'วันเวลากลับ', 'จำนวนผู้โดยสาร',
            'สถานะ', 'รถที่ใช้', 'พนักงานขับรถ', 'หมายเหตุ (เจ้าหน้าที่)', 'วันที่ส่งคำขอ',
        ];
    }

    /** @param  Booking  $b */
    public function map($b): array
    {
        return [
            (string) $b->booking_code,
            $b->requester_name,
            $b->department,
            $b->phone,
            $b->purpose,
            $b->destination,
            $b->travelDateLabel(),
            $b->departTimeLabel(),
            $b->returnLabel(),
            $b->passengers,
            $b->statusLabel(),
            $b->vehicle?->label() ?? '-',
            $b->driver?->name ?? '-',
            $b->admin_note ?? '-',
            $b->created_at?->format('d/m/Y H:i'),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '6D28D9']],
            ],
        ];
    }

    public function title(): string
    {
        return 'รายการจองรถ';
    }
}
