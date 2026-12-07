<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Membuat 1 akun admin dari .env (ADMIN_USERNAME, ADMIN_PASSWORD).
 * Password disimpan dalam bentuk hash bcrypt, tidak pernah dalam teks asli.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $cfg = config('store.admin');

        if (User::where('username', $cfg['username'])->exists()) {
            $this->command?->info("Akun admin {$cfg['username']} sudah ada, tidak diubah.");

            return;
        }

        $password = $cfg['password'];
        $generated = false;
        if (blank($password)) {
            $password = Str::password(14);
            $generated = true;
        }

        $check = Validator::make(['password' => $password], [
            'password' => [Password::defaults()],
        ]);
        if ($check->fails()) {
            throw new RuntimeException(
                'ADMIN_PASSWORD di .env terlalu lemah: minimal 10 karakter, berisi huruf, angka, dan simbol.'
            );
        }

        User::create([
            'name' => $cfg['name'],
            'username' => $cfg['username'],
            'email' => $cfg['email'] ?: null,
            'password' => $password, // di-hash otomatis (cast 'hashed')
        ]);

        $this->command?->info("Akun admin dibuat, username: {$cfg['username']}");
        if ($generated) {
            $this->command?->warn("Password admin (catat sekarang, tidak ditampilkan lagi): {$password}");
        }
    }
}
