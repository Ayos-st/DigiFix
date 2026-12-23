@props(['tabs' => []])

<div {{ $attributes->merge(['class' => 'w-full overflow-x-auto whitespace-nowrap pb-1']) }}>
    <div class="inline-flex items-center gap-1 p-1 rounded-2xl bg-swiss-surface border border-swiss-border whitespace-nowrap">
        @foreach ($tabs as $tab)
            @php
                $isActive = (bool) ($tab['active'] ?? false);
                $count = $tab['count'] ?? null;
            @endphp
            <a
                href="{{ $tab['href'] }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap shrink-0 transition {{ $isActive ? 'bg-swiss-primary text-white' : 'text-swiss-muted hover:text-swiss-text hover:bg-swiss-bg' }}"
            >
                <span>{{ $tab['label'] }}</span>
                @if ($count !== null)
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $isActive ? 'bg-white/20 text-white' : 'bg-swiss-bg text-swiss-muted' }}">
                        {{ $count }}
                    </span>
                @endif
            </a>
        @endforeach
    </div>
</div>
