<?php

// Aturan SKD dari KepmenPANRB 674/2026. Ubah di sini jika aturan berubah,
// lalu jalankan: php artisan db:seed --class=KisiKisiSeeder
return [
    'exam_minutes' => 100,
    'max_points_per_question' => 5,

    // Folder paket soal untuk: php artisan soal:seed
    'seed_path' => database_path('soal'),

    // min_score: nilai minimal pelamar umum.
    // target_seconds: strategi aplikasi, bukan aturan resmi.
    'subjects' => [
        'TWK' => [
            'name' => 'Tes Wawasan Kebangsaan', 'question_count' => 30, 'min_score' => 65, 'target_seconds' => 40,
            'topics' => [
                '' => ['nasionalisme' => 'Nasionalisme', 'integritas' => 'Integritas', 'bela-negara' => 'Bela Negara', 'empat-konsensus' => 'Empat Konsensus Kebangsaan', 'bahasa-indonesia' => 'Bahasa Indonesia'],
            ],
        ],
        'TIU' => [
            'name' => 'Tes Intelegensia Umum', 'question_count' => 35, 'min_score' => 80, 'target_seconds' => 85,
            'topics' => [
                'Verbal' => ['silogisme' => 'Silogisme', 'penalaran-induktif' => 'Penalaran Induktif', 'analitis' => 'Analitis'],
                'Numerik' => ['berhitung' => 'Berhitung', 'deret-angka' => 'Deret Angka', 'perbandingan-kuantitatif' => 'Perbandingan Kuantitatif', 'soal-cerita' => 'Soal Cerita'],
                'Figural' => ['serial' => 'Serial', 'analogi' => 'Analogi', 'penalaran-matriks' => 'Penalaran Matriks'],
            ],
        ],
        'TKP' => [
            'name' => 'Tes Karakteristik Pribadi', 'question_count' => 45, 'min_score' => 166, 'target_seconds' => 40,
            'topics' => [
                '' => ['pelayanan-publik' => 'Pelayanan Publik', 'jejaring-kerja' => 'Jejaring Kerja', 'sosial-budaya' => 'Sosial Budaya', 'adaptasi-tik' => 'Adaptasi TIK', 'profesionalisme' => 'Profesionalisme', 'anti-radikalisme' => 'Anti Radikalisme'],
            ],
        ],
    ],
];
