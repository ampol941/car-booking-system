@extends('layouts.app')
@section('title', 'ประวัติการขอใช้รถ')

@section('content')
<x-page-header title="ประวัติการขอใช้รถ" subtitle="รายการคำขอใช้รถทั้งหมดของท่าน">
    <a href="{{ route('bookings.create') }}" class="btn-primary">ยื่นคำขอใช้รถ</a>
</x-page-header>

<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    @php $current = (string) request('status'); @endphp
    <div class="mb-4 flex flex-wrap gap-1 border-b border-slate-200">
        @foreach (['' => 'ทั้งหมด'] + \App\Models\Booking::STATUSES as $key => $label)
            <a href="{{ route('bookings.mine', array_filter(['status' => $key])) }}"
               class="-mb-px border-b-2 px-4 py-2 text-sm {{ $current === (string) $key ? 'border-brand-700 font-semibold text-brand-800' : 'border-transparent text-slate-600 hover:text-brand-700' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card overflow-x-auto">
        <table class="table-formal">
            <thead>
                <tr>
                    <th>รหัสการจอง</th>
                    <th>วันที่เดินทาง</th>
                    <th>สถานที่ปลายทาง / วัตถุประสงค์</th>
                    <th class="text-center">ผู้โดยสาร</th>
                    <th>ยานพาหนะ</th>
                    <th>สถานะ</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $b)
                    <tr>
                        <td class="whitespace-nowrap font-semibold text-brand-800">{{ $b->booking_code }}</td>
                        <td class="whitespace-nowrap">{{ $b->travelDateLabel(true) }}<div class="text-xs text-slate-500">{{ $b->departTimeLabel() }}</div></td>
                        <td>
                            <div class="font-medium">{{ $b->destination }}</div>
                            <div class="text-xs text-slate-500">{{ $b->purpose }}</div>
                        </td>
                        <td class="text-center">{{ $b->passengers }}</td>
                        <td class="text-xs">{{ $b->vehicle?->label() ?? '-' }}</td>
                        <td><x-status-badge :status="$b->status" /></td>
                        <td class="text-right"><a href="{{ route('status', ['code' => $b->booking_code]) }}" class="btn-soft btn-sm">รายละเอียด</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-slate-500">ไม่พบรายการคำขอใช้รถ</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $bookings->links() }}</div>
</section>
@endsection
