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
];
