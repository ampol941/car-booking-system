@extends('layouts.app')
@section('title', 'คำขอ '.$booking->booking_code)

@section('content')
<x-page-header :title="'รายละเอียดคำขอ '.$booking->booking_code" :crumbs="['จัดการคำขอใช้รถ' => route('admin.dashboard')]" />

<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-3">
            @include('bookings._card', ['booking' => $booking])

            <div class="card">
                <div class="card-header"><h2 class="card-title">ข้อมูลการดำเนินการ</h2></div>
                <table class="w-full text-sm">
                    @foreach ([
                        'หมายเลขโทรศัพท์ผู้ขอ' => $booking->phone,
                        'บัญชีผู้ยื่นคำขอ' => $booking->user?->email ?? '-',
                        'วันที่ยื่นคำขอ' => $booking->created_at ? \App\Models\Booking::thaiDate($booking->created_at).' เวลา '.$booking->created_at->format('H:i').' น.' : '-',
                        'ผู้พิจารณา' => $booking->reviewer?->name ?? '-',
                        'วันที่พิจารณา' => $booking->reviewed_at ? \App\Models\Booking::thaiDate($booking->reviewed_at).' เวลา '.$booking->reviewed_at->format('H:i').' น.' : '-',
                        'หมายเหตุจากผู้ขอ' => $booking->note ?: '-',
                    ] as $label => $value)
                        <tr class="border-b border-slate-100 last:border-0">
                            <th scope="row" class="w-40 bg-slate-50 px-5 py-2.5 text-left font-medium text-slate-600 sm:w-48">{{ $label }}</th>
                            <td class="px-5 py-2.5">{{ $value }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        </div>

        <div class="space-y-6 lg:col-span-2">
            {{-- จัดสรรรถ / คนขับ --}}
            <form method="POST" action="{{ route('admin.bookings.assign', $booking) }}" class="card">
                @csrf @method('PATCH')
                <div class="card-header"><h2 class="card-title">จัดสรรยานพาหนะและพนักงานขับรถ</h2></div>
                <div class="space-y-4 p-5">
                    <div>
                        <label for="vehicle_id" class="label">ยานพาหนะ</label>
                        <select id="vehicle_id" name="vehicle_id" class="input">
                            <option value="">— ยังไม่ระบุ —</option>
                            @foreach ($vehicles->groupBy(fn ($v) => $v->typeLabel()) as $type => $group)
                                <optgroup label="{{ $type }}">
                                    @foreach ($group as $v)
                                        <option value="{{ $v->id }}" @selected(old('vehicle_id', $booking->vehicle_id) == $v->id)>
                                            {{ $v->plate_number }}{{ $v->name ? ' · '.$v->name : '' }}{{ isset($busy[$v->id]) ? ' — ชนคิว ('.implode(', ', $busy[$v->id]).')' : '' }}{{ $v->isUnderRepair() ? ' — ชำรุด/ซ่อมอยู่' : '' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">แสดงเฉพาะรถสภาพปกติ รถที่ชำรุด/ซ่อมอยู่จะไม่แสดงในรายการ</p>
                        @error('vehicle_id')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="driver_id" class="label">พนักงานขับรถ</label>
                        <select id="driver_id" name="driver_id" class="input">
                            <option value="">— ยังไม่ระบุ —</option>
                            @foreach ($drivers as $d)
                                <option value="{{ $d->id }}" @selected(old('driver_id', $booking->driver_id) == $d->id)>{{ $d->name }}{{ $d->phone ? ' (โทร. '.$d->phone.')' : '' }}</option>
                            @endforeach
                        </select>
                        @error('driver_id')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="admin_note" class="label">หมายเหตุถึงผู้ขอใช้รถ</label>
                        <textarea id="admin_note" name="admin_note" rows="3" class="input">{{ old('admin_note', $booking->admin_note) }}</textarea>
                    </div>
                    @if ($booking->status !== 'approved')
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="approve" value="1" checked class="h-4 w-4 accent-brand-700"> อนุมัติคำขอพร้อมกับการบันทึก
                        </label>
                    @endif
                </div>
                <div class="border-t border-slate-200 bg-slate-50 px-5 py-3 text-right">
                    <button class="btn-primary">บันทึกข้อมูล</button>
                </div>
            </form>

            {{-- ผลการพิจารณา --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">ผลการพิจารณา</h2></div>
                <div class="grid grid-cols-3 gap-2 p-5">
                    @foreach (['approved' => 'btn-success', 'pending' => 'btn-warning', 'rejected' => 'btn-danger'] as $st => $cls)
                        <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $st }}">
                            <button class="{{ $cls }} btn-sm w-full py-2" @disabled($booking->status === $st)>
                                {{ \App\Models\Booking::STATUSES[$st] }}
                            </button>
                        </form>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" data-confirm="ยืนยันการลบรายการจอง {{ $booking->booking_code }} ?" class="border-t border-slate-200 px-5 py-3">
                    @csrf @method('DELETE')
                    <button class="btn-danger-outline w-full">ลบรายการคำขอนี้</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
