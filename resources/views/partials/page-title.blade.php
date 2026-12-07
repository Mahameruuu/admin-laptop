{{-- Judul halaman + breadcrumb (dari judul.php / BreadcrumbComp.tsx) --}}
@isset($title)
    <div class="flex flex-wrap items-center justify-between gap-2 mb-6">
        <h1 class="flex items-center gap-2 text-xl font-semibold">
            <x-icon :name="$icon ?? 'solar:home-2-linear'" class="size-6 text-primary" />
            {{ $title }}
        </h1>
        <ol class="flex items-center text-sm text-muted-foreground" aria-label="Breadcrumb">
            <li><a href="{{ route('dashboard') }}" class="text-primary hover:underline">Home</a></li>
            @foreach (($breadcrumb ?? []) as $label => $url)
                <li class="mx-2.5 p-0.5 rounded-full bg-muted-foreground"></li>
                <li><a href="{{ $url }}" class="text-primary hover:underline">{{ $label }}</a></li>
            @endforeach
            <li class="mx-2.5 p-0.5 rounded-full bg-muted-foreground"></li>
            <li aria-current="page">{{ $title }}</li>
        </ol>
    </div>
@endisset
