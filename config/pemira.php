<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Fitur Reset Suara Voting (Admin)
    |--------------------------------------------------------------------------
    |
    | Dinonaktifkan & disembunyikan secara default untuk mencegah penyalahgunaan
    | saat pemilihan berlangsung. Ubah PEMIRA_VOTE_RESET_ENABLED=true di .env
    | hanya jika panitia perlu mereset suara (misalnya saat uji coba/simulasi).
    |
    */
    'vote_reset_enabled' => filter_var(
        env('PEMIRA_VOTE_RESET_ENABLED', false),
        FILTER_VALIDATE_BOOLEAN
    ),

    /*
    |--------------------------------------------------------------------------
    | Menu Pengaturan Akses Login Mahasiswa (Admin)
    |--------------------------------------------------------------------------
    |
    | Disembunyikan secara default agar akses login mahasiswa selalu berjalan
    | otomatis mengikuti jadwal aktif (nonaktif bila tidak ada jadwal / selesai,
    | aktif saat jadwal upcoming atau berlangsung). Ubah ke true di .env hanya
    | jika panitia perlu override manual.
    |
    */
    'student_login_menu_enabled' => filter_var(
        env('PEMIRA_STUDENT_LOGIN_MENU_ENABLED', false),
        FILTER_VALIDATE_BOOLEAN
    ),

    /*
    |--------------------------------------------------------------------------
    | Menu Pengaturan Jadwal Voting Global (Admin)
    |--------------------------------------------------------------------------
    |
    | Disembunyikan & dikunci secara default agar jadwal pemilihan (jam mulai,
    | jam selesai, maupun aktivasi jadwal) tidak dapat dimanipulasi selama
    | pemilihan berlangsung. Ubah PEMIRA_SCHEDULE_MENU_ENABLED=true di .env
    | hanya saat panitia resmi perlu menyiapkan atau mengubah jadwal.
    |
    */
    'schedule_menu_enabled' => filter_var(
        env('PEMIRA_SCHEDULE_MENU_ENABLED', false),
        FILTER_VALIDATE_BOOLEAN
    ),
];
