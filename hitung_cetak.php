<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Hasil Perhitungan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            text-align: center;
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
            width: 90%;
            margin: 0 auto;
        }

        th,
        td {
            border: 1px solid #444;
            padding: 6px 8px;
            text-align: center;
        }

        thead th {
            background: #f2f2f2;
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

    <h1>Hasil Perhitungan</h1>
    <small>Profil <?= htmlspecialchars((string)get('profil'), ENT_QUOTES, 'UTF-8') ?></small>

    <table class="table table-bordered table-hover table-striped">
        <thead>
            <tr>
                <th>Rank</th>
                <th>Kode</th>
                <th>Nama Alternatif</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // helper aman
            if (!function_exists('h')) {
                function h($v)
                {
                    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
                }
            }

            $PROFIL = esc_field(get('profil'));

            if (empty($PROFIL)) {
                echo '<tr><td colspan="4">Profil tidak ditemukan!</td></tr>';
            } else {
                // Hitung ulang preferensi seperti di halaman hitung
                $matriks = AHP_get_relkriteria();
                $total   = AHP_get_total_kolom($matriks);
                $normalA = AHP_normalize($matriks, $total);
                $rata    = AHP_get_rata($normalA);

                $normalTopsis = TOPSIS_nomalize(TOPSIS_get_hasil_analisa(false));
                $terbobot     = TOPSIS_nomal_terbobot($normalTopsis, $rata);
                $ideal        = TOPSIS_solusi_ideal($terbobot);
                $jarak        = TOPSIS_jarak_solusi($terbobot, $ideal);
                $pref         = TOPSIS_preferensi($jarak);

                global $ALTERNATIF;
                $sorted = $pref;
                arsort($sorted);
                $rankNo = 1;
                foreach ($sorted as $key => $val) {
                    $nama = isset($ALTERNATIF[$key]) ? $ALTERNATIF[$key] : $key;
                    echo "<tr>";
                    echo "<td>" . $rankNo . "</td>";
                    echo "<td>" . h($key) . "</td>";
                    echo "<td>" . h($nama) . "</td>";
                    echo "<td>" . round($val, 5) . "</td>";
                    echo "</tr>";
                    $rankNo++;
                }

                if ($rankNo === 1) {
                    echo '<tr><td colspan="4">Tidak ada data.</td></tr>';
                }
            }
            ?>
        </tbody>
    </table>

</body>

</html>