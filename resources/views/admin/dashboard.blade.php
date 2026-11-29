@extends('layouts.app')
@section('title', 'จัดการคำขอใช้รถ')

@section('content')
<x-page-header title="จัดการคำขอใช้รถ" subtitle="สำหรับเจ้าหน้าที่งานพัสดุ" :crumbs="['ผู้ดูแลระบบ' => null]">
    <a href="{{ route('admin.bookings.export', array_filter(['q' => $q, 'status' => $status])) }}" class="btn-success">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
        ส่งออกข้อมูล (Excel)
    </a>
</x-page-header>

<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    {{-- ---------- สรุป ---------- --}}
    <div class="grid grid-cols-2 gap-px overflow-hidden rounded-md border border-slate-200 bg-slate-200 lg:grid-cols-4">
        @foreach ([
            ['', 'คำขอทั้งหมด', $stats['all'], 'border-brand-700'],
            ['pending', 'รออนุมัติ', $stats['pending'], 'border-amber-500'],
            ['approved', 'อนุมัติ', $stats['approved'], 'border-emerald-600'],
            ['rejected', 'ไม่อนุมัติ', $stats['rejected'], 'border-red-600'],
        ] as [$key, $label, $value, $border])
            <a href="{{ route('admin.dashboard', array_filter(['status' => $key, 'q' => $q])) }}"
               class="border-t-4 px-5 py-4 transition hover:bg-slate-50 {{ $border }} {{ (string) $status === $key ? 'bg-brand-50' : 'bg-white' }}">
                <div class="text-sm text-slate-600">{{ $label }}</div>
                <div class="text-2xl font-bold text-slate-900">{{ number_format($value) }} <span class="text-sm font-normal text-slate-500">รายการ</span></div>
            </a>
        @endforeach
    </div>

    {{-- ---------- ค้นหา ---------- --}}
    <form method="GET" action="{{ route('admin.dashboard') }}" class="card mt-6 grid gap-3 p-4 md:grid-cols-[1fr_200px_auto_auto] md:items-end">
        <div>
            <label for="q" class="label">ค้นหาด่วน</label>
            <input id="q" name="q" value="{{ $q }}" class="input" placeholder="รหัสการจอง ชื่อผู้ขอ แผนกวิชา สถานที่ปลายทาง หรือหมายเลขโทรศัพท์">
        </div>
        <div>
            <label for="status" class="label">สถานะ</label>
            <select id="status" name="status" class="input">
                <option value="">ทุกสถานะ</option>
                @foreach (\App\Models\Booking::STATUSES as $k => $v)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-primary">ค้นหา</button>
        <a href="{{ route('admin.dashboard') }}" class="btn-soft">ล้างเงื่อนไข</a>
    </form>

    {{-- ---------- ตาราง ---------- --}}
    <div class="card mt-6 overflow-x-auto">
        <table class="table-formal">
            <thead>
                <tr>
                    <th>รหัสการจอง</th>
                    <th>ผู้ขอใช้รถ</th>
                    <th>สถานที่ปลายทาง / วัตถุประสงค์</th>
                    <th>วันเวลาเดินทาง</th>
                    <th class="text-center">ผู้โดยสาร</th>
                    <th>ยานพาหนะ / พนักงานขับรถ</th>
                    <th>สถานะ</th>
                    <th class="text-right">การดำเนินการ</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $b)
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('admin.bookings.show', $b) }}" class="font-semibold text-brand-800 underline-offset-2 hover:underline">{{ $b->booking_code }}</a>
                        </td>
                        <td>
                            <div class="font-medium">{{ $b->requester_name }}</div>
                            <div class="text-xs text-slate-500">{{ $b->department }}</div>
                            <div class="text-xs text-slate-500">โทร. {{ $b->phone }}</div>
                        </td>
                        <td class="max-w-xs">
                            <div class="font-medium">{{ $b->destination }}</div>
                            <div class="line-clamp-2 text-xs text-slate-500">{{ $b->purpose }}</div>
                        </td>
                        <td class="whitespace-nowrap">
                            {{ $b->travelDateLabel(true) }}
                            <div class="text-xs text-slate-500">{{ $b->departTimeLabel() }}</div>
                        </td>
                        <td class="text-center">{{ $b->passengers }}</td>
                        <td class="text-xs">
                            <div>{{ $b->vehicle?->label() ?? '-' }}</div>
                            <div class="text-slate-500">{{ $b->driver?->name }}</div>
                        </td>
                        <td><x-status-badge :status="$b->status" /></td>
                        <td>
                            <div class="flex flex-nowrap justify-end gap-1">
                                @if ($b->status !== 'approved')
                                    <form method="POST" action="{{ route('admin.bookings.status', $b) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="approved">
                                        <button class="btn-success btn-sm">อนุมัติ</button>
                                    </form>
                                @endif
                                @if ($b->status !== 'rejected')
                                    <form method="POST" action="{{ route('admin.bookings.status', $b) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="rejected">
                                        <button class="btn-warning btn-sm">ไม่อนุมัติ</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.bookings.show', $b) }}" class="btn-sky btn-sm">จัดรถ/คนขับ</a>
                                <form method="POST" action="{{ route('admin.bookings.destroy', $b) }}" data-confirm="ยืนยันการลบรายการจอง {{ $b->booking_code }} ?">
                                    @csrf @method('DELETE')
                                    <button class="btn-danger-outline btn-sm">ลบ</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-10 text-center text-slate-500">ไม่พบรายการคำขอใช้รถ</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $bookings->links() }}</div>
</section>
@endsection
