<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PepeBot AI Status
    |--------------------------------------------------------------------------
    |
    | Mengaktifkan atau menonaktifkan integrasi model bahasa (LLM) pada
    | PepeBot. Secara bawaan bernilai false agar portal berjalan aman
    | menggunakan mekanisme retrieval dan fallback lokal.
    |
    */

    'enabled' => (bool) env('PEPEBOT_AI_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Default AI Provider
    |--------------------------------------------------------------------------
    |
    | Menentukan nama provider LLM aktif yang akan di-resolve oleh aplikasi
    | melalui LlmClientInterface pada tahap integrasi berikutnya.
    |
    */

    'provider' => (string) env('PEPEBOT_AI_PROVIDER', 'gemini'),

    /*
    |--------------------------------------------------------------------------
    | Request Timeout (Seconds)
    |--------------------------------------------------------------------------
    */

    'timeout' => (int) env('PEPEBOT_AI_TIMEOUT', 15),

    /*
    |--------------------------------------------------------------------------
    | Provider Configurations
    |--------------------------------------------------------------------------
    |
    | Seluruh API key harus disuplai melalui environment (.env) dan tidak
    | pernah ditulis langsung di dalam kode sumber.
    |
    */

    'providers' => [
        'gemini' => [
            'api_key' => env('PEPEBOT_GEMINI_API_KEY'),
            'model' => (string) env('PEPEBOT_GEMINI_MODEL', 'gemini-2.5-flash'),
            'base_url' => (string) env(
                'PEPEBOT_GEMINI_BASE_URL',
                'https://generativelanguage.googleapis.com/v1beta',
            ),
            'timeout' => (int) env('PEPEBOT_GEMINI_TIMEOUT', env('PEPEBOT_AI_TIMEOUT', 15)),
        ],
    ],

];
