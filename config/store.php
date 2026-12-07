<?php

/*
|--------------------------------------------------------------------------
| Pengaturan toko
|--------------------------------------------------------------------------
| Nilai dibaca dari .env supaya tidak ada data sensitif di source code.
*/

return [
    'name' => env('STORE_NAME', 'Toko Laptop Bekas'),

    // Ditampilkan di kepala nota / struk (kosongkan jika tidak ingin ditampilkan).
    'address' => env('STORE_ADDRESS'),
    'phone' => env('STORE_PHONE'),
    'receipt_footer' => env('STORE_RECEIPT_FOOTER', 'Terima kasih telah berbelanja. Simpan nota ini sebagai bukti pembayaran.'),

    // Stok dianggap rendah jika 0 < stok <= nilai ini.
    'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 2),

    // Akun admin yang dibuat oleh DatabaseSeeder.
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'username' => env('ADMIN_USERNAME', 'admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Simulasi pembayaran (bukan bank / payment gateway sungguhan).
    'simulation' => [
        'bank_name' => 'Bank Simulasi UAS',
        'va_prefix' => '8808',
        'va_valid_hours' => 24,
    ],
];
