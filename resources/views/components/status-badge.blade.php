@props(['status'])

@php
    $resolved = $status instanceof \App\Enums\TicketStatus
        ? $status
        : \App\Enums\TicketStatus::tryFrom((string) $status);

    $classes = match ($resolved) {
        \App\Enums\TicketStatus::MenungguPenugasan => 'bg-status-waiting-bg text-status-waiting-text',
        \App\Enums\TicketStatus::DalamPengerjaan => 'bg-status-progress-bg text-status-progress-text',
        \App\Enums\TicketStatus::MenungguVerifikasi => 'bg-status-verification-bg text-status-verification-text',
        \App\Enums\TicketStatus::Selesai => 'bg-status-done-bg text-status-done-text',
        \App\Enums\TicketStatus::Ditolak => 'bg-priority-critical-bg text-priority-critical-text',
        null => 'bg-priority-low-bg text-priority-low-text',
    };

    $label = $resolved?->label() ?? (string) $status;
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {$classes}"]) }}>
    {{ $label }}
</span>
