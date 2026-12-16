<?php

return [
    // The old SIBLU_* names stay as fallbacks so existing .env files keep working after the rename.
    'seed_admin' => [
        'email' => env('SATUDATA_SEED_ADMIN_EMAIL', env('SIBLU_SEED_ADMIN_EMAIL', 'superadmin@uinsyahada.ac.id')),
        'password' => env('SATUDATA_SEED_ADMIN_PASSWORD', env('SIBLU_SEED_ADMIN_PASSWORD')),
    ],
    'seed_unit' => [
        'password' => env('SATUDATA_SEED_UNIT_PASSWORD', env('SIBLU_SEED_UNIT_PASSWORD')),
    ],
    'attachment_max_kb' => 20480,
    'attachment_types' => ['pdf', 'xlsx', 'docx'],
    'field_file_types' => ['pdf', 'xls', 'xlsx', 'docx'],
    'statuses' => ['DRAFT' => 'Draf', 'SUBMITTED' => 'Diajukan', 'REVISION' => 'Perlu revisi', 'VERIFIED' => 'Terverifikasi'],
    'visibilities' => [
        'PRIVATE' => 'Rahasia',
        'LINK' => 'Pemilik Link',
        'PUBLIC' => 'Terbuka untuk Umum',
    ],
    'satudata_topics' => [
        'AKADEMIK' => 'Akademik & Kemahasiswaan',
        'SDM' => 'SDM & Kepegawaian',
        'PENELITIAN' => 'Penelitian, Pengabdian & Kerja Sama',
        'SARPRAS' => 'Sarana, Prasarana & Layanan Umum',
        'MUTU' => 'Mutu, Akreditasi & Pengawasan',
        'LAYANAN_UPT' => 'Layanan UPT & Penunjang',
    ],
    'aggregations' => ['SUM' => 'Jumlah realisasi', 'LAST' => 'Posisi terakhir', 'AVERAGE' => 'Rata-rata', 'MIN' => 'Minimum', 'MAX' => 'Maksimum', 'RATIO' => 'Rasio dari total sumber', 'DISTINCT' => 'Jumlah identitas unik', 'DETAIL' => 'Rincian tanpa total'],
];
