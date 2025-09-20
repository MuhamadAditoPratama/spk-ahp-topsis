<?php
// Pastikan koneksi dan helper masuk dengan path yang benar
include_once 'includes/functions.php'; // Memanggil file fungsi untuk akses database dan helper
include_once 'includes/db.php'; // Memanggil file koneksi database

/* ==== FALLBACK: jika esc_sql() tidak ada ==== */
if (!function_exists('esc_sql')) {
    function esc_sql($str)
    {
        global $db;
        return mysqli_real_escape_string($db->conn, $str); // Membersihkan input untuk mencegah SQL Injection
    }
}

/* ==== DEBUG optional: tambahkan &debug=1 di URL ==== */
$DEBUG = isset($_GET['debug']) && $_GET['debug'] == '1'; // Cek apakah debug diaktifkan

/* ==== Ambil filter dari GET ==== */
$profil             = get('profil') ?? ''; // Ambil profil dari parameter GET
$harga_range        = isset($_GET['harga_range']) ? trim((string)$_GET['harga_range']) : ''; // Ambil rentang harga
$kualitas           = isset($_GET['kualitas_prosesor']) ? trim((string)$_GET['kualitas_prosesor']) : ''; // Ambil kualitas prosesor
$ram                = isset($_GET['ram']) ? trim((string)$_GET['ram']) : ''; // Ambil RAM
$rom                = isset($_GET['rom']) ? trim((string)$_GET['rom']) : ''; // Ambil ROM
$kamera             = isset($_GET['kamera']) ? trim((string)$_GET['kamera']) : ''; // Ambil kamera utama

/* ==== Normalisasi nilai untuk banding fleksibel ==== */
$norm = function ($s) {
    $s = strtolower($s); // Mengubah ke huruf kecil
    $s = str_replace([' ', '+', '.', '"', "'"], '', $s); // Menghapus spasi dan karakter tertentu
    $s = str_replace(['gb', 'ext'], '', $s); // Menghapus kata-kata yang tidak relevan
    return $s;
};
$ram_norm_user     = $ram !== '' ? $norm($ram) : ''; // Normalisasi RAM
$rom_norm_user     = $rom !== '' ? $norm($rom) : ''; // Normalisasi ROM
$kamera_norm_user  = $kamera !== '' ? strtolower(str_replace([' ', '"', "'"], '', $kamera)) : ''; // Normalisasi kamera

/* ==== Bangun WHERE dinamis ==== */
$where = []; // Array untuk menyimpan kondisi pencarian

/* Kualitas prosesor (exact angka) -> kolom yang benar: Kualitas_Prosesor */
if ($kualitas !== '') {
    $where[] = "Kualitas_Prosesor = '" . esc_sql($kualitas) . "'"; // Menambahkan kondisi kualitas prosesor
}

/* RAM (cocokkan mengandung setelah normalisasi) -> kolom yang benar: Ram */
if ($ram_norm_user !== '') {
    $where[] = "
    LOWER(
        REPLACE(
            REPLACE(
                REPLACE(
                    REPLACE(
                        REPLACE(Ram, ' ', ''), 
                    '+',''),
                '.',''),
            'GB',''),
        'gb','')
    ) LIKE '%" . esc_sql($ram_norm_user) . "%'"; // Menambahkan kondisi pencarian RAM
}

/* ROM (cocokkan mengandung setelah normalisasi) -> kolom yang benar: Rom */
if ($rom_norm_user !== '') {
    $where[] = "
    LOWER(
        REPLACE(
            REPLACE(
                REPLACE(
                    REPLACE(
                        REPLACE(Rom, ' ', ''), 
                    '+',''),
                '.',''),
            'GB',''),
        'gb','')
    ) LIKE '%" . esc_sql($rom_norm_user) . "%'"; // Menambahkan kondisi pencarian ROM
}

