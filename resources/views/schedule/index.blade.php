@extends('layouts.app')
@section('title', 'ตารางจองรถ')

@use('App\Models\Booking')

@section('content')
@php
    $dayNames = ['อา.', 'จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.'];
    $prev = $start->copy()->subDays(7)->toDateString();
    $next = $start->copy()->addDays(7)->toDateString();
    $isCurrent = $start->toDateString() === $today;
@endphp
<x-page-header title="ตารางจองรถ (คิวรถ)" subtitle="ตรวจสอบคิวและสภาพรถก่อนยื่นคำขอ — กดช่อง “ว่าง” เพื่อจองรถคันนั้นในวันนั้นได้ทันที">
    <a href="{{ route('vehicles.status') }}" class="btn-soft">ตรวจสอบสถานะรถ</a>
</x-page-header>

<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    {{-- ---------- เลือกช่วงสัปดาห์ ---------- --}}
    <div class="card flex flex-col gap-3 p-4 md:flex-row md:items-center md:justify-between">
        <div>
            <div class="text-xs text-slate-500">ช่วงวันที่</div>
            <div class="text-lg font-bold text-brand-900">
                {{ Booking::thaiDate($days->first(), true) }} – {{ Booking::thaiDate($days->last(), true) }}
            </div>
        </div>
        <form method="GET" action="{{ route('schedule') }}" class="flex flex-wrap items-center gap-2">
            <a href="{{ route('schedule', ['start' => $prev]) }}" class="btn-soft">‹ 7 วันก่อน</a>
            <input type="date" name="start" value="{{ $start->toDateString() }}" class="input w-auto" aria-label="เริ่มจากวันที่" onchange="this.form.submit()">
            <a href="{{ route('schedule', ['start' => $next]) }}" class="btn-soft">7 วันถัดไป ›</a>
            @unless ($isCurrent)<a href="{{ route('schedule') }}" class="btn-sky">วันนี้</a>@endunless
            <noscript><button class="btn-primary">แสดง</button></noscript>
        </form>
    </div>

    {{-- ---------- คำอธิบายสัญลักษณ์ ---------- --}}
    <div class="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-600">
        <span><span class="mr-1 inline-block h-3 w-3 rounded-sm border border-emerald-300 bg-emerald-50 align-middle"></span>ว่าง (กดเพื่อจอง)</span>
        <span><span class="mr-1 inline-block h-3 w-3 rounded-sm border border-amber-300 bg-amber-50 align-middle"></span>มีคิวแล้ว · รออนุมัติ</span>
        <span><span class="mr-1 inline-block h-3 w-3 rounded-sm border border-pastel-line bg-pastel align-middle"></span>มีคิวแล้ว · อนุมัติ</span>
        <span><span class="mr-1 inline-block h-3 w-3 rounded-sm border border-red-300 bg-red-50 align-middle"></span>ชำรุด/ซ่อมอยู่</span>
        <span><span class="mr-1 inline-block h-3 w-3 rounded-sm border border-slate-200 bg-slate-100 align-middle"></span>วันที่ผ่านมาแล้ว</span>
    </div>

    {{-- ---------- ตารางคิว ---------- --}}
    <div class="card mt-3 overflow-x-auto">
        <table class="w-full min-w-[960px] table-fixed border-collapse text-sm">
            <thead>
                <tr>
                    <th class="sticky left-0 z-10 w-48 border-b-2 border-brand-700 bg-brand-50 px-3 py-2 text-left text-xs font-semibold text-brand-800">ยานพาหนะ</th>
                    @foreach ($days as $d)
                        @php $isToday = $d->toDateString() === $today; @endphp
                        <th class="border-b-2 border-l border-brand-700 border-l-slate-200 px-2 py-2 text-center text-xs font-semibold {{ $isToday ? 'bg-brand-700 text-white' : 'bg-brand-50 text-brand-800' }}">
                            <div>{{ $dayNames[$d->dayOfWeek] }} {{ $d->day }}</div>
                            <div class="font-normal {{ $isToday ? 'text-brand-100' : 'text-slate-500' }}">{{ $isToday ? 'วันนี้' : explode(' ', Booking::thaiDate($d, true))[1] }}</div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($vehicles as $v)
                    <tr class="border-b border-slate-200">
                        <th scope="row" class="sticky left-0 z-10 bg-white px-3 py-2 text-left align-top font-normal">
                            <div class="font-semibold text-slate-900">{{ $v->plate_number }}</div>
                            <div class="text-xs text-slate-500">{{ $v->displayName() }}</div>
                            @if ($v->isUnderRepair())
                                <span class="badge-rejected mt-1">ชำรุด/ซ่อมอยู่</span>
                            @else
                                <span class="badge-approved mt-1">สภาพปกติ</span>
                            @endif
                        </th>
                        @foreach ($days as $d)
                            @php
                                $ds = $d->toDateString();
                                $jobs = $grid[$v->id][$ds] ?? [];
                                $past = $ds < $today;
                            @endphp
                            <td class="h-20 border-l border-slate-200 p-1 align-top">
                                @if ($v->isUnderRepair())
                                    <div class="flex h-full items-center justify-center rounded-sm border border-red-200 bg-red-50 px-1 text-center text-xs text-red-700"
                                         title="{{ $v->status_note }}">ซ่อม</div>
                                @elseif (count($jobs))
                                    @foreach ($jobs as $b)
                                        <a href="{{ route('status', ['code' => $b->booking_code]) }}"
                                           class="mb-1 block rounded-sm border px-1.5 py-1 text-xs leading-tight hover:underline
                                           {{ $b->status === 'approved' ? 'border-pastel-line bg-pastel text-pastel-ink' : 'border-amber-300 bg-amber-50 text-amber-900' }}"
                                           title="{{ $b->booking_code }} · {{ $b->destination }}">
                                            <div class="font-semibold">{{ $b->departTimeLabel() }}</div>
                                            <div class="truncate">{{ $b->requester_name }}</div>
                                            <div class="truncate text-[11px] opacity-80">{{ $b->destination }}</div>
                                        </a>
                                    @endforeach
                                @elseif ($past)
                                    <div class="h-full rounded-sm bg-slate-100"></div>
                                @else
                                    <a href="{{ route('bookings.create', ['date' => $ds, 'vehicle' => $v->id]) }}"
                                       class="flex h-full items-center justify-center rounded-sm border border-emerald-200 bg-emerald-50 text-xs font-medium text-emerald-700 transition hover:border-emerald-500 hover:bg-emerald-100"
                                       title="จอง {{ $v->plate_number }} วันที่ {{ Booking::thaiDate($d) }}">
                                        ว่าง · จอง
                                    </a>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-10 text-center text-slate-500">ยังไม่มีข้อมูลยานพาหนะ</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ---------- คำขอที่ยังไม่ระบุรถ ---------- --}}
    @if ($unassigned->isNotEmpty())
        <div class="card mt-6 overflow-x-auto">
            <div class="card-header">
                <h2 class="card-title">คำขอในช่วงนี้ที่ยังไม่ระบุรถ</h2>
                <span class="text-xs text-slate-500">{{ $unassigned->count() }} รายการ · รอเจ้าหน้าที่จัดสรรรถ</span>
            </div>
            <table class="table-formal">
                <thead><tr><th>วันเวลาเดินทาง</th><th>รหัสการจอง</th><th>ผู้ขอใช้รถ</th><th>สถานที่ปลายทาง</th><th>สถานะ</th></tr></thead>
                <tbody>
                    @foreach ($unassigned as $b)
                        <tr>
                            <td class="whitespace-nowrap">{{ $b->travelDateLabel(true) }} · {{ $b->departTimeLabel() }}</td>
                            <td><a href="{{ route('status', ['code' => $b->booking_code]) }}" class="font-semibold text-brand-800 hover:underline">{{ $b->booking_code }}</a></td>
                            <td>{{ $b->requester_name }}<div class="text-xs text-slate-500">{{ $b->department }}</div></td>
                            <td>{{ $b->destination }}</td>
                            <td><x-status-badge :status="$b->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <p class="mt-4 text-xs text-slate-500">
        หมายเหตุ: รถ 1 คันรับคำขอได้ 1 รายการต่อวัน คำขอที่ “รออนุมัติ” ถือเป็นคิวจนกว่าเจ้าหน้าที่จะพิจารณา หากไม่อนุมัติ คิวจะว่างอีกครั้ง
    </p>
</section>
@endsection
