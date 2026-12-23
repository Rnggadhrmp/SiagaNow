<?php

// Fresh synthetic records. No addresses, coordinates, phone numbers or operational IDs.
return [
    'is_simulated' => true,
    'profile' => ['name' => 'Pengunjung SiagaNow', 'initials' => 'PS', 'region' => 'Kota Padang, Sumatera Barat'],
    'family' => [
        'name' => 'Keluarga Pratama',
        'meeting_point' => 'Halaman balai warga, Kuranji',
        'members' => [
            ['name' => 'Pengunjung SiagaNow', 'relation' => 'Anda', 'safety_status' => 'Aman'],
            ['name' => 'Intan Pratama', 'relation' => 'Kakak · Koto Tangah', 'safety_status' => 'Dalam perjalanan'],
            ['name' => 'Ardi Pratama', 'relation' => 'Adik · Pauh', 'safety_status' => 'Belum ada kabar'],
            ['name' => 'Ratih Pratama', 'relation' => 'Ibu · Kuranji', 'safety_status' => 'Aman'],
        ],
    ],
    'reports' => [
        ['district' => 'Koto Tangah', 'description' => 'Air menggenang di jalan lingkungan', 'status' => 'Ditinjau'],
        ['district' => 'Padang Barat', 'description' => 'Ranting menutup trotoar', 'status' => 'Selesai'],
        ['district' => 'Lubuk Kilangan', 'description' => 'Saluran tertutup daun', 'status' => 'Diterima'],
    ],
    'notifications' => [
        ['title' => 'Kabar keluarga', 'body' => 'Intan memperbarui status di Koto Tangah.', 'is_read' => false],
        ['title' => 'Laporan ditinjau', 'body' => 'Laporan genangan masuk tahap peninjauan.', 'is_read' => false],
        ['title' => 'Persiapan keluarga', 'body' => 'Dua perlengkapan sudah masuk tas siaga.', 'is_read' => true],
    ],
    'questions' => ['Pernah terjadi genangan di sekitar rumah?', 'Saluran air sering tersumbat?', 'Belum ada jalur keluar cadangan?'],
    'assessments' => [
        ['district' => 'Kuranji', 'result' => '2 dari 3 faktor perlu diperhatikan'],
        ['district' => 'Pauh', 'result' => '1 dari 3 faktor perlu diperhatikan'],
    ],
    'shelters' => [
        ['name' => 'Aula Melati', 'district' => 'Padang Selatan', 'capacity' => 80, 'facilities' => ['Air bersih', 'Toilet', 'Ruang keluarga'], 'can_navigate' => false],
        ['name' => 'Gedung Cempaka', 'district' => 'Lubuk Kilangan', 'capacity' => 120, 'facilities' => ['Akses kursi roda', 'Listrik', 'Dapur umum'], 'can_navigate' => false],
    ],
    'checklist' => [
        ['title' => 'Siapkan tas siaga', 'done' => true],
        ['title' => 'Simpan salinan dokumen', 'done' => true],
        ['title' => 'Periksa baterai senter', 'done' => false],
        ['title' => 'Latih rencana keluarga', 'done' => false],
    ],
    'plan' => 'Intan membawa tas siaga. Ardi mendampingi Ibu. Setelah tiba di titik kumpul, setiap anggota memperbarui status. Bila terpisah, gunakan kontak keluarga yang disepakati.',
    'statistics' => ['Koto Tangah' => 8, 'Kuranji' => 5, 'Padang Barat' => 4, 'Lubuk Kilangan' => 3, 'Pauh' => 6, 'Padang Selatan' => 2],
    'articles' => [
        ['title' => 'Latihan komunikasi keluarga', 'body' => 'Pilih satu kontak keluarga di luar kawasan. Saat latihan, setiap orang menyebutkan nama, kondisi, dan lokasi terakhir. Bandingkan pesan yang diterima bersama keluarga.'],
        ['title' => 'Kenali peta lingkungan', 'body' => 'Cari rumah dan jalan utama di peta. Diskusikan dua jalur berbeda dan cocokkan dengan panduan resmi BPBD setempat. Titik latihan tidak digunakan untuk navigasi.'],
        ['title' => 'Periksa tas siaga bersama', 'body' => 'Bagi tugas memeriksa dokumen, senter, dan kebutuhan pribadi. Catat tanggal pemeriksaan dan ganti barang yang sudah kedaluwarsa.'],
    ],
];