/* Kamera (hapus spasi & kutip, cocokkan mengandung) -> kolom yang benar: Kamera_Utama */
if ($kamera_norm_user !== '') {
    $where[] = "
    LOWER(REPLACE(REPLACE(REPLACE(Kamera_Utama, ' ', ''), '\"', ''), \"'\", ''))
    LIKE '%" . esc_sql($kamera_norm_user) . "%'"; // Menambahkan kondisi pencarian kamera utama
}

/* Harga (BIGINT) → BETWEEN langsung pada kolom Harga */
if ($harga_range !== '' && preg_match('/^\d+\-\d+$/', $harga_range)) {
    list($min, $max) = array_map('intval', explode('-', $harga_range, 2)); // Mengambil min dan max harga dari rentang
    if ($min >= 0 && $max >= $min) {
        $where[] = "Harga BETWEEN {$min} AND {$max}"; // Menambahkan kondisi harga dalam rentang tertentu
    }
}

/* ==== Final SQL ==== 
   Alias-kan kolom DB ke nama lama agar kode view di bawah tetap kompatibel.
*/
$sql = "SELECT 
            Nomor AS id,
            Merek_tipe AS merek_tipe,
            Harga AS harga,
            Prosesor AS prosesor,
            Kualitas_Prosesor AS kualitas_prosesor,
            Ram AS ram,
            Rom AS rom,
            Kamera_Utama AS kamera
        FROM tb_smartphone";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where); // Menambahkan kondisi WHERE ke query jika ada
}
$sql .= " ORDER BY LOWER(Merek_tipe) ASC"; // Urutkan hasil berdasarkan merek tipe secara ascending

/* ==== Eksekusi ==== */
$rows = $db->get_results($sql); // Eksekusi query dan simpan hasilnya dalam $rows

/* ==== Helper output aman ==== */
if (!function_exists('h')) {
    function h($s)
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); // Fungsi untuk menghindari XSS
    }
}

/* ==== Formatter tampilan rupiah (hanya untuk output) ==== */
if (!function_exists('format_rupiah_safe')) {
    function format_rupiah_safe($val)
    {
        $num = preg_replace('/[^0-9\-]/', '', (string)$val); // Menghapus karakter selain angka
        if ($num === '' || $num === '-') $num = '0'; // Jika kosong, set 0
        return 'Rp ' . number_format((int)$num, 0, ',', '.'); // Format angka menjadi format Rupiah
    }
}

/* ==== Query string untuk tombol export (bawa semua filter aktif) ==== */
$qs_export = http_build_query([
    'profil'            => $profil,
    'harga_range'       => $harga_range,
    'kualitas_prosesor' => $kualitas,
    'ram'               => $ram,
    'rom'               => $rom,
    'kamera'            => $kamera,
]); // Membuat query string untuk digunakan pada tombol export
?>

<div class="page-header">
    <h1>Filter Smartphone</h1>
</div>

<?php if ($DEBUG): ?>
    <div style="background:#fff3cd;border:1px solid #ffeeba;padding:10px;border-radius:6px;margin-bottom:10px;font-family:monospace;white-space:pre-wrap">
        <strong>DEBUG</strong>
        GET: <?= h(json_encode($_GET, JSON_PRETTY_PRINT)) . "\n" ?>
        SQL: <?= h($sql) . "\n" ?>
    </div>
<?php endif; ?>

