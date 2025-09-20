<?php
$mysqli = new mysqli("localhost", "root", "", "ahp-topsis");
if ($mysqli->connect_error) {
    die("Koneksi gagal: " . $mysqli->connect_error);
}
@$mysqli->set_charset('utf8mb4');

$q = isset($_GET['q']) ? strtolower(trim((string)$_GET['q'])) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'asc';

function prodi_label($v)
{
    $v = trim((string)$v);
    $map = [
        'SI' => 'Sistem Informasi',
        'INF' => 'Informatika',
        'TI' => 'Teknik Informatika',
        'MTK' => 'Matematika'
    ];
    return $map[$v] ?? $v;
}

function _budget_num_to_label($num)
{
    switch (trim((string)$num)) {
        case '5':
            return '1.000.000 - 1.499.999';
        case '4':
            return '1.500.000 - 1.999.999';
        case '3':
            return '2.000.000 - 2.499.999';
        case '2':
            return '2.500.000 - 2.999.999';
        case '1':
            return '3.000.000 - 3.499.999';
        default:
            return '';
    }
}

function budget_display($val)
{
    $v = trim((string)$val);
    if ($v === '') return '';
    $label = _budget_num_to_label($v);
    if ($label === '') $label = $v;
    if (stripos($label, 'rp') !== false) return $label;
    if (preg_match('/^\s*([\d\.]+)\s*-\s*([\d\.]+)\s*$/', $label, $m)) {
        return 'Rp' . $m[1] . ' - Rp' . $m[2];
    }
    return $label;
}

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

$params = [];
$types  = '';
if ($q !== '') {
    $sql .= " WHERE 
        LOWER(kode_unik_profil) LIKE ? OR 
        LOWER(program_studi) LIKE ? OR 
        LOWER(angkatan) LIKE ? OR 
        LOWER(nama_lengkap) LIKE ? OR 
        LOWER(pilihan_ke_1) LIKE ? OR 
        LOWER(pilihan_ke_2) LIKE ? OR 
        LOWER(pilihan_ke_3) LIKE ? OR 
        LOWER(pilihan_ke_4) LIKE ? OR 
        LOWER(pilihan_ke_5) LIKE ? OR 
        LOWER(smartphone) LIKE ?";
    $searchTerm = "%" . $q . "%";
    $params = [
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    ];
    $types  = 'ssssssssss';
}

$sql .= ($sort === 'desc')
    ? " ORDER BY LOWER(kode_unik_profil) DESC"
    : " ORDER BY LOWER(kode_unik_profil) ASC";

$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    die("Gagal prepare statement: " . $mysqli->error);
}

if ($q !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result();
if ($rows === false) {
    die("Gagal mengambil hasil query.");
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <title>Cetak Profil</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 16px;
        }

        h1 {
            text-align: center;
            margin: 0 0 4px 0;
        }

        small {
            display: block;
            text-align: center;
            margin-bottom: 12px;
        }

        table.table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            border: 1px solid #000;
            padding: 6px 8px;
            vertical-align: middle;
        }

        .table th {
            background: #f0f0f0;
            text-align: center;
        }

        .text-center {
            text-align: center;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-row-group;
        }

        tr {
            page-break-inside: avoid;
        }

        td.pilihan2 {
            max-width: 120px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            text-align: center;
        }

        @media print {
            @page {
                size: A4 landscape;
                margin: 10mm;
            }

            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }

        .button-container {
            margin-top: 20px;
            text-align: center;
        }
    </style>
</head>

<body>
    <h1>Profil</h1>
    <small>Semua Profil</small>

    <table class="table">
        <thead>
            <tr>
                <th style="width:40px;">No</th>
                <th>Kode Unik Profil</th>
                <th>Program Studi</th>
                <th style="width:90px;">Angkatan</th>
                <th>Nama Lengkap</th>
                <th class="text-center" style="min-width:140px;">Pilihan ke-1 (Budget)</th>
                <th class="pilihan2">Pilihan ke-2</th>
                <th>Pilihan ke-3</th>
                <th>Pilihan ke-4</th>
                <th>Pilihan ke-5</th>
                <th>Smartphone</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows->num_rows > 0): ?>
                <?php $no = 1;
                while ($row = $rows->fetch_object()): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row->kode_profil ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(prodi_label($row->program_studi ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center"><?= htmlspecialchars((string)($row->angkatan ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->nama_lengkap ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center"><?= htmlspecialchars(budget_display($row->pilihan1 ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="pilihan2"><?= htmlspecialchars($row->pilihan2 ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->pilihan3 ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->pilihan4 ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->pilihan5 ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->smartphone ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="11" class="text-center">Data tidak ditemukan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="button-container">
        <button class="btn btn-primary" onclick="window.print();">Cetak PDF</button>
        <a href="profil_cetak_excel.php?q=<?= urlencode($q) ?>&sort=<?= urlencode($sort) ?>" class="btn btn-info" style="margin-top: 10px;">Export ke Excel</a>
    </div>
</body>

</html>