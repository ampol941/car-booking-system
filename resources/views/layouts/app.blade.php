<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#bc0202">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-uvc.jpg') }}">
    <title>@hasSection('title')@yield('title') | @endif ระบบจองรถออนไลน์ วิทยาลัยอาชีวศึกษาอุตรดิตถ์</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    @php
        $navItems = [
            ['route' => 'home', 'label' => 'หน้าหลัก', 'show' => true],
            ['route' => 'vehicles.status', 'label' => 'ตรวจสอบสถานะ', 'show' => true],
            ['route' => 'bookings.create', 'label' => 'ยื่นคำขอใช้รถ', 'show' => true],
            ['route' => 'schedule', 'label' => 'ตารางจองรถ', 'show' => true],
            ['route' => 'status', 'label' => 'สถานะการจอง', 'show' => true],
            ['route' => 'bookings.mine', 'label' => 'ประวัติของฉัน', 'show' => auth()->check()],
            ['route' => 'admin.dashboard', 'label' => 'จัดการคำขอ', 'show' => auth()->user()?->isAdmin()],
            ['route' => 'admin.fleet', 'label' => 'ข้อมูลยานพาหนะ', 'show' => auth()->user()?->isAdmin()],
        ];
        $isActive = fn ($r) => request()->routeIs($r) || ($r === 'admin.dashboard' && request()->routeIs('admin.bookings.*'));
    @endphp

    {{-- ---------- แถบบนสุด ---------- --}}
    <div class="bg-brand-900 text-xs text-brand-100">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-1.5 sm:px-6">
            <span class="hidden sm:inline">สำนักงานคณะกรรมการการอาชีวศึกษา กระทรวงศึกษาธิการ</span>
            <span class="sm:hidden">สอศ. กระทรวงศึกษาธิการ</span>
            @auth
                <div class="flex items-center gap-3">
                    <span>{{ auth()->user()->name }} <span class="text-brand-300">({{ auth()->user()->roleLabel() }})</span></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="underline-offset-2 hover:underline cursor-pointer">ออกจากระบบ</button>
                    </form>
                </div>
            @else
                <a href="{{ route('login') }}" class="underline-offset-2 hover:underline">เข้าสู่ระบบสำหรับบุคลากร</a>
            @endauth
        </div>
    </div>

    {{-- ---------- ส่วนหัวหน่วยงาน ---------- --}}
    <header class="border-b-4 border-gold bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-4">
                <img src="{{ asset('images/logo-uvc.jpg') }}" alt="ตราวิทยาลัยอาชีวศึกษาอุตรดิตถ์"
                     class="h-16 w-16 shrink-0 rounded-full object-cover sm:h-[72px] sm:w-[72px]" width="72" height="72">
                <span class="leading-tight">
                    <span class="block text-lg font-bold text-brand-800 sm:text-2xl">วิทยาลัยอาชีวศึกษาอุตรดิตถ์</span>
                    <span class="block text-sm font-semibold tracking-wide text-slate-600 sm:text-base">Uttaradit Vocational College</span>
                    <span class="mt-0.5 block text-xs text-gold sm:text-sm">ระบบจองรถออนไลน์</span>
                </span>
            </a>
            <button type="button" class="btn-soft btn-sm lg:hidden" data-menu-toggle="mobile-menu" aria-label="เปิดเมนู">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                เมนู
            </button>
        </div>

        {{-- เมนูหลัก --}}
        <nav class="hidden bg-brand-700 lg:block" aria-label="เมนูหลัก">
            <div class="mx-auto flex max-w-7xl px-4 sm:px-6">
                @foreach ($navItems as $item)
                    @if ($item['show'])
                        <a href="{{ route($item['route']) }}"
                           class="border-b-2 px-3.5 py-2.5 text-sm font-medium whitespace-nowrap transition {{ $isActive($item['route']) ? 'border-gold bg-brand-800 text-white' : 'border-transparent text-brand-100 hover:bg-brand-800 hover:text-white' }}">
                            {{ $item['label'] }}
                        </a>
                    @endif
                @endforeach
            </div>
        </nav>

        <nav id="mobile-menu" class="hidden border-t border-slate-200 bg-white lg:hidden" aria-label="เมนูหลัก">
            @foreach ($navItems as $item)
                @if ($item['show'])
                    <a href="{{ route($item['route']) }}"
                       class="block border-l-4 px-4 py-2.5 text-sm {{ $isActive($item['route']) ? 'border-brand-700 bg-brand-50 font-semibold text-brand-800' : 'border-transparent text-slate-700' }}">
                        {{ $item['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>
    </header>

    {{-- ---------- ข้อความแจ้ง ---------- --}}
    @foreach (['success' => 'border-emerald-600 bg-emerald-50 text-emerald-900', 'error' => 'border-red-600 bg-red-50 text-red-900'] as $key => $cls)
        @if (session($key))
            <div class="mx-auto w-full max-w-7xl px-4 sm:px-6">
                <div data-flash role="status" class="mt-4 rounded border-l-4 px-4 py-3 text-sm transition-opacity duration-500 {{ $cls }}">
                    {{ session($key) }}
                </div>
            </div>
        @endif
    @endforeach

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-12 bg-brand-900 text-brand-100">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 text-sm sm:grid-cols-[1fr_auto] sm:px-6">
            <div class="flex items-start gap-4">
                <img src="{{ asset('images/logo-uvc.jpg') }}" alt="" class="h-14 w-14 shrink-0 rounded-full" width="56" height="56">
                <div>
                    <div class="font-semibold text-white">งานพัสดุ ฝ่ายบริหารทรัพยากร</div>
                    <div class="mt-1 text-brand-100">วิทยาลัยอาชีวศึกษาอุตรดิตถ์</div>
                    <div class="text-brand-200">สถาบันการอาชีวศึกษาภาคเหนือ 3</div>
                    <div class="text-brand-200">สังกัด สำนักงานคณะกรรมการการอาชีวศึกษา</div>
                    <div class="text-brand-200">เลขที่ 9 ถนนแปดวา ต.ท่าอิฐ อ.เมือง จ.อุตรดิตถ์</div>
                </div>
            </div>
            <div class="sm:text-right">
                <div class="font-semibold text-white">ระบบจองรถออนไลน์</div>
                <div class="mt-1 text-brand-200">จองง่าย สะดวก รวดเร็ว</div>
            </div>
        </div>
        <div class="border-t border-brand-800 py-3 text-center text-xs text-brand-300">
            © {{ now()->year + 543 }} วิทยาลัยอาชีวศึกษาอุตรดิตถ์ สงวนลิขสิทธิ์
        </div>
    </footer>
</body>
</html>
