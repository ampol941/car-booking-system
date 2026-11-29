@extends('layouts.app')
@section('title', 'ตรวจสอบสถานะรถ')

@section('content')
<x-page-header title="ตรวจสอบสถานะรถ" subtitle="ข้อมูลยานพาหนะของวิทยาลัย สภาพรถ และการใช้งานประจำวัน">
    <a href="{{ route('schedule') }}" class="btn-soft">ตารางจองรถ</a>
    <a href="{{ route('bookings.create') }}" class="btn-primary">ยื่นคำขอใช้รถ</a>
</x-page-header>

<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    {{-- ---------- สรุป ---------- --}}
    <div class="grid grid-cols-2 gap-px overflow-hidden rounded-md border border-slate-200 bg-slate-200 lg:grid-cols-4">
        @foreach ([
            ['ยานพาหนะทั้งหมด', $stats['all'], 'คัน', 'border-brand-700'],
            ['สภาพปกติ พร้อมใช้งาน', $stats['normal'], 'คัน', 'border-emerald-600'],
            ['ชำรุด/ซ่อมอยู่', $stats['repair'], 'คัน', 'border-red-600'],
            ['มีภารกิจวันนี้', $stats['busy'], 'คัน', 'border-pastel-ink'],
        ] as [$label, $value, $unit, $border])
            <div class="border-t-4 bg-white px-5 py-4 {{ $border }}">
                <div class="text-sm text-slate-600">{{ $label }}</div>
                <div class="text-2xl font-bold text-slate-900">{{ $value }} <span class="text-sm font-normal text-slate-500">{{ $unit }}</span></div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 card overflow-x-auto">
        <div class="card-header">
            <h2 class="card-title">รายการยานพาหนะ</h2>
            <span class="text-xs text-slate-500">ข้อมูล ณ วันที่ {{ \App\Models\Booking::thaiDate($today) }} เวลา {{ $today->format('H:i') }} น.</span>
        </div>
        <table class="table-formal">
            <thead>
                <tr>
                    <th class="w-12 text-center">ลำดับ</th>
                    <th>หมายเลขทะเบียน</th>
                    <th>ประเภทรถ</th>
                    <th>สภาพรถ</th>
                    <th>การใช้งานวันนี้</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vehicles as $i => $v)
                    @php $jobs = $todayJobs->get($v->id, collect()); @endphp
                    <tr>
                        <td class="text-center text-slate-500">{{ $i + 1 }}</td>
                        <td class="whitespace-nowrap font-semibold text-slate-900">
                            {{ $v->plate_number }}
                            @if ($v->name)<div class="text-xs font-normal text-slate-500">{{ $v->name }}</div>@endif
                        </td>
                        <td>{{ $v->typeLabel() }}</td>
                        <td>
                            @if ($v->isUnderRepair())
                                <span class="badge-rejected">ชำรุด/ซ่อมอยู่</span>
                                @if ($v->status_note)<div class="mt-1 text-xs text-red-800">{{ $v->status_note }}</div>@endif
                            @else
                                <span class="badge-approved">ปกติ พร้อมใช้งาน</span>
                            @endif
                        </td>
                        <td class="text-sm">
                            @if ($v->isUnderRepair())
                                <span class="text-slate-400">งดใช้งาน</span>
                            @elseif ($jobs->isEmpty())
                                <span class="text-emerald-700">ว่าง</span>
                            @else
                                @foreach ($jobs as $job)
                                    <div class="{{ $loop->first ? '' : 'mt-1 border-t border-slate-100 pt-1' }}">
                                        <span class="font-medium">{{ $job->departTimeLabel() }}</span>
                                        → {{ $job->destination }}
                                        <span class="text-xs text-slate-500">({{ $job->booking_code }})</span>
                                    </div>
                                @endforeach
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-slate-500">ยังไม่มีข้อมูลยานพาหนะ</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-3 text-xs text-slate-500">
        "การใช้งานวันนี้" แสดงเฉพาะคำขอที่ได้รับอนุมัติและจัดสรรรถแล้ว ดูรายการจองทั้งหมดได้ที่
        <a href="{{ route('schedule') }}" class="text-brand-700 underline">ตารางจองรถ</a>
    </p>
</section>
@endsection
