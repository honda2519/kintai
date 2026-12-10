@props(['attendance'])
@php
    // 土日祝日 = 赤 / 16時以降の出勤 = 青(土日祝が優先)
    $class = match (\App\Support\DayKind::of($attendance)) {
        'holiday' => 'bg-red-50 text-red-600',
        'evening' => 'bg-blue-50 text-blue-600',
        default => '',
    };
@endphp
<tr {{ $attributes->merge(['class' => 'border-b '.$class]) }}>
    {{ $slot }}
</tr>
