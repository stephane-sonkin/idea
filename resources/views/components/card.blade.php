@php
    $tag = $attributes->has('href') ? 'a' : 'div';
@endphp

<{{ $tag }} {{ $attributes->class(['block border border-border rounded-lg bg-card p-4 md:text-sm', 'transition hover:border-primary' => $tag === 'a']) }}>
    {{ $slot }}
</{{ $tag }}>
