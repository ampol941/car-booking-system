@extends('layouts.app')
@section('title', 'สถานะการจอง')

@section('content')
<x-page-header title="สถานะการจอง" subtitle="กรอกรหัสการจอง (Booking ID) เพื่อตรวจสอบผลการพิจารณา" />

<section class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
    <form method="GET" action="{{ route('status') }}" class="card p-5">
        <label for="code" class="label">รหัสการจอง</label>
        <div class="flex flex-col gap-2 sm:flex-row">
            <input id="code" name="code" value="{{ $code }}" inputmode="numeric" autofocus class="input sm:flex-1" placeholder="เช่น 20251101">
            <button class="btn-primary px-8">ค้นหา</button>
        </div>
    </form>

    <div class="mt-6">
        @if ($code === '')
            <p class="rounded border border-dashed border-slate-300 bg-white px-5 py-8 text-center text-sm text-slate-500">
                ท่านจะได้รับรหัสการจองหลังจากยื่นคำขอใช้รถเรียบร้อยแล้ว
            </p>
        @elseif (! $booking)
            <div class="rounded border-l-4 border-red-600 bg-red-50 px-5 py-4 text-sm text-red-900">
                <div class="font-semibold">ไม่พบข้อมูลรหัสการจอง "{{ $code }}"</div>
                <div>กรุณาตรวจสอบรหัสการจองอีกครั้ง หรือติดต่องานพัสดุ</div>
            </div>
        @else
            @include('bookings._card', ['booking' => $booking])
        @endif
    </div>
</section>
@endsection
