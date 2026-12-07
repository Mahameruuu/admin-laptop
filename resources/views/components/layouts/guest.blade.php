@props(['title' => null])
{{-- Halaman tanpa menu (login, error). Desain dari Login.tsx template React. --}}
<!doctype html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body>
    <div class="relative overflow-hidden min-h-screen bg-lightprimary">
        <div class="flex min-h-screen justify-center items-center px-4 py-10">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
