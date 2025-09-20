<?php
// Perbaiki path require_once agar sesuai dengan struktur folder includes
require_once __DIR__ . '/includes/functions.php'; // Memanggil file fungsi untuk akses helper
require_once __DIR__ . '/includes/db.php'; // Memanggil file koneksi database

// Ambil filter dari URL
$profil           = get('profil') ?? '';  // Ganti 'periode' menjadi 'profil'
$harga_range      = isset($_GET['harga_range']) ? trim($_GET['harga_range']) : ''; // Ambil rentang harga dari GET
$kualitas         = isset($_GET['kualitas_prosesor']) ? trim($_GET['kualitas_prosesor']) : ''; // Ambil kualitas prosesor dari GET
$ram              = isset($_GET['ram']) ? trim($_GET['ram']) : ''; // Ambil RAM dari GET
$rom              = isset($_GET['rom']) ? trim($_GET['rom']) : ''; // Ambil ROM dari GET
$kamera           = isset($_GET['kamera']) ? trim($_GET['kamera']) : ''; // Ambil kamera utama dari GET

// Normalisasi untuk RAM, ROM, Kamera
$norm = function ($s) {
    $s = strtolower($s); // Mengubah ke huruf kecil
    $s = str_replace([' ', '+', '.', '"', "'"], '', $s); // Menghapus spasi dan karakter tertentu
    $s = str_replace(['gb', 'ext'], '', $s); // Menghapus kata-kata yang tidak relevan
    return $s;
};

// Melakukan normalisasi terhadap RAM, ROM, dan kamera untuk pencarian yang lebih fleksibel
$ram_norm_user    = $ram !== '' ? $norm($ram) : '';
$rom_norm_user    = $rom !== '' ? $norm($rom) : '';
$kamera_norm_user = $kamera !== '' ? strtolower(str_replace([' ', '"', "'"], '', $kamera)) : '';

// Bangun query WHERE berdasarkan filter
$where = [];

// Menambahkan kondisi filter untuk kualitas prosesor
if ($kualitas !== '') {
    $where[] = "kualitas_prosesor = '" . esc_sql($kualitas) . "'";
}

// Menambahkan kondisi filter untuk RAM dengan normalisasi
if ($ram_norm_user !== '') {
    $where[] = "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ram, ' ', ''), '+', ''), '.', ''), 'GB', ''), 'gb', '')) LIKE '%" . esc_sql($ram_norm_user) . "%'";
}

// Menambahkan kondisi filter untuk ROM dengan normalisasi
if ($rom_norm_user !== '') {
    $where[] = "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(rom, ' ', ''), '+', ''), '.', ''), 'GB', ''), 'gb', '')) LIKE '%" . esc_sql($rom_norm_user) . "%'";
}

// Menambahkan kondisi filter untuk kamera dengan normalisasi
if ($kamera_norm_user !== '') {
    $where[] = "LOWER(REPLACE(REPLACE(REPLACE(kamera_utama, ' ', ''), '\"', ''), \"'\", '')) LIKE '%" . esc_sql($kamera_norm_user) . "%'";
}

// Menambahkan kondisi untuk rentang harga (BETWEEN)
if ($harga_range !== '' && preg_match('/^\d+\-\d+$/', $harga_range)) {
    list($min, $max) = array_map('intval', explode('-', $harga_range, 2)); // Mendapatkan nilai minimum dan maksimum
    if ($min >= 0 && $max >= $min) {
        $where[] = "CAST(REPLACE(REPLACE(REPLACE(harga, 'Rp', ''), '.', ''), ' ', '') AS UNSIGNED) BETWEEN {$min} AND {$max}";
    }
}

// Menyusun query final SQL dengan kondisi WHERE yang sudah dibangun
$sql = "SELECT merek_tipe, harga, prosesor, kualitas_prosesor, ram, rom, kamera_utama AS kamera FROM tb_smartphone";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where); // Menambahkan semua kondisi WHERE yang telah disusun
}
$sql .= " ORDER BY LOWER(merek_tipe) ASC"; // Urutkan hasil berdasarkan merek tipe secara ascending

// Ambil data yang sudah difilter
$rows = $db->get_results($sql);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Laporan Data Smartphone</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 8px;
            border: 1px solid #ddd;
            text-align: left;
        }

        h1 {
            text-align: center;
        }

        @media print {
            .no-print {
                display: none;
            }

            body {
                font-family: Arial, sans-serif;
            }

            @page {
                margin: 0;
            }

            body {
                margin-top: 0;
                margin-bottom: 0;
            }

            div,
            span,
            footer {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <h1>Laporan Data Smartphone</h1>
    <!-- Tabel untuk menampilkan hasil pencarian -->
    <table id="pencarianTable">
        <thead>
            <tr>
                <th>No</th>
                <th>Merek & Tipe</th>
                <th>Harga</th>
                <th>Prosesor</th>
                <th>Kualitas Prosesor</th>
                <th>RAM</th>
                <th>ROM</th>
                <th>Kamera Utama</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 0;
            if (!empty($rows)) {
                foreach ($rows as $row) : $no++; ?>
                    <tr>
                        <td><?= $no ?></td>
                        <td><?= htmlspecialchars($row->merek_tipe) ?></td>
                        <td>
                            <?php
                            // Amankan format harga: dukung numeric atau string "Rp ..."
                            $harga_val = is_numeric($row->harga)
                                ? (int)$row->harga
                                : (int)preg_replace('/\D+/', '', (string)$row->harga);
                            echo 'Rp ' . number_format($harga_val, 0, ',', '.');
                            ?>
                        </td>
                        <td><?= htmlspecialchars($row->prosesor) ?></td>
                        <td><?= htmlspecialchars($row->kualitas_prosesor) ?></td>
                        <td><?= htmlspecialchars($row->ram) ?></td>
                        <td><?= htmlspecialchars($row->rom) ?></td>
                        <td><?= htmlspecialchars($row->kamera) ?></td>
                    </tr>
                <?php endforeach;
            } else { ?>
                <tr>
                    <td colspan="8" class="text-center">Data tidak ditemukan.</td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <!-- Tombol Cetak Halaman -->
    <button onclick="window.print()" class="no-print">Cetak Halaman</button>

    <!-- Tombol Export ke Excel (bawa filter yang sama) -->
    <a href="pencarian_filter_excel.php?<?= htmlspecialchars($_SERVER['QUERY_STRING'], ENT_QUOTES, 'UTF-8') ?>" class="no-print">
        <button>Export ke Excel</button>
    </a>
</body>

</html>