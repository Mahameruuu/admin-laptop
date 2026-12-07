@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3 mt-4 text-sm" aria-label="Navigasi halaman">
        <p class="text-muted-foreground">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>
        <ul class="flex items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="btn-icon opacity-40" aria-disabled="true"><x-icon name="tabler:chevron-left" class="size-4" /></span>
                @else
                    <a class="btn-icon" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"><x-icon name="tabler:chevron-left" class="size-4" /></a>
                @endif
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 text-muted-foreground">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span class="inline-flex size-8 items-center justify-center rounded-full bg-primary text-white font-medium" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="inline-flex size-8 items-center justify-center rounded-full hover:bg-lightprimary hover:text-primary" href="{{ $url }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a class="btn-icon" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya"><x-icon name="tabler:chevron-right" class="size-4" /></a>
                @else
                    <span class="btn-icon opacity-40" aria-disabled="true"><x-icon name="tabler:chevron-right" class="size-4" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
