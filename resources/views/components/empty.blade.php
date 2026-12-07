@props(['title' => 'Belum ada data', 'message' => null])
{{-- Empty state (PRD 7.4) --}}
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-10 px-4']) }}>
    <img src="{{ asset('images/empty-shopping-cart.svg') }}" alt="" width="140" class="mb-4 opacity-90">
    <p class="font-semibold text-foreground">{{ $title }}</p>
    @if ($message)
        <p class="text-sm text-muted-foreground mt-1 max-w-md">{{ $message }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
