@props(['title', 'subtitle' => null, 'crumbs' => []])
{{-- หัวเรื่องหน้า: เส้นทางนำทาง + ชื่อหน้า + ปุ่มด้านขวา (slot) --}}
<div class="border-b border-slate-200 bg-white">
    <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6">
        <nav class="text-xs text-slate-500" aria-label="เส้นทางนำทาง">
            <a href="{{ route('home') }}" class="hover:text-brand-700 hover:underline">หน้าหลัก</a>
            @foreach ($crumbs as $label => $url)
                <span class="mx-1.5 text-slate-300">/</span>
                @if ($url)
                    <a href="{{ $url }}" class="hover:text-brand-700 hover:underline">{{ $label }}</a>
                @else
                    <span>{{ $label }}</span>
                @endif
            @endforeach
            <span class="mx-1.5 text-slate-300">/</span>
            <span class="text-slate-700">{{ $title }}</span>
        </nav>
        <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
            <div class="border-l-4 border-brand-700 pl-3">
                <h1 class="text-2xl font-bold text-brand-900">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="text-sm text-slate-600">{{ $subtitle }}</p>
                @endif
            </div>
            @if (trim($slot))
                <div class="flex flex-wrap gap-2">{{ $slot }}</div>
            @endif
        </div>
    </div>
</div>
