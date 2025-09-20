<?php
// Koneksi ke database MySQLi
$mysqli = new mysqli("localhost", "root", "", "ahp-topsis"); // Sesuaikan dengan nama database kamu

// Periksa koneksi
if ($mysqli->connect_error) {
    die("Koneksi gagal: " . $mysqli->connect_error);
}

// Ambil parameter pencarian dan urutan dari URL menggunakan $_GET[]
$q    = isset($_GET['q']) ? strtolower(trim((string)$_GET['q'])) : ''; // Pencarian
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'asc';  // Pengurutan (A-Z atau Z-A)

// Build SQL (pakai alias kolom agar kompatibel dengan kode tampilan)
if ($q === '') {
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
} else {
    $sql = "SELECT 
                Nomor AS id,
                Merek_tipe AS merek_tipe,
                Harga AS harga,
                Prosesor AS prosesor,
                Kualitas_Prosesor AS kualitas_prosesor,
                Ram AS ram,
                Rom AS rom,
                Kamera_Utama AS kamera
            FROM tb_smartphone
            WHERE 
                LOWER(Merek_tipe) LIKE ? OR 
                LOWER(Prosesor) LIKE ? OR 
                LOWER(Ram) LIKE ? OR 
                LOWER(Rom) LIKE ? OR 
                LOWER(Kamera_Utama) LIKE ? OR 
                CAST(Kualitas_Prosesor AS CHAR) LIKE ?";
}

// Menambahkan pengurutan berdasarkan parameter sort (A-Z atau Z-A)
if ($sort == 'desc') {
    $sql .= " ORDER BY LOWER(Merek_tipe) DESC"; // Urutan Z-A
} else {
    $sql .= " ORDER BY LOWER(Merek_tipe) ASC";  // Urutan A-Z (default)
}

// Siapkan prepared statement
$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    die("Gagal prepare statement: " . $mysqli->error);
}

// Pastikan kita menambahkan wildcard "%" untuk pencocokkan dengan LIKE
$searchTerm = "%" . $q . "%";

// Bind parameter dan eksekusi
if ($q !== '') {
    // 6 parameter string sesuai jumlah LIKE
    $stmt->bind_param('ssssss', $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
}

// Eksekusi query
$stmt->execute();

// Ambil hasil query
$rows = $stmt->get_result();

// Debug jumlah hasil
if ($rows === false) {
    echo "Error: Gagal mengambil hasil query.<br>";
    exit;
} else {
    echo "Jumlah Hasil: " . $rows->num_rows . "<br>";
    if ($rows->num_rows == 0) {
        echo "Data tidak ditemukan!";
        exit;
    }
}
?>

<html>

<head>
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
                margin-top: 0;
                margin-bottom: 0;
            }

            @page {
                margin: 0;
            }
        }
    </style>
</head>

<body>

    <h1>Hasil Pencarian Smartphone</h1>
    <small class="no-print">Pencarian untuk: <?= htmlspecialchars($q) ?></small>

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
                <th>Kamera</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 0;
            if ($rows && $rows->num_rows > 0) {
                while ($row = $rows->fetch_object()) : $no++; ?>
                    <tr>
                        <td><?= $no ?></td>
                        <td><?= htmlspecialchars($row->merek_tipe) ?></td>
                        <td>Rp <?= number_format((int)$row->harga, 0, ',', '.') ?></td>
                        <td><?= htmlspecialchars($row->prosesor) ?></td>
                        <td><?= htmlspecialchars($row->kualitas_prosesor) ?></td>
                        <td><?= htmlspecialchars($row->ram) ?></td>
                        <td><?= htmlspecialchars($row->rom) ?></td>
                        <td><?= htmlspecialchars($row->kamera) ?></td>
                    </tr>
                <?php endwhile;
            } else { ?>
                <tr>
                    <td colspan="8" class="text-center">Data tidak ditemukan.</td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <!-- Tombol Cetak -->
    <button class="no-print" onclick="window.print()">Cetak Halaman</button>

    <!-- Tombol Export ke Excel -->
    <a class="no-print" href="pencarian_cetak_excel.php?q=<?= urlencode($q) ?>&sort=<?= urlencode($sort) ?>" style="margin-top: 10px; display:inline-block;">
        Export ke Excel
    </a>

</body>

</html>