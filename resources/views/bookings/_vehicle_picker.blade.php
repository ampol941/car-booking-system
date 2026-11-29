{{--
    ส่วนเลือกรถในฟอร์มจอง: แสดงรถทุกคันพร้อมคิวในวันที่เลือก
    ตัวแปร: $start, $end (Y-m-d|null), $items (VehicleAvailability::forRange), $selected (vehicle id|null)
--}}
@use('App\Services\VehicleAvailability', 'VA')
@use('App\Models\Booking')

@if (! $start)
    <div class="rounded border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
        กรุณาเลือก <strong>วันที่เดินทาง</strong> ก่อน ระบบจะแสดงคิวและสภาพรถของวันนั้นให้เลือก
    </div>
@else
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm">
        <div class="text-slate-700">
            คิวรถวันที่ <strong>{{ Booking::thaiDate(\Illuminate\Support\Carbon::parse($start)) }}</strong>
            @if ($end && $end !== $start) ถึง <strong>{{ Booking::thaiDate(\Illuminate\Support\Carbon::parse($end)) }}</strong> @endif
        </div>
        <div class="flex gap-3 text-xs text-slate-600">
            <span><span class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-emerald-500"></span>ว่าง</span>
            <span><span class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-amber-400"></span>มีคิวแล้ว</span>
            <span><span class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-red-500"></span>ชำรุด/ซ่อม</span>
        </div>
    </div>

    <div class="grid gap-2 sm:grid-cols-2">
        @foreach ($items as $item)
            @php
                $v = $item['vehicle'];
                $free = $item['state'] === VA::FREE;
                $checked = $free && $selected === $v->id;
            @endphp
            <label class="relative flex gap-3 rounded border p-3 text-sm transition
                {{ $free ? 'cursor-pointer border-slate-300 bg-white hover:border-brand-500 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-200' : 'cursor-not-allowed border-slate-200 bg-slate-50 text-slate-500' }}">
                <input type="radio" name="vehicle_id" value="{{ $v->id }}" class="mt-1 h-4 w-4 accent-brand-700"
                       @checked($checked) @disabled(! $free) required>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold {{ $free ? 'text-slate-900' : '' }}">{{ $v->plate_number }}</span>
                        @if ($item['state'] === VA::FREE)
                            <span class="badge-approved">ว่าง · สภาพปกติ</span>
                        @elseif ($item['state'] === VA::REPAIR)
                            <span class="badge-rejected">ชำรุด/ซ่อมอยู่</span>
                        @else
                            <span class="badge-pending">มีคิวแล้ว</span>
                        @endif
                    </span>
                    <span class="block text-xs">{{ $v->displayName() }}{{ $v->name ? ' · '.$v->typeLabel() : '' }}</span>
                    @if ($item['state'] === VA::REPAIR && $v->status_note)
                        <span class="mt-1 block text-xs text-red-700">{{ $v->status_note }}</span>
                    @endif
                    @foreach ($item['bookings'] as $b)
                        <span class="mt-1 block text-xs text-amber-800">
                            คิว {{ $b->booking_code }} · {{ $b->travelDateLabel(true) }} {{ $b->departTimeLabel() }} · {{ $b->statusLabel() }}
                        </span>
                    @endforeach
                </span>
            </label>
        @endforeach
    </div>

    @if ($items->where('state', VA::FREE)->isEmpty())
        <p class="mt-3 rounded border-l-4 border-amber-500 bg-amber-50 px-4 py-2 text-sm text-amber-900">
            ไม่มีรถว่างในวันที่เลือก กรุณาเปลี่ยนวันเดินทาง หรือดู <a href="{{ route('schedule', ['start' => $start]) }}" class="underline" target="_blank">ตารางจองรถ</a>
        </p>
    @endif
@endif
