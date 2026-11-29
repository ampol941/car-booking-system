@extends('layouts.app')

@section('content')
@php
    $slides = [
        [
            'kicker' => 'ระบบจองรถออนไลน์ วิทยาลัยอาชีวศึกษาอุตรดิตถ์',
            'title' => 'จองง่าย สะดวก รวดเร็ว',
            'text' => 'บุคลากรสามารถยื่นคำขอใช้รถราชการผ่านระบบออนไลน์ได้ตลอดเวลา โดยไม่ต้องกรอกแบบฟอร์มกระดาษ',
        ],
        [
            'kicker' => 'ตรวจสอบผลการพิจารณา',
            'title' => 'ติดตามสถานะด้วยรหัสการจอง',
            'text' => 'ทราบผลการอนุมัติ ยานพาหนะ และพนักงานขับรถที่ได้รับมอบหมาย เพียงกรอกรหัสการจอง',
        ],
        [
            'kicker' => 'งานพัสดุ ฝ่ายบริหารทรัพยากร',
            'title' => 'บริหารการใช้รถราชการอย่างเป็นระบบ',
            'text' => 'จัดสรรยานพาหนะและพนักงานขับรถอย่างโปร่งใส ตรวจสอบได้ และมีข้อมูลสรุปสำหรับรายงาน',
        ],
    ];
@endphp

{{-- ---------- แบนเนอร์สไลด์ ---------- --}}
<section data-slider class="relative h-[440px] overflow-hidden bg-brand-800 sm:h-[380px]" aria-roledescription="carousel">
    {{-- ลายพื้นหลังแบบเรียบ --}}
    <div class="absolute inset-0 opacity-[0.07]" style="background-image: repeating-linear-gradient(45deg, #fff 0 1px, transparent 1px 14px);"></div>
    <div class="absolute inset-y-0 right-0 hidden w-1/3 bg-pastel-ink/30 md:block" style="clip-path: polygon(25% 0, 100% 0, 100% 100%, 0 100%);"></div>

    @foreach ($slides as $i => $s)
        <div class="slide" aria-hidden="{{ $i ? 'true' : 'false' }}">
            <div class="mx-auto flex h-full max-w-7xl items-center px-4 pb-12 sm:px-6 sm:pb-0">
                <div class="max-w-2xl text-white">
                    <div class="mb-3 flex items-center gap-3 text-sm text-brand-200">
                        <span class="h-px w-10 bg-gold"></span>{{ $s['kicker'] }}
                    </div>
                    <h1 class="text-3xl font-bold leading-snug sm:text-[2.6rem]">{{ $s['title'] }}</h1>
                    <p class="mt-3 max-w-xl text-base text-brand-100">{{ $s['text'] }}</p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('bookings.create') }}" class="btn border-white bg-white px-6 py-2.5 text-base font-semibold text-brand-800 hover:bg-brand-50">
                            เริ่มจองรถ <span aria-hidden="true">→</span>
                        </a>
                        <a href="{{ route('status') }}" class="btn border-brand-300 bg-transparent px-6 py-2.5 text-base text-white hover:bg-brand-700">
                            ตรวจสอบสถานะการจอง
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="absolute bottom-5 left-0 right-0">
        <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 sm:px-6">
            <button type="button" data-prev class="grid h-8 w-8 place-items-center rounded border border-brand-400 text-white hover:bg-brand-700" aria-label="สไลด์ก่อนหน้า">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m15 19-7-7 7-7"/></svg>
            </button>
            <div class="flex gap-1.5">
                @foreach ($slides as $i => $s)
                    <button type="button" data-dot class="h-1.5 w-2.5 bg-white/50 transition-all" aria-label="สไลด์ที่ {{ $i + 1 }}"></button>
                @endforeach
            </div>
            <button type="button" data-next class="grid h-8 w-8 place-items-center rounded border border-brand-400 text-white hover:bg-brand-700" aria-label="สไลด์ถัดไป">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
            </button>
        </div>
    </div>
</section>

