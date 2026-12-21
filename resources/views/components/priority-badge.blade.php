@props([
    'priority' => null,
    'prefix' => null,
    'fallback' => 'Belum ditetapkan',
])

@php
    $resolved = $priority instanceof \App\Enums\Priority
        ? $priority
        : ($priority !== null && $priority !== '' ? \App\Enums\Priority::tryFromInsensitive((string) $priority) : null);

    $classes = match ($resolved) {
        \App\Enums\Priority::Kritis => 'bg-priority-critical-bg text-priority-critical-text',
        \App\Enums\Priority::Tinggi => 'bg-priority-high-bg text-priority-high-text',
        \App\Enums\Priority::Sedang => 'bg-priority-medium-bg text-priority-medium-text',
        \App\Enums\Priority::Rendah, null => 'bg-priority-low-bg text-priority-low-text',
    };

    $label = $resolved
        ? ($prefix ? "{$prefix} {$resolved->label()}" : $resolved->label())
        : $fallback;
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {$classes}"]) }}>
    {{ $label }}
</span>
