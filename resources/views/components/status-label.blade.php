@props(['status' => 'in_progress'])

@php
    $statusClasses = match ($status) {
        'pending' => 'bg-yellow-500/10 text-yellow-500 border-yellow-500/20',
        'in_progress' => 'bg-blue-500/10 text-blue-500 border-blue-500/20',
        'completed' => 'bg-primary/10 text-primary border-primary/20',
        default => '',
    };
@endphp

<span {{ $attributes->class(['inline-block rounded-full border px-2 py-1 text-xs font-medium', $statusClasses]) }}>
    {{ $slot }}
</span>
