<?php
// Koneksi ke database
$mysqli = new mysqli("localhost", "root", "", "ahp-topsis");
if ($mysqli->connect_error) {
    die("Koneksi gagal: " . $mysqli->connect_error);
}
@$mysqli->set_charset('utf8mb4');

// Ambil parameter
$q    = isset($_GET['q']) ? strtolower(trim((string)$_GET['q'])) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'asc';

// Base SELECT mengikuti urutan kolom di profil.php
$sql = "SELECT 
    kode_unik_profil AS kode_profil,
    program_studi,
    angkatan,
    nama_lengkap,
    pilihan_ke_1 AS pilihan1,
    pilihan_ke_2 AS pilihan2,
    pilihan_ke_3 AS pilihan3,
    pilihan_ke_4 AS pilihan4,
    pilihan_ke_5 AS pilihan5,
    smartphone
FROM tb_profil";

// WHERE jika ada keyword pencarian
$params = [];
$types  = '';
if ($q !== '') {
    $sql .= " WHERE 
        LOWER(kode_unik_profil) LIKE ? OR 
        LOWER(program_studi)    LIKE ? OR 
        LOWER(angkatan)         LIKE ? OR 
        LOWER(nama_lengkap)     LIKE ? OR 
        LOWER(pilihan_ke_1)     LIKE ? OR 
        LOWER(pilihan_ke_2)     LIKE ? OR 
        LOWER(pilihan_ke_3)     LIKE ? OR 
        LOWER(pilihan_ke_4)     LIKE ? OR 
        LOWER(pilihan_ke_5)     LIKE ? OR 
        LOWER(smartphone)       LIKE ?";
    $searchTerm = "%" . $q . "%";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];
    $types  = 'ssssssssss';
}

// ORDER BY
$sql .= ($sort === 'desc')
    ? " ORDER BY LOWER(kode_unik_profil) DESC"
    : " ORDER BY LOWER(kode_unik_profil) ASC";

// Siapkan query
$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    die("Gagal prepare statement: " . $mysqli->error);
}
if ($q !== '') {
    $stmt->bind_param($types, ...$params);
}

// Eksekusi & ambil hasil
$stmt->execute();
$rows = $stmt->get_result();
if ($rows === false) {
    die("Gagal mengambil hasil query.");
}

// Helper label prodi untuk Excel
function prodi_label_excel($v)
{
    $kode = strtoupper(trim((string)$v));
    if ($kode === '') return '-';
    $map = [
        'INF'  => 'Informatika',
        'SI'   => 'Sistem Informasi',
        'TI'   => 'Teknik Informatika',
        'MTK'  => 'Matematika',
        'STAT' => 'Statistika',
        'AK'   => 'Akuntansi',
    ];
    return $map[$kode] ?? $kode;
}

// Header Excel (HTML-as-Excel)
$filename = "profil_export_" . date('Ymd_His') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Output tabel
echo "<table border='1'>";
echo "<tr>
        <th>No</th>
        <th>Kode Unik Profil</th>
        <th>Program Studi</th>
        <th>Angkatan</th>
        <th>Nama Lengkap</th>
        <th>Pilihan ke-1 (Budget)</th>
        <th>Pilihan ke-2</th>
        <th>Pilihan ke-3</th>
        <th>Pilihan ke-4</th>
        <th>Pilihan ke-5</th>
        <th>Smartphone</th>
      </tr>";

$no = 1;
if ($rows && $rows->num_rows > 0) {
    while ($row = $rows->fetch_object()) {
        $kode_profil   = htmlspecialchars((string)($row->kode_profil ?? ''), ENT_QUOTES, 'UTF-8');
        $program_studi = htmlspecialchars((string)prodi_label_excel($row->program_studi ?? ''), ENT_QUOTES, 'UTF-8');
        $angkatan      = htmlspecialchars((string)($row->angkatan ?? ''), ENT_QUOTES, 'UTF-8');
        $nama_lengkap  = htmlspecialchars((string)($row->nama_lengkap ?? ''), ENT_QUOTES, 'UTF-8');

        // Biarkan nilai pilihan sebagai teks apa adanya (Excel bisa memformat sendiri jika dibutuhkan)
        $pil1 = htmlspecialchars((string)($row->pilihan1 ?? ''), ENT_QUOTES, 'UTF-8');
        $pil2 = htmlspecialchars((string)($row->pilihan2 ?? ''), ENT_QUOTES, 'UTF-8');
        $pil3 = htmlspecialchars((string)($row->pilihan3 ?? ''), ENT_QUOTES, 'UTF-8');
        $pil4 = htmlspecialchars((string)($row->pilihan4 ?? ''), ENT_QUOTES, 'UTF-8');
        $pil5 = htmlspecialchars((string)($row->pilihan5 ?? ''), ENT_QUOTES, 'UTF-8');

        $smartphone    = htmlspecialchars((string)($row->smartphone ?? ''), ENT_QUOTES, 'UTF-8');

        echo "<tr>";
        echo "<td>" . $no++ . "</td>";
        echo "<td>" . $kode_profil   . "</td>";
        echo "<td>" . $program_studi . "</td>";
        echo "<td>" . $angkatan      . "</td>";
        echo "<td>" . $nama_lengkap  . "</td>";
        echo "<td>" . $pil1          . "</td>";
        echo "<td>" . $pil2          . "</td>";
        echo "<td>" . $pil3          . "</td>";
        echo "<td>" . $pil4          . "</td>";
        echo "<td>" . $pil5          . "</td>";
        echo "<td>" . $smartphone    . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='11' class='text-center'>Data tidak ditemukan.</td></tr>";
}
echo "</table>";
exit;
