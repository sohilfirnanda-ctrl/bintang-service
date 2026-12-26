<?php

/*
 * Katalog layanan awal. Harga hanya contoh, bisa diubah lewat menu Katalog Layanan.
 * Format: 'kategori' => [[nama, keterangan, harga jasa, estimasi menit], ...]
 */
return [
    'Perawatan Rutin' => [
        ['Ganti Oli Mesin', 'Termasuk oli mesin 0,8 L + cek kebocoran', 55000, 20],
        ['Ganti Oli Gardan', 'Termasuk oli gardan, khusus motor matic', 20000, 10],
        ['Servis Ringan', 'Setel rantai & rem, bersihkan filter udara, cek kelistrikan', 75000, 45],
        ['Tune Up', 'Servis ringan + bersihkan injektor/karburator, setel klep', 150000, 90],
        ['Bersihkan Filter Udara', 'Bersihkan atau ganti filter udara (belum termasuk part)', 15000, 10],
        ['Ganti Busi', 'Jasa ganti busi (belum termasuk busi)', 10000, 10],
        ['Cuci Motor', 'Cuci bersih body dan mesin, semir ban', 20000, 20],
    ],
    'Mesin' => [
        ['Bersihkan Injektor', 'Pembersihan injektor dengan alat injector cleaner', 75000, 40],
        ['Bersihkan Throttle Body', 'Bersihkan kerak di throttle body motor injeksi', 50000, 30],
        ['Servis Karburator', 'Bongkar, bersihkan, dan setel ulang karburator', 50000, 40],
        ['Setel Klep', 'Setel celah klep agar mesin halus dan tidak berisik', 50000, 40],
        ['Kuras Radiator', 'Ganti air radiator / coolant', 45000, 30],
        ['Ganti Paking / Gasket', 'Jasa ganti paking yang bocor (belum termasuk part)', 75000, 60],
        ['Turun Mesin (Overhaul)', 'Bongkar total mesin dan ganti part yang aus (belum termasuk part)', 600000, 480],
    ],
    'CVT & Transmisi' => [
        ['Servis CVT', 'Bersihkan CVT, cek roller, v-belt, dan kampas ganda', 85000, 60],
        ['Ganti V-Belt', 'Jasa ganti v-belt (belum termasuk part)', 35000, 30],
        ['Ganti Roller', 'Jasa ganti roller CVT (belum termasuk part)', 30000, 30],
        ['Servis Kopling', 'Ganti kampas kopling motor manual (belum termasuk part)', 75000, 60],
        ['Setel & Lumasi Rantai', 'Setel ketegangan rantai dan beri pelumas', 15000, 10],
        ['Ganti Gear Set', 'Ganti rantai, gir depan & belakang (belum termasuk part)', 50000, 45],
    ],
    'Rem' => [
        ['Ganti Kampas Rem', 'Ganti kampas rem depan/belakang (belum termasuk part)', 30000, 20],
        ['Ganti Minyak Rem', 'Ganti minyak rem + buang angin (termasuk minyak rem)', 35000, 20],
        ['Servis Kaliper Rem', 'Bersihkan kaliper dan piston rem cakram', 50000, 40],
    ],
    'Kaki-kaki & Roda' => [
        ['Ganti Ban', 'Bongkar pasang ban (belum termasuk ban)', 25000, 20],
        ['Tambal Ban Tubeless', 'Tambal ban tubeless dengan karet tambal', 20000, 15],
        ['Servis Shockbreaker Depan', 'Ganti seal dan oli shockbreaker depan', 100000, 60],
        ['Ganti Laher Roda', 'Jasa ganti bearing roda (belum termasuk part)', 40000, 30],
        ['Setel / Ganti Komstir', 'Atasi setang oleng atau berat (belum termasuk part)', 50000, 45],
    ],
    'Kelistrikan' => [
        ['Cek Kelistrikan & Aki', 'Cek aki, kiprok, lampu, dan starter', 40000, 30],
        ['Ganti Aki', 'Jasa pasang aki baru (belum termasuk aki)', 10000, 10],
        ['Servis Dinamo Starter', 'Bersihkan dan perbaiki dinamo starter', 75000, 60],
        ['Pasang / Ganti Lampu', 'Ganti bohlam atau pasang lampu LED (belum termasuk lampu)', 25000, 20],
        ['Perbaikan Kabel Body', 'Cari dan perbaiki korsleting atau kabel putus', 50000, 60],
        ['Scan ECU / Diagnosa Injeksi', 'Diagnosa kerusakan sistem injeksi dengan scanner', 50000, 30],
    ],
    'Lain-lain' => [
        ['Inspeksi Menyeluruh', 'Pengecekan 20 titik kondisi motor + laporan', 30000, 30],
        ['Servis Panggilan (Home Service)', 'Biaya tambahan mekanik datang ke rumah (dalam kota)', 50000, 60],
    ],
];
