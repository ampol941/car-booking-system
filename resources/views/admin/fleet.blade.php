@extends('layouts.app')
@section('title', 'ข้อมูลยานพาหนะ')

@section('content')
<x-page-header title="ข้อมูลยานพาหนะและพนักงานขับรถ" subtitle="ข้อมูลสำหรับจัดสรรให้กับคำขอใช้รถ" :crumbs="['ผู้ดูแลระบบ' => route('admin.dashboard')]" />

<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    <div class="grid gap-6 lg:grid-cols-2">
        {{-- ---------- ยานพาหนะ ---------- --}}
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">ยานพาหนะ</h2>
                <span class="text-xs text-slate-500">ทั้งหมด {{ $vehicles->count() }} คัน</span>
            </div>
            <form method="POST" action="{{ route('admin.vehicles.store') }}" class="grid gap-3 border-b border-slate-200 p-5 sm:grid-cols-2">
                @csrf
                <div>
                    <label for="plate_number" class="label">หมายเลขทะเบียน <span class="text-red-600">*</span></label>
                    <input id="plate_number" name="plate_number" value="{{ old('plate_number') }}" class="input @error('plate_number') input-error @enderror" placeholder="เช่น นข 1676 อุตรดิตถ์" required>
                </div>
                <div>
                    <label for="type" class="label">ประเภทรถ <span class="text-red-600">*</span></label>
                    <select id="type" name="type" class="input">
                        @foreach ($types as $k => $v)<option value="{{ $k }}" @selected(old('type', 'van') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="vname" class="label">ชื่อเรียก (ไม่บังคับ)</label>
                    <input id="vname" name="name" value="{{ old('name') }}" class="input">
                </div>
                @if ($errors->hasAny(['plate_number', 'type', 'name']))
                    <p class="error-text sm:col-span-2">{{ $errors->first() }}</p>
                @endif
                <div class="text-right sm:col-span-2"><button class="btn-primary">เพิ่มยานพาหนะ</button></div>
            </form>

            <div class="overflow-x-auto">
                <table class="table-formal">
                    <thead><tr><th>ทะเบียน</th><th>ประเภท</th><th>สภาพรถ</th><th class="text-right">การดำเนินการ</th></tr></thead>
                    <tbody>
                        @forelse ($vehicles as $v)
                            <tr>
                                <td class="whitespace-nowrap font-medium">{{ $v->plate_number }}@if($v->name)<div class="text-xs font-normal text-slate-500">{{ $v->name }}</div>@endif
                                    <div class="text-xs font-normal text-slate-500">ใช้งาน {{ $v->bookings_count }} ครั้ง</div></td>
                                <td>{{ $v->typeLabel() }}</td>
                                <td>
                                    @if ($v->isUnderRepair())
                                        <span class="badge-rejected">ชำรุด/ซ่อมอยู่</span>
                                        @if ($v->status_note)<div class="mt-1 text-xs text-red-800">{{ $v->status_note }}</div>@endif
                                    @else
                                        <span class="badge-approved">ปกติ</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-start justify-end gap-1">
                                        @if ($v->isUnderRepair())
                                            <form method="POST" action="{{ route('admin.vehicles.status', $v) }}">@csrf @method('PATCH')
                                                <input type="hidden" name="status" value="normal">
                                                <button class="btn-success btn-sm">ซ่อมเสร็จ/พร้อมใช้งาน</button>
                                            </form>
                                        @else
                                            <details class="group relative">
                                                <summary class="btn-warning btn-sm list-none">แจ้งชำรุด</summary>
                                                <form method="POST" action="{{ route('admin.vehicles.status', $v) }}"
                                                      class="absolute right-0 z-10 mt-1 w-64 space-y-2 rounded border border-slate-300 bg-white p-3 text-left shadow-lg">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="repair">
                                                    <label class="label" for="note-{{ $v->id }}">อาการ/รายละเอียด (ไม่บังคับ)</label>
                                                    <input id="note-{{ $v->id }}" name="status_note" class="input" placeholder="เช่น ส่งซ่อมแอร์ คาดว่าเสร็จ 15 พ.ย.">
                                                    <button class="btn-danger btn-sm w-full">บันทึกว่าชำรุด/ซ่อมอยู่</button>
                                                </form>
                                            </details>
                                        @endif
                                        <form method="POST" action="{{ route('admin.vehicles.destroy', $v) }}" data-confirm="ยืนยันการลบยานพาหนะ {{ $v->plate_number }} ?">@csrf @method('DELETE')
                                            <button class="btn-danger-outline btn-sm">ลบ</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-slate-500">ยังไม่มีข้อมูลยานพาหนะ</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ---------- พนักงานขับรถ ---------- --}}
        <div class="card self-start">
            <div class="card-header">
                <h2 class="card-title">พนักงานขับรถ</h2>
                <span class="text-xs text-slate-500">ทั้งหมด {{ $drivers->count() }} คน</span>
            </div>
            <form method="POST" action="{{ route('admin.drivers.store') }}" class="grid gap-3 border-b border-slate-200 p-5 sm:grid-cols-2">
                @csrf
                <div>
                    <label for="dname" class="label">ชื่อ-นามสกุล <span class="text-red-600">*</span></label>
                    <input id="dname" name="name" class="input" required>
                </div>
                <div>
                    <label for="dphone" class="label">หมายเลขโทรศัพท์</label>
                    <input id="dphone" name="phone" class="input">
                </div>
                <div class="text-right sm:col-span-2"><button class="btn-primary">เพิ่มพนักงานขับรถ</button></div>
            </form>

            <div class="overflow-x-auto">
                <table class="table-formal">
                    <thead><tr><th>ชื่อ-นามสกุล</th><th>โทรศัพท์</th><th class="text-center">ปฏิบัติงาน (ครั้ง)</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($drivers as $d)
                            <tr class="{{ $d->is_active ? '' : 'text-slate-400' }}">
                                <td class="font-medium">{{ $d->name }}@unless($d->is_active)<div class="text-xs font-normal">งดปฏิบัติงาน</div>@endunless</td>
                                <td class="whitespace-nowrap">{{ $d->phone ?: '-' }}</td>
                                <td class="text-center">{{ $d->bookings_count }}</td>
                                <td>
                                    <div class="flex justify-end gap-1">
                                        <form method="POST" action="{{ route('admin.drivers.toggle', $d) }}">@csrf @method('PATCH')
                                            <button class="btn-soft btn-sm">{{ $d->is_active ? 'งดปฏิบัติงาน' : 'เปิดใช้งาน' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.drivers.destroy', $d) }}" data-confirm="ยืนยันการลบ {{ $d->name }} ?">@csrf @method('DELETE')
                                            <button class="btn-danger-outline btn-sm">ลบ</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-slate-500">ยังไม่มีข้อมูลพนักงานขับรถ</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
