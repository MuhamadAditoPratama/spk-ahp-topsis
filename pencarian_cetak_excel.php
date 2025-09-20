<?php
// Koneksi ke database
$mysqli = new mysqli("localhost", "root", "", "ahp-topsis"); // Sesuaikan
if ($mysqli->connect_error) {
    die("Koneksi gagal: " . $mysqli->connect_error);
}
@$mysqli->set_charset('utf8mb4');

// Ambil parameter pencarian dan urutan dari URL
$q    = isset($_GET['q']) ? strtolower(trim((string)$_GET['q'])) : ''; // Pencarian
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'asc';                  // Pengurutan

// Base SELECT: alias-kan kolom agar kompatibel dengan output bawaan
$sql = "SELECT 
            Merek_tipe        AS merek_tipe,
            Harga             AS harga,
            Prosesor          AS prosesor,
            Kualitas_Prosesor AS kualitas_prosesor,
            Ram               AS ram,
            Rom               AS rom,
            Kamera_Utama      AS kamera
        FROM tb_smartphone";

// WHERE jika ada keyword pencarian (pakai kolom asli, bukan alias)
$params = [];
$types  = '';
if ($q !== '') {
    $sql .= " WHERE 
                LOWER(Merek_tipe) LIKE ? OR 
                LOWER(Prosesor) LIKE ? OR 
                LOWER(Ram) LIKE ? OR 
                LOWER(Rom) LIKE ? OR 
                LOWER(Kamera_Utama) LIKE ? OR 
                CAST(Kualitas_Prosesor AS CHAR) LIKE ?";
    $searchTerm = "%" . $q . "%";
    // 6 parameter string
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];
    $types  = 'ssssss';
}

// ORDER BY (pakai kolom asli)
$sql .= ($sort === 'desc')
    ? " ORDER BY LOWER(Merek_tipe) DESC"
    : " ORDER BY LOWER(Merek_tipe) ASC";

// Siapkan query
$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    die("Gagal prepare statement: " . $mysqli->error);
}

// Bind parameter jika ada pencarian
if ($q !== '') {
    $stmt->bind_param($types, ...$params);
}

// Eksekusi & ambil hasil
$stmt->execute();
$rows = $stmt->get_result();
if ($rows === false) {
    die("Gagal mengambil hasil query.");
}

// Header Excel
$filename = "smartphone_export_" . date('Ymd_His') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Output data dalam tabel untuk Excel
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

$no = 1;
if ($rows && $rows->num_rows > 0) {
    while ($row = $rows->fetch_object()) {
        echo "<tr>";
        echo "<td>" . $no++ . "</td>";
        echo "<td>" . htmlspecialchars($row->merek_tipe) . "</td>";
        echo "<td>" . htmlspecialchars($row->harga) . "</td>"; // biar Excel bisa hitung, jangan format rupiah di sini
        echo "<td>" . htmlspecialchars($row->prosesor) . "</td>";
        echo "<td>" . htmlspecialchars($row->kualitas_prosesor) . "</td>";
        echo "<td>" . htmlspecialchars($row->ram) . "</td>";
        echo "<td>" . htmlspecialchars($row->rom) . "</td>";
        echo "<td>" . htmlspecialchars($row->kamera) . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='8' class='text-center'>Data tidak ditemukan.</td></tr>";
}
echo "</table>";
