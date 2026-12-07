<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ? $title.' | ' : '' }}{{ config('app.name') }}</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<script src="{{ asset('js/theme.js') }}"></script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
