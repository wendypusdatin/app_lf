<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Utama Mesin Gemini AI (Berlaku untuk Seluruh Modul)
    |--------------------------------------------------------------------------
    | Ubah parameter di file ini (atau melalui .env) tanpa perlu mengedit
    | kode inti App\Services\Gemini\GeminiClientService.
    */

    // Model utama yang diprioritaskan
    'primary_model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),

    // Urutan resmi model aktif (Stabil 2.5 + Preview 3.0)
      env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'gemini-3.5-flash-lite',
    
    // Batas waktu koneksi awal & tunggu respons per percobaan (detik)
    'connect_timeout' => (int) env('GEMINI_CONNECT_TIMEOUT', 10),
    'request_timeout' => (int) env('GEMINI_TIMEOUT', 60),

    // Maksimal jumlah akun token yang dicoba dalam 1 kali aksi (mencegah timeout PHP 300s)
    'max_keys_per_request' => (int) env('GEMINI_MAX_KEYS_PER_REQUEST', 2),

    // Batas default output token & temperatur jika modul tidak menentukan sendiri
    'default_max_output_tokens' => (int) env('GEMINI_MAX_OUTPUT_TOKENS', 8192),
    'default_temperature' => (float) env('GEMINI_TEMPERATURE', 0.3),

    // Batas waktu eksekusi script PHP saat memanggil AI (detik)
    'php_time_limit' => (int) env('GEMINI_PHP_TIME_LIMIT', 300),
];
