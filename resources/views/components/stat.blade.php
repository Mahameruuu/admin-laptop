@props(['label', 'value', 'icon', 'color' => 'primary', 'hint' => null, 'href' => null])
@php
    $colors = [
        'primary' => 'bg-lightprimary text-primary',
        'secondary' => 'bg-lightsecondary text-secondary',
        'success' => 'bg-lightsuccess text-success',
        'warning' => 'bg-lightwarning text-warning',
        'error' => 'bg-lighterror text-error',
        'info' => 'bg-lightinfo text-info',
    ];
@endphp
{{-- Kartu ringkasan (gaya TopCards.tsx template) --}}
<div {{ $attributes->merge(['class' => 'card-box flex-row items-center gap-4']) }}>
    <span class="stat-icon {{ $colors[$color] ?? $colors['primary'] }}">
        <x-icon :name="$icon" class="size-6" />
    </span>
    <div class="min-w-0 flex-1">
        <p class="text-sm text-bodytext dark:text-muted-foreground">{{ $label }}</p>
        <p class="text-xl font-semibold text-foreground leading-tight break-words">{{ $value }}</p>
        @if ($hint)
            <p class="text-xs text-muted-foreground mt-0.5">
                @if ($href)<a href="{{ $href }}" class="text-primary hover:underline">{{ $hint }}</a>@else{{ $hint }}@endif
            </p>
        @endif
    </div>
</div>