<div class="mx-auto max-w-7xl px-4 sm:px-6">
    {{-- ---------- บริการ ---------- --}}
    <div class="relative grid gap-px overflow-hidden rounded-b-md border border-t-0 border-slate-200 bg-slate-200 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            [route('vehicles.status'), 'ตรวจสอบสถานะรถ', 'รถพร้อมใช้งานหรือชำรุด/ซ่อมอยู่', 'M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085'],
            [route('bookings.create'), 'ยื่นคำขอใช้รถ', 'กรอกแบบฟอร์มขออนุญาตใช้รถราชการ', 'M12 4.5v15m7.5-7.5h-15'],
            [route('schedule'), 'ตารางจองรถ', 'ดูรายการจองรถของวันนี้และวันอื่น ๆ', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'],
            [route('status'), 'สถานะการจอง', 'ค้นหาผลการพิจารณาด้วยรหัสการจอง', 'm21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z'],
        ] as [$url, $title, $desc, $icon])
            <a href="{{ $url }}" class="group flex items-start gap-4 bg-white p-5 transition hover:bg-brand-50">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded bg-pastel text-pastel-ink group-hover:bg-brand-700 group-hover:text-white">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                </span>
                <span>
                    <span class="block font-semibold text-brand-900">{{ $title }}</span>
                    <span class="block text-sm text-slate-600">{{ $desc }}</span>
                </span>
            </a>
        @endforeach
    </div>

    <div class="mt-10 grid gap-6 lg:grid-cols-3">
        {{-- ---------- ขั้นตอน ---------- --}}
        <section class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">ขั้นตอนการขอใช้รถราชการ</h2></div>
            <ol class="divide-y divide-slate-100">
                @foreach ([
                    ['ยื่นคำขอใช้รถ', 'เข้าสู่ระบบด้วยบัญชีบุคลากร แล้วกรอกวัตถุประสงค์ สถานที่ปลายทาง วันและเวลาเดินทาง และจำนวนผู้โดยสาร'],
                    ['เจ้าหน้าที่พิจารณา', 'งานพัสดุตรวจสอบคำขอ จัดสรรยานพาหนะและพนักงานขับรถ แล้วบันทึกผลการพิจารณา'],
                    ['ตรวจสอบผลและเดินทาง', 'ตรวจสอบสถานะด้วยรหัสการจองที่ได้รับ หากได้รับอนุมัติ ระบบจะแสดงรถและพนักงานขับรถที่ได้รับมอบหมาย'],
                ] as $n => [$t, $d])
                    <li class="flex gap-4 px-5 py-4">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full border-2 border-brand-700 text-sm font-bold text-brand-700">{{ $n + 1 }}</span>
                        <div>
                            <div class="font-semibold text-slate-900">{{ $t }}</div>
                            <p class="text-sm text-slate-600">{{ $d }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- ---------- สถิติ ---------- --}}
        <section class="card">
            <div class="card-header"><h2 class="card-title">สถิติคำขอใช้รถ</h2></div>
            <dl class="divide-y divide-slate-100">
                @foreach ([
                    ['คำขอทั้งหมด', $stats['total'], 'text-brand-800'],
                    ['อนุมัติแล้ว', $stats['approved'], 'text-emerald-700'],
                    ['รอการพิจารณา', $stats['pending'], 'text-amber-700'],
                ] as [$label, $value, $color])
                    <div class="flex items-center justify-between px-5 py-4">
                        <dt class="text-sm text-slate-600">{{ $label }}</dt>
                        <dd class="text-2xl font-bold {{ $color }}">{{ number_format($value) }} <span class="text-sm font-normal text-slate-500">รายการ</span></dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    {{-- ---------- ข้อควรทราบ ---------- --}}
    <section class="mt-6 rounded-md border border-pastel-line bg-pastel px-5 py-4 text-sm text-pastel-ink">
        <div class="font-semibold">ข้อควรทราบ</div>
        <ul class="mt-1 list-disc space-y-0.5 pl-5">
            <li>การยื่นคำขอใช้รถต้องเข้าสู่ระบบด้วยบัญชีบุคลากรของวิทยาลัย</li>
            <li>โปรดเก็บรหัสการจองไว้สำหรับตรวจสอบสถานะ</li>
            <li>หากต้องการแก้ไขหรือยกเลิกคำขอ กรุณาติดต่องานพัสดุ</li>
        </ul>
    </section>
</div>
@endsection
