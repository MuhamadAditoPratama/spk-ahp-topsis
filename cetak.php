<?php
// Pastikan functions + koneksi DB ketemu (robust path)
$fn = __DIR__ . '/includes/functions.php';
if (!file_exists($fn)) {
    $alt1 = __DIR__ . '/functions.php';
    $alt2 = dirname(__DIR__) . '/includes/functions.php';
    if (file_exists($alt1))       $fn = $alt1;
    elseif (file_exists($alt2))   $fn = $alt2;
    else {
        die("Fatal: file functions.php tidak ditemukan. Periksa path includes/functions.php");
    }
}
require_once $fn;

session_start();
?>
<!doctype html>
<html>

<head>
    <title>Cetak Laporan</title>
    <meta charset="utf-8">
    <style>
        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Verdana, Arial, sans-serif;
            font-size: 13px;
            color: #000;
        }

        /* Centering wrapper di halaman & saat print */
        .wrapper {
            width: 100%;
            max-width: 980px;
            margin: 0 auto;
        }

        /* Heading & subheading rata tengah */
        h1 {
            font-size: 16px;
            border-bottom: 4px double #000;
            padding: 6px 0 4px;
            margin: 0;
            text-align: center;
        }

        small {
            display: block;
            text-align: center;
            color: #555;
            margin-top: 4px;
        }

        /* Tabel di tengah halaman (bukan mepet kiri) */
        table {
            border-collapse: collapse;
            margin: 12px auto;
            /* ini yang bikin ketengah */
            width: 100%;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 6px 8px;
        }

        th {
            background: #f5f5f5;
        }

        .text-center {
            text-align: center;
        }

        /* Set ukuran & margin halaman cetak */
        @page {
            size: A4;
            margin: 12mm;
        }

        @media print {
            body {
                margin: 0;
            }

            .wrapper {
                margin: 0 auto !important;
            }
        }

        /* Kalau mau SEMUA isi tabel rata tengah, aktifkan di bawah ini:
        table td, table th { text-align:center; }
        */
    </style>
</head>

<body onload="window.print()">
    <div class="wrapper">
        <?php
        // Modul cetak (mis. m=profil) — default ke 'profil' biar aman
        $mod = get('m');
        if ($mod === null || $mod === '') $mod = 'profil';

        // Jika parameter 'profil' belum ada → pakai profil terakhir (fallback)
        $profilParam = get('profil');
        if ($profilParam === null || $profilParam === '') {
            $row = $db->get_row("SELECT kode_unik_profil FROM tb_profil ORDER BY kode_unik_profil DESC LIMIT 1");
            if ($row) {
                $to = "cetak.php?m=" . urlencode($mod) . "&profil=" . urlencode($row->kode_unik_profil);
                echo "<script>location.href='$to';</script>";
                exit;
            } else {
                echo "<h1>Tidak ada data profil</h1>";
                exit;
            }
        }

        // Validasi profil yang dipilih ada di DB
        $PROFIL = esc_field($profilParam);
        $exists = $db->get_var("SELECT 1 FROM tb_profil WHERE kode_unik_profil='$PROFIL' LIMIT 1");
        if (!$exists) {
            echo "<h1>Profil Tidak Ditemukan</h1>";
            exit;
        }

        // Include file cetak sesuai modul
        $file_cetak = basename($mod) . '_cetak.php';
        if (is_file($file_cetak)) {
            include $file_cetak;
        } else {
            echo "<h1>File cetak tidak ditemukan: " . htmlspecialchars($file_cetak, ENT_QUOTES, 'UTF-8') . "</h1>";
        }
        ?>
    </div>
</body>

</html>