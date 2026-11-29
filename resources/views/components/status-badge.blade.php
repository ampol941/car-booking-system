@props(['status'])
@php
    $map = [
        'approved' => ['badge-approved', 'อนุมัติ'],
        'pending' => ['badge-pending', 'รออนุมัติ'],
        'rejected' => ['badge-rejected', 'ไม่อนุมัติ'],
    ];
    [$cls, $label] = $map[$status] ?? ['badge border-slate-300 bg-slate-50 text-slate-700', $status];
@endphp
<span {{ $attributes->merge(['class' => $cls]) }}>{{ $label }}</span>
