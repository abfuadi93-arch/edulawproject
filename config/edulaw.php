<?php

return [
    'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),

    'site' => [
        'name' => 'Edulaw Project',
        'legal_name' => 'Edulaw Project',
        'url' => 'https://edulawproject.id',
        'tagline' => 'Equal. Educative. Embrace.',
        'nav_subtitle' => 'Edukasi · Riset · Kebijakan Hukum',
        'short_description' => 'Platform literasi hukum di ruang digital yang menghadirkan edukasi, riset, program, multimedia, dan kanal pengembangan hukum.',
        'meta_title' => 'Literasi, Riset, dan Edukasi Hukum | Edulaw Project',
        'meta_description' => 'Temukan edukasi, riset, publikasi, program, dan analisis hukum yang membantu masyarakat memahami isu hukum secara jernih dan tepercaya.',
        'logo' => 'images/logo/edulaw-icon.png',
        'footer_logo' => 'images/logo/edulaw-logo.png',
    ],

    'contact' => [
        'email' => 'projectedulaw@gmail.com',
        'whatsapp_label' => '0815-2992-7677',
        'whatsapp_url' => 'https://wa.me/6281529927677',
        'location' => 'Jakarta, Indonesia',
        'address_locality' => 'Jakarta',
        'address_country' => 'ID',
    ],

    // Foto kegiatan yang selalu tampil di hero beranda, di antara tulisan. `after` = tampil setelah slide ke-berapa.
    'hero_photos' => [
        [
            'after' => 2,
            'label' => 'Kegiatan',
            'title' => 'Diskusi Literasi Konstitusi',
            'image' => 'images/hero/hero-edulaw.jpg',
            'alt' => 'Tiga orang duduk berdiskusi di depan rak buku dalam Diskusi Literasi Konstitusi',
            'position' => '50% 40%',
            'route' => 'programs.archive',
        ],
        [
            'after' => 5,
            'label' => 'Kegiatan',
            'title' => 'Rapat Kerja Edulaw Project',
            'image' => 'images/programs/diksi-original.webp',
            'alt' => 'Foto bersama tim dalam Rapat Kerja Edulaw Project',
            'position' => '50% 62%',
            'route' => 'about',
        ],
    ],

    // Akun baru dibuat super admin di menu Pengguna. Buka lagi hanya bila diperlukan.
    'admin_registration' => [
        'enabled' => (bool) env('ADMIN_REGISTRATION_ENABLED', false),
    ],

    'notifications' => [
        // Penerima pemberitahuan formulir Kontak dan Kolaborasi.
        'inbox' => env('EDULAW_INBOX_EMAIL', 'projectedulaw@gmail.com'),
    ],

    'social' => [
        'instagram_url' => 'https://www.instagram.com/edulaw.project',
        'youtube_url' => 'https://www.youtube.com/@EdulawProject',
        'linkedin_url' => 'https://www.linkedin.com/company/edulaw-project/',
    ],

    // Aktifkan setelah SMTP di server terbukti dapat mengirim email.
    'program_notifications' => [
        'enabled' => (bool) env('PROGRAM_NOTIFICATIONS_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Static Content Blocks
    |--------------------------------------------------------------------------
    |
    | Site Setting and Content Block admin resources are intentionally disabled.
    | Keep durable public copy in Blade fallbacks or in this array when a section
    | needs a reusable static block object.
    |
    */
    'content_blocks' => [
        //
    ],
];
