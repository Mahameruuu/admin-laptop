<x-layouts.app title="Ubah Password" icon="solar:lock-password-linear">
    <form method="POST" action="{{ route('profile.password') }}" class="card-box max-w-xl">
        @csrf
        @method('PUT')
        <div>
            <h2 class="card-title">Akun Administrator</h2>
            <p class="text-sm text-muted-foreground">{{ auth()->user()->name }} &bull; {{ '@'.auth()->user()->username }}</p>
        </div>

        <div>
            <label for="current_password" class="form-label">Password lama</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" @class(['form-input', 'is-invalid' => $errors->has('current_password')])>
            @error('current_password')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="form-label">Password baru</label>
            <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password" @class(['form-input', 'is-invalid' => $errors->has('password')])>
            @error('password')<p class="form-error">{{ $message }}</p>@else<p class="form-hint">Minimal 10 karakter, berisi huruf, angka, dan simbol (misal @ # !).</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="form-label">Ulangi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input">
        </div>
        <div class="flex justify-end">
            <button type="submit" class="btn-primary">Simpan Password</button>
        </div>
    </form>
</x-layouts.app>
