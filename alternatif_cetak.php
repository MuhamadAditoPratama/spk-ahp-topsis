<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Alternatif</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #000;
            text-align: center;
            /* semua konten dirata-tengah */
            margin: 0;
        }

        h1 {
            margin: 6px 0 2px;
        }

        small {
            display: block;
            margin-bottom: 12px;
        }

        table {
            border-collapse: collapse;
            margin: 0 auto;
            /* tabel berada di tengah halaman */
            width: 90%;
        }

        thead th {
            background: #f2f2f2;
        }

        th,
        td {
            border: 1px solid #444;
            padding: 6px 8px;
            text-align: center;
            /* isi sel dirata-tengah */
            vertical-align: middle;
        }

        @media print {
            @page {
                size: A4;
                margin: 12mm;
            }

            body {
                margin: 0;
            }
        }
    </style>
</head>

<body>

    <h1>Alternatif</h1>
    <small>Profil <?= htmlspecialchars((string)get('profil'), ENT_QUOTES, 'UTF-8') ?></small>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Unik Alternatif</th>
                <th>Nama Smartphone Alternatif</th>
                <th>Sistem Operasi</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Helper aman
            if (!function_exists('h')) {
                function h($v)
                {
                    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
                }
            }

            $q      = esc_field(get('q'));
            $profil = esc_field(get('profil'));

            if (empty($profil)) {
                echo '<tr><td colspan="4">Profil tidak ditemukan!</td></tr>';
            } else {
                // Otomatis pakai kolom nama yang tersedia (baru/lamanya)
                $cekNama = $db->get_results("SHOW COLUMNS FROM tb_alternatif LIKE 'nama_smartphone_alternatif'");
                $colNama = ($cekNama && count($cekNama) > 0) ? 'nama_smartphone_alternatif' : 'nama_alternatif';

                $rows = $db->get_results("
            SELECT
                kode_unik_alternatif,
                $colNama AS nama_alternatif,
                sistem_operasi
            FROM tb_alternatif
            WHERE kode_unik_profil = '$profil'
              AND $colNama LIKE '%$q%'
            ORDER BY kode_unik_alternatif
        ");

                if ($rows) {
                    $no = 0;
                    foreach ($rows as $row) { ?>
                        <tr>
                            <td><?= ++$no ?></td>
                            <td><?= h($row->kode_unik_alternatif) ?></td>
                            <td><?= h($row->nama_alternatif) ?></td>
                            <td><?= h($row->sistem_operasi) ?></td>
                        </tr>
            <?php }
                } else {
                    echo '<tr><td colspan="4">Tidak ada data.</td></tr>';
                }
            }
            ?>
        </tbody>
    </table>

</body>

</html>