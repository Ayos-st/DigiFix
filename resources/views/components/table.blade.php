@props([])

<div {{ $attributes->merge(['class' => 'bg-swiss-surface border border-swiss-border rounded-2xl overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            @isset($head)
                <thead>
                    <tr class="border-b border-swiss-border text-xs font-semibold text-swiss-muted">
                        {{ $head }}
                    </tr>
                </thead>
            @endisset

            <tbody class="divide-y divide-swiss-border/60 text-sm">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($footer)
        <div class="px-5 py-3.5 border-t border-swiss-border bg-swiss-surface">
            {{ $footer }}
        </div>
    @endisset
</div>
