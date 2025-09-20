<?php
// Sesuaikan path require_once agar tepat ke folder includes
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

// Fungsi esc_sql jika belum tersedia
if (!function_exists('esc_sql')) {
    function esc_sql($str)
    {
        global $db;
        return mysqli_real_escape_string($db->conn, $str);
    }
}

// Fungsi format rupiah jika belum tersedia
if (!function_exists('format_rupiah_safe')) {
    function format_rupiah_safe($val)
    {
        $num = preg_replace('/[^0-9\-]/', '', (string)$val);
        if ($num === '' || $num === '-') $num = '0';
        return 'Rp ' . number_format((int)$num, 0, ',', '.');
    }
}

// Ambil filter dari URL
$profil           = get('profil') ?? '';
$harga_range      = isset($_GET['harga_range']) ? trim($_GET['harga_range']) : '';
$kualitas         = isset($_GET['kualitas_prosesor']) ? trim($_GET['kualitas_prosesor']) : '';
$ram              = isset($_GET['ram']) ? trim($_GET['ram']) : '';
$rom              = isset($_GET['rom']) ? trim($_GET['rom']) : '';
$kamera           = isset($_GET['kamera']) ? trim($_GET['kamera']) : '';

// Normalisasi utk filter
$norm = function ($s) {
    $s = strtolower($s);
    $s = str_replace([' ', '+', '.', '"', "'"], '', $s);
    $s = str_replace(['gb', 'ext'], '', $s);
    return $s;
};

$ram_norm_user    = $ram !== '' ? $norm($ram) : '';
$rom_norm_user    = $rom !== '' ? $norm($rom) : '';
$kamera_norm_user = $kamera !== '' ? strtolower(str_replace([' ', '"', "'"], '', $kamera)) : '';

// Bangun SQL WHERE dinamis
$where = [];

if ($kualitas !== '') {
    $where[] = "kualitas_prosesor = '" . esc_sql($kualitas) . "'";
}
if ($ram_norm_user !== '') {
    $where[] = "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ram,' ',''),'+',''),'.',''),'GB',''),'gb','')) LIKE '%" . esc_sql($ram_norm_user) . "%'";
}
if ($rom_norm_user !== '') {
    $where[] = "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(rom,' ',''),'+',''),'.',''),'GB',''),'gb','')) LIKE '%" . esc_sql($rom_norm_user) . "%'";
}
if ($kamera_norm_user !== '') {
    // GUNAKAN KOLOM YANG BENAR: kamera_utama
    $where[] = "LOWER(REPLACE(REPLACE(REPLACE(kamera_utama,' ',''), '\"',''), \"'\", '')) LIKE '%" . esc_sql($kamera_norm_user) . "%'";
}
if ($harga_range !== '' && preg_match('/^\d+\-\d+$/', $harga_range)) {
    list($min, $max) = array_map('intval', explode('-', $harga_range, 2));
    if ($min >= 0 && $max >= $min) {
        $where[] = "CAST(REPLACE(REPLACE(REPLACE(harga, 'Rp', ''), '.', ''), ' ', '') AS UNSIGNED) BETWEEN {$min} AND {$max}";
    }
}

// Final SQL Query
// ALIASKAN kamera_utama SEBAGAI kamera supaya output tetap pakai $r->kamera
$sql = "SELECT merek_tipe, harga, prosesor, kualitas_prosesor, ram, rom, kamera_utama AS kamera FROM tb_smartphone";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY LOWER(merek_tipe) ASC";

// Eksekusi query
$rows = $db->get_results($sql);

// Set header supaya file dibuka sebagai Excel
$filename = "smartphone_filtered_" . date('Ymd_His') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Output data dalam format tabel HTML yang Excel bisa baca
echo "<table border='1'>";
echo "<tr>
        <th>No</th>
        <th>Merek & Tipe</th>
        <th>Harga</th>
        <th>Prosesor</th>
        <th>Kualitas Prosesor</th>
        <th>RAM</th>
        <th>ROM</th>
        <th>Kamera Utama</th>
      </tr>";

if ($rows) {
    $no = 1;
    foreach ($rows as $r) {
        echo "<tr>";
        echo "<td>" . $no++ . "</td>";
        echo "<td>" . htmlspecialchars($r->merek_tipe, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . format_rupiah_safe($r->harga) . "</td>";
        echo "<td>" . htmlspecialchars($r->prosesor, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . htmlspecialchars($r->kualitas_prosesor, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . htmlspecialchars($r->ram, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . htmlspecialchars($r->rom, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . htmlspecialchars($r->kamera, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "</tr>";
    }
}
echo "</table>";
