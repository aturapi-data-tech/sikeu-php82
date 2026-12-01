<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // SUMBER DATA (baca saja, JWT) — tiap sumber = satu ENTITAS dengan pembukuan TERPISAH (App\Support\Entitas,
    // App\Support\SumberApi). Kunci array = kode sumber (huruf kecil) → sikeutxn_jurnal_hdrs.sumber = HURUF BESARNYA.
    //   entitas      kode entitas (baris sikeumst_entitas, DDL 12) — snapshot, peta akun, periode, jurnal, saldo per entitas
    //   nama         nama entitas di layar (pemilih entitas, judul laporan)
    //   label        nama sistem sumber (tombol "Tarik Data ...", pesan galat)
    //   path         awalan endpoint di server sumber (kontrak API sama: token, akun, cabang, jurnal, saldo-awal)
    //   awalan_no    awalan nomor jurnal posting (SR-202601-P01-05); unik per entitas
    //   awalan_label awalan nama transaksi yang dikenali untuk keterangan baris jurnal ("BAYAR RJ (12 trx)");
    //                kosong = teks sebelum "(" (gaya SIRUS: "BAYAR_RJ (" || ...)
    // Menambah sumber: lihat docs/multi-sumber.md.
    'sumber' => [
        // url = host SIRUS; akun = user SIRUS ber-role Api Sikeu (dibuat `php artisan sikeu-api:akun` di SIRUS).
        // SIKEU_API_* lama tetap dibaca (kompatibel ke belakang).
        'sirus' => [
            'entitas' => 'RS',
            'nama' => env('SIKEU_SIRUS_NAMA', 'Rumah Sakit'),
            'label' => 'SIRUS',
            'url' => env('SIKEU_SIRUS_API_URL') ?: env('SIKEU_API_URL'),
            'user' => env('SIKEU_SIRUS_API_USER') ?: env('SIKEU_API_USER'),
            'password' => env('SIKEU_SIRUS_API_PASSWORD') ?: env('SIKEU_API_PASSWORD'),
            'path' => '/api/sikeu',
            'awalan_no' => 'SR',
            'awalan_label' => [],
        ],
        // SIKLIK (aplikasi klinik) — kontrak API sama dengan SIRUS + {api_versi, sumber_sistem:"siklik"} di /cabang.
        'siklik' => [
            'entitas' => 'KLINIK',
            'nama' => env('SIKEU_SIKLIK_NAMA', 'Klinik'),
            'label' => 'SIKLIK',
            'url' => env('SIKEU_SIKLIK_API_URL'),
            'user' => env('SIKEU_SIKLIK_API_USER'),
            'password' => env('SIKEU_SIKLIK_API_PASSWORD'),
            'path' => env('SIKEU_SIKLIK_API_PATH', '/api/sikeu'),
            'awalan_no' => 'SK',
            'awalan_label' => ['RJ JD TRANSAKSI', 'BAYAR RJ', 'SLS', 'RCV', 'CASH IN', 'CASH OUT'],
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
