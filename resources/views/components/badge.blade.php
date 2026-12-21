@props([
    'variant' => 'neutral',
    'size' => 'md',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-swiss-primary text-white',
        'chip' => 'bg-swiss-chip text-swiss-primary',
        'success' => 'bg-status-done-bg text-status-done-text',
        'warning' => 'bg-status-waiting-bg text-status-waiting-text',
        'danger' => 'bg-priority-critical-bg text-priority-critical-text',
        'info' => 'bg-status-progress-bg text-status-progress-text',
        default => 'bg-priority-low-bg text-priority-low-text',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-2 py-0.5 text-[11px]',
        default => 'px-2.5 py-0.5 text-xs',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full font-semibold whitespace-nowrap {$variantClasses} {$sizeClasses}"]) }}>
    {{ $slot }}
</span>