<!-- Form untuk filter pencarian smartphone -->
<form method="get" action="index.php">
    <input type="hidden" name="m" value="pencarian_filter">
    <input type="hidden" name="profil" value="<?= h($profil) ?>">

    <div class="row">
        <!-- Harga Filter -->
        <div class="col-md-3">
            <label>Harga</label>
            <select name="harga_range" class="form-control">
                <option value="">-- Semua Harga --</option>
                <option value="1000000-1499999" <?= ($harga_range === '1000000-1499999') ? 'selected' : '' ?>>Rp1.000.000 - Rp1.499.999</option>
                <option value="1500000-1999999" <?= ($harga_range === '1500000-1999999') ? 'selected' : '' ?>>Rp1.500.000 - Rp1.999.999</option>
                <option value="2000000-2499999" <?= ($harga_range === '2000000-2499999') ? 'selected' : '' ?>>Rp2.000.000 - Rp2.499.999</option>
                <option value="2500000-2999999" <?= ($harga_range === '2500000-2999999') ? 'selected' : '' ?>>Rp2.500.000 - Rp2.999.999</option>
                <option value="3000000-3499999" <?= ($harga_range === '3000000-3499999') ? 'selected' : '' ?>>Rp3.000.000 - Rp3.499.999</option>
            </select>
        </div>

        <!-- Kualitas Prosesor Filter -->
        <div class="col-md-3">
            <label>Kualitas Prosesor</label>
            <select name="kualitas_prosesor" class="form-control">
                <option value="">-- Semua Kualitas --</option>
                <option value="1" <?= ($kualitas === '1') ? 'selected' : '' ?>>High</option>
                <option value="2" <?= ($kualitas === '2') ? 'selected' : '' ?>>Middle High</option>
                <option value="3" <?= ($kualitas === '3') ? 'selected' : '' ?>>Middle Low</option>
                <option value="4" <?= ($kualitas === '4') ? 'selected' : '' ?>>Low</option>
            </select>
        </div>

        <!-- RAM Filter -->
        <div class="col-md-2">
            <label>RAM</label>
            <select name="ram" class="form-control">
                <option value="">-- Semua --</option>
                <option value="4 GB" <?= ($ram === '4 GB') ? 'selected' : '' ?>>4 GB</option>
                <option value="6 GB" <?= ($ram === '6 GB') ? 'selected' : '' ?>>6 GB</option>
                <option value="8 GB" <?= ($ram === '8 GB') ? 'selected' : '' ?>>8 GB</option>
                <option value="12 GB" <?= ($ram === '12 GB') ? 'selected' : '' ?>>12 GB</option>
            </select>
        </div>

        <!-- ROM Filter -->
        <div class="col-md-2">
            <label>ROM</label>
            <select name="rom" class="form-control">
                <option value="">-- Semua --</option>
                <option value="32 GB" <?= ($rom === '32 GB') ? 'selected' : '' ?>>32 GB</option>
                <option value="64 GB" <?= ($rom === '64 GB') ? 'selected' : '' ?>>64 GB</option>
                <option value="128 GB" <?= ($rom === '128 GB') ? 'selected' : '' ?>>128 GB</option>
                <option value="256 GB" <?= ($rom === '256 GB') ? 'selected' : '' ?>>256 GB</option>
                <option value="512 GB" <?= ($rom === '512 GB') ? 'selected' : '' ?>>512 GB</option>
            </select>
        </div>

        <!-- Kamera Filter -->
        <div class="col-md-2">
            <label>Kamera Utama</label>
            <select name="kamera" class="form-control">
                <option value="">-- Semua Kamera Utama --</option>
                <option value="8 MP" <?= ($kamera === '8 MP') ? 'selected' : '' ?>>8 MP</option>
                <option value="13 MP" <?= ($kamera === '13 MP') ? 'selected' : '' ?>>13 MP</option>
                <option value="32 MP" <?= ($kamera === '32 MP') ? 'selected' : '' ?>>32 MP</option>
                <option value="50 MP" <?= ($kamera === '50 MP') ? 'selected' : '' ?>>50 MP</option>
                <option value="64 MP" <?= ($kamera === '64 MP') ? 'selected' : '' ?>>64 MP</option>
                <option value="108 MP" <?= ($kamera === '108 MP') ? 'selected' : '' ?>>108 MP</option>
            </select>
        </div>

        <!-- Tombol -->
        <div class="col-md-12" style="margin-top:15px;">
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button class="btn btn-primary" type="submit" style="flex:1 1 160px;">
                    <span class="glyphicon glyphicon-filter"></span> Filter
                </button>
                <a class="btn btn-default" style="flex:1 1 160px;" href="index.php?m=pencarian_filter<?= $profil !== '' ? '&profil=' . urlencode($profil) : '' ?>">
                    <span class="glyphicon glyphicon-refresh"></span> Reset
                </a>
                <a class="btn btn-danger" style="flex:1 1 180px;" href="pencarian_filter_pdf.php?<?= h($qs_export) ?>" target="_blank">
                    <span class="glyphicon glyphicon-print"></span> Cetak PDF
                </a>
                <a class="btn btn-success" style="flex:1 1 190px;" href="pencarian_filter_excel.php?<?= h($qs_export) ?>">
                    <span class="glyphicon glyphicon-download"></span> Export Excel
                </a>
                <a class="btn btn-warning" style="flex:1 1 160px;" href="index.php?m=pencarian<?= $profil !== '' ? '&profil=' . urlencode($profil) : '' ?>">
                    <span class="glyphicon glyphicon-arrow-left"></span> Kembali
                </a>
            </div>
        </div>
    </div>
</form>

<br>

<!-- Tabel untuk menampilkan hasil filter -->
<table class="table table-bordered table-hover">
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
        if ($rows) {
            foreach ($rows as $row) : $no++; ?>
                <tr>
                    <td><?= $no ?></td>
                    <td><?= h($row->merek_tipe) ?></td>
                    <td><?= format_rupiah_safe($row->harga) ?></td>
                    <td><?= h($row->prosesor) ?></td>
                    <td><?= h($row->kualitas_prosesor) ?></td>
                    <td><?= h($row->ram) ?></td>
                    <td><?= h($row->rom) ?></td>
                    <td><?= h($row->kamera) ?></td>
                </tr>
        <?php
            endforeach;
        } else {
            echo '<tr><td colspan="8" class="text-center">Data tidak ditemukan.</td></tr>';
        }
        ?>
    </tbody>
</table>