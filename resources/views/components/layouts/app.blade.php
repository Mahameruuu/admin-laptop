@props(['title' => null, 'icon' => null, 'breadcrumb' => []])
{{-- Kerangka halaman admin (dari tem_tailwind/dashboard.html): menu kiri, menu atas, judul, isi --}}
<!doctype html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body>
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:p-3 focus:bg-primary focus:text-white">Lewati ke konten</a>

    <div class="flex w-full min-h-screen">
        @include('partials.sidebar')

        <div class="page-wrapper flex w-full min-w-0">
            <div class="body-wrapper w-full min-w-0 bg-white dark:bg-dark">
                @include('partials.header')

                <div class="container mx-auto px-6 py-8" id="konten">
                    @include('partials.page-title')
                    @include('partials.flash')

                    <main class="grow">
                        {{ $slot }}
                    </main>

                    <footer class="mt-10 text-center text-sm text-bodytext no-print">
                        {{ config('store.name') }} &bull; Sistem Admin Penjualan Laptop Bekas &bull; Template TailwindAdmin
                    </footer>
                </div>
            </div>
        </div>
    </div>

    @include('partials.confirm-modal')
</body>
</html>
