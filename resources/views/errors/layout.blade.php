{{-- Halaman error dari error-pages.html template. Tidak menampilkan detail teknis. --}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') | {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script src="{{ asset('js/theme.js') }}"></script>
    @vite(['resources/css/app.css'])
</head>
<body>
    <div class="min-h-screen flex items-center justify-center bg-white dark:bg-dark px-6">
        <div class="text-center">
            <img src="{{ asset('images/errorimg.svg') }}" alt="" class="mb-4 mx-auto" width="420">
            <h1 class="text-4xl mb-4">Opps!!! @yield('code')</h1>
            <h2 class="text-xl">@yield('message')</h2>
            <a href="{{ url('/') }}" class="btn-primary mt-6">Kembali ke Dashboard</a>
        </div>
    </div>
</body>
</html>
