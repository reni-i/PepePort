<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Digital Service Submissions Feature Flag
    |--------------------------------------------------------------------------
    |
    | Mengaktifkan atau menonaktifkan fitur pengajuan layanan administrasi
    | secara digital di portal. Secara bawaan bernilai false karena
    | PepePort berfungsi sebagai portal informasi resmi Desa Pepe.
    |
    */

    'submissions_enabled' => (bool) env('PORTAL_SUBMISSIONS_ENABLED', false),

];
