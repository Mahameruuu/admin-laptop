<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan db:seed           -> akun admin + data contoh
     * php artisan db:seed --class=AdminSeeder -> hanya akun admin
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
