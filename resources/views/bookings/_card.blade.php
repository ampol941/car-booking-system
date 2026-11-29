{{-- การ์ดแสดงผลการจอง: ต้องส่ง $booking --}}
@php
    $rows = [
        'ผู้ขอใช้รถ' => $booking->requester_name,
        'แผนกวิชา/ฝ่าย' => $booking->department,
        'วัตถุประสงค์' => $booking->purpose,
        'สถานที่ปลายทาง' => $booking->destination,
        'วันและเวลาเดินทาง' => $booking->travelDateLabel().' เวลา '.$booking->departTimeLabel(),
        'วันและเวลากลับ' => $booking->returnLabel(),
        'จำนวนผู้โดยสาร' => $booking->passengers.' คน',
    ];
    if ($booking->status === 'approved') {
        $rows['ยานพาหนะ'] = $booking->vehicle?->label() ?? 'อยู่ระหว่างการจัดสรร';
        $rows['พนักงานขับรถ'] = $booking->driver
            ? $booking->driver->name.($booking->driver->phone ? ' (โทร. '.$booking->driver->phone.')' : '')
            : 'อยู่ระหว่างการจัดสรร';
    } elseif ($booking->vehicle) {
        $rows['ยานพาหนะที่ขอใช้'] = $booking->vehicle->label().($booking->status === 'pending' ? ' (จองคิวไว้ รอการพิจารณา)' : '');
    }
@endphp
<article class="card overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-brand-50 px-5 py-4">
        <div>
            <div class="text-xs text-slate-600">รหัสการจอง</div>
            <div class="text-xl font-bold tracking-wider text-brand-900">{{ $booking->booking_code }}</div>
        </div>
        <div class="text-right">
            <div class="mb-1 text-xs text-slate-600">ผลการพิจารณา</div>
            <x-status-badge :status="$booking->status" class="px-3 py-1 text-sm" />
        </div>
    </div>

    <table class="w-full text-sm">
        <tbody>
            @foreach ($rows as $label => $value)
                <tr class="border-b border-slate-100 last:border-0">
                    <th scope="row" class="w-40 bg-slate-50 px-5 py-2.5 text-left align-top font-medium text-slate-600 sm:w-48">{{ $label }}</th>
                    <td class="px-5 py-2.5 text-slate-900">{{ $value }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($booking->status === 'pending')
        <div class="border-t border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-900">
            คำขอนี้อยู่ระหว่างการพิจารณาของงานพัสดุ
        </div>
    @endif
    @if ($booking->admin_note)
        <div class="border-t border-pastel-line bg-pastel px-5 py-3 text-sm text-pastel-ink">
            <span class="font-semibold">หมายเหตุจากเจ้าหน้าที่:</span> {{ $booking->admin_note }}
        </div>
    @endif
</article>
