@extends('layouts.app')
@section('title', 'ยื่นคำขอใช้รถ')

@section('content')
@php
    $startVal = old('travel_date', $prefillDate);
    $endVal = old('return_date');
    $pickerStart = rescue(fn () => \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', (string) $startVal)->toDateString(), null, false);
    $pickerEnd = rescue(fn () => \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', (string) $endVal)->toDateString(), null, false);
@endphp
<x-page-header title="แบบคำขออนุญาตใช้รถราชการ" subtitle="เลือกวันที่และรถที่ว่างจากคิว แล้วกรอกรายละเอียดให้ครบถ้วน ช่องที่มีเครื่องหมาย * จำเป็นต้องกรอก">
    <a href="{{ route('schedule') }}" class="btn-soft">ดูตารางจองรถ</a>
</x-page-header>

<section class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
    @if ($errors->any())
        <div class="mb-4 rounded border-l-4 border-red-600 bg-red-50 px-4 py-3 text-sm text-red-900">
            กรุณาตรวจสอบข้อมูลที่ระบุไม่ถูกต้อง ({{ $errors->count() }} รายการ)
        </div>
    @endif

    <form method="POST" action="{{ route('bookings.store') }}" class="card" novalidate>
        @csrf

        <div class="space-y-8 p-6 sm:p-8">
            {{-- ส่วนที่ 1: วันเวลา + เลือกรถตามคิว --}}
            <fieldset>
                <legend class="section-title w-full">ส่วนที่ 1 วันเวลาเดินทางและยานพาหนะ</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="travel_date" class="label">วันที่เดินทาง <span class="text-red-600">*</span></label>
                        <input id="travel_date" name="travel_date" type="date" min="{{ now()->toDateString() }}" value="{{ $startVal }}" required
                               class="input @error('travel_date') input-error @enderror">
                        @error('travel_date')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="depart_time" class="label">เวลาออกเดินทาง <span class="text-red-600">*</span></label>
                        <input id="depart_time" name="depart_time" type="time" value="{{ old('depart_time') }}" required
                               class="input @error('depart_time') input-error @enderror">
                        @error('depart_time')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="return_date" class="label">วันที่เดินทางกลับ <span class="text-xs font-normal text-slate-500">(กรณีค้างคืน)</span></label>
                        <input id="return_date" name="return_date" type="date" min="{{ now()->toDateString() }}" value="{{ $endVal }}"
                               class="input @error('return_date') input-error @enderror">
                        @error('return_date')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="return_time" class="label">เวลาเดินทางกลับ (โดยประมาณ)</label>
                        <input id="return_time" name="return_time" type="time" value="{{ old('return_time') }}"
                               class="input @error('return_time') input-error @enderror">
                        @error('return_time')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-5">
                    <div class="label">เลือกยานพาหนะ <span class="text-red-600">*</span>
                        <span class="text-xs font-normal text-slate-500">— เลือกได้เฉพาะรถที่ว่างและสภาพปกติ</span>
                    </div>
                    <div id="vehicle-picker" data-vehicle-picker data-url="{{ route('bookings.availability') }}" aria-live="polite">
                        @include('bookings._vehicle_picker', [
                            'start' => $pickerStart,
                            'end' => $pickerEnd ?? $pickerStart,
                            'items' => $pickerStart ? \App\Services\VehicleAvailability::forRange($pickerStart, $pickerEnd ?? $pickerStart) : collect(),
                            'selected' => (int) old('vehicle_id', $prefillVehicle) ?: null,
                        ])
                    </div>
                    @error('vehicle_id')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </fieldset>

            {{-- ส่วนที่ 2 --}}
            <fieldset>
                <legend class="section-title w-full">ส่วนที่ 2 รายละเอียดการเดินทาง</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="purpose" class="label">วัตถุประสงค์ในการใช้รถ <span class="text-red-600">*</span></label>
                        <textarea id="purpose" name="purpose" rows="3" required
                                  class="input @error('purpose') input-error @enderror" placeholder="เช่น นำนักเรียนเข้าร่วมการแข่งขันทักษะวิชาชีพ">{{ old('purpose') }}</textarea>
                        @error('purpose')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="destination" class="label">สถานที่ปลายทาง <span class="text-red-600">*</span></label>
                        <input id="destination" name="destination" value="{{ old('destination') }}" required
                               class="input @error('destination') input-error @enderror" placeholder="ชื่อสถานที่ อำเภอ จังหวัด">
                        @error('destination')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="passengers" class="label">จำนวนผู้โดยสาร (คน) <span class="text-red-600">*</span></label>
                        <input id="passengers" name="passengers" type="number" min="1" max="60" value="{{ old('passengers', 1) }}" required
                               class="input @error('passengers') input-error @enderror">
                        @error('passengers')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="note" class="label">หมายเหตุ</label>
                        <textarea id="note" name="note" rows="2" class="input @error('note') input-error @enderror"
                                  placeholder="เช่น จุดนัดขึ้นรถ หรือสัมภาระที่ต้องขนย้าย">{{ old('note') }}</textarea>
                        @error('note')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            {{-- ส่วนที่ 3 --}}
            <fieldset>
                <legend class="section-title w-full">ส่วนที่ 3 ข้อมูลผู้ขอใช้รถ</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="requester_name" class="label">ชื่อ-นามสกุล <span class="text-red-600">*</span></label>
                        <input id="requester_name" name="requester_name" value="{{ old('requester_name', $user->name) }}" required
                               class="input @error('requester_name') input-error @enderror">
                        @error('requester_name')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="phone" class="label">หมายเลขโทรศัพท์ <span class="text-red-600">*</span></label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" required
                               class="input @error('phone') input-error @enderror" placeholder="0xx-xxx-xxxx">
                        @error('phone')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="department" class="label">แผนกวิชา/ฝ่าย (หน่วยเบิก) <span class="text-red-600">*</span></label>
                        @php $selectedDept = old('department', $user->department); @endphp
                        <select id="department" name="department" required data-searchable-select
                                data-placeholder="พิมพ์ค้นหา เช่น บัญชี, พัสดุ, ท่องเที่ยว"
                                class="input @error('department') input-error @enderror">
                            <option value="" disabled @selected(! in_array($selectedDept, \App\Models\Booking::departmentList(), true))>— เลือกหน่วยเบิก / สาขาวิชา —</option>
                            @foreach ($departments as $group => $items)
                                <optgroup label="{{ $group }}">
                                    @foreach ($items as $d)
                                        <option value="{{ $d }}" @selected($selectedDept === $d)>{{ $d }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('department')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p class="text-xs text-slate-500">เมื่อส่งคำขอแล้ว รถที่เลือกจะถูกจองคิวไว้ระหว่างรอเจ้าหน้าที่พิจารณา</p>
            <div class="flex gap-2">
                <a href="{{ route('home') }}" class="btn-soft">ยกเลิก</a>
                <button type="submit" class="btn-primary px-6">ส่งคำขอใช้รถ</button>
            </div>
        </div>
    </form>
</section>
@endsection
