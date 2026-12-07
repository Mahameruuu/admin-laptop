<x-layouts.guest title="Login">
    <div class="card-box md:w-[450px] w-full border-none shadow-md">
        <div class="mx-auto flex items-center gap-2">
            <img src="{{ asset('images/logo-icon.svg') }}" alt="" width="34" height="34">
            <span class="text-2xl font-bold text-foreground">Laptop<span class="text-primary">Bekas</span></span>
        </div>
        <div class="text-center -mt-2">
            <h1 class="text-lg">Masuk Admin</h1>
            <p class="text-sm text-muted-foreground mt-1">{{ config('store.name') }}</p>
        </div>

        @if (session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf
            <div class="mb-4">
                <label for="username" class="form-label">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                    autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="50"
                    @class(['form-input', 'is-invalid' => $errors->has('username')]) aria-describedby="username-error">
                @error('username')
                    <p id="username-error" class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-6">
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    maxlength="255" @class(['form-input', 'is-invalid' => $errors->has('password')])>
                @error('password')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn-primary w-full h-10">Masuk</button>
        </form>

        <p class="text-xs text-center text-muted-foreground">
            Akses hanya untuk administrator toko. Percobaan login dibatasi 5 kali per menit.
        </p>
    </div>
</x-layouts.guest>
