<style>
    .text-primary {
        font-weight: bold;
    }

    .nw {
        white-space: nowrap;
    }
</style>

<div class="page-header">
    <h1>Perhitungan</h1>

    <?php
    // helper aman
    if (!function_exists('h')) {
        function h($v)
        {
            return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        }
    }
    ?>

    <form class="form-inline" action="" method="get">
        <?php
        // Pilih PROFIL
        $profils = $db->get_results("SELECT * FROM tb_profil ORDER BY kode_unik_profil");
        ?>
        <input type="hidden" name="m" value="<?= h(get('m')) ?>">
        <div class="form-group">
            <select class="form-control" name="profil">
                <?php foreach ($profils as $p) { ?>
                    <option value="<?= h($p->kode_unik_profil) ?>"
                        <?= $p->kode_unik_profil == get('profil') ? 'selected' : '' ?>>
                        <?= h($p->kode_unik_profil) ?>
                    </option>
                <?php } ?>
            </select>
        </div>
        <div class="form-group">
            <button class="btn btn-primary" type="submit">
                <span class="glyphicon glyphicon-list-alt"></span> Set Profil
            </button>
        </div>
    </form>
</div>

<?php
// ---- Validasi data dasar untuk profil aktif ----
$PROFIL = esc_field(get('profil'));

// Hitung ketersediaan data minimal
$cntAlt = $PROFIL ? (int)$db->get_var("SELECT COUNT(*) FROM tb_alternatif WHERE kode_unik_profil='$PROFIL'") : 0;
$cntKri = $PROFIL ? (int)$db->get_var("SELECT COUNT(*) FROM tb_kriteria WHERE kode_unik_profil='$PROFIL'") : 0;
$cntRel = $PROFIL ? (int)$db->get_var("SELECT COUNT(*) FROM tb_rel_alternatif WHERE kode_unik_profil='$PROFIL' AND nilai>0") : 0;

if (!$PROFIL) {
    echo "Profil belum dipilih.";
} elseif ($cntAlt < 3 || $cntKri < 3) {
    echo "Tampaknya anda belum mengatur alternatif dan kriteria. Silahkan tambahkan minimal 3 alternatif dan 3 kriteria.";
} elseif ($cntRel === 0) {
    echo "Tampaknya anda belum mengatur nilai alternatif. Silahkan atur pada menu <strong>Nilai Bobot</strong> &raquo; <strong>Nilai Bobot Alternatif</strong>.";
} else {
    // ====== Mapping kode alternatif -> nama smartphone (cek kolom otomatis) ======
    $ALTERNATIF = [];
    $kodeCandidates = ['kode_unik_alternatif', 'kode_alternatif', 'kode', 'kode_unik', 'id_alternatif'];
    $namaCandidates = ['judul', 'nama_smartphone_alternatif', 'nama_alternatif', 'nama', 'keterangan'];
    $colExists = function ($table, $col) use ($db) {
        return (bool)$db->get_var("SHOW COLUMNS FROM `$table` LIKE '$col'");
    };
    $colKode = null;
    foreach ($kodeCandidates as $c) {
        if ($colExists('tb_alternatif', $c)) {
            $colKode = $c;
            break;
        }
    }
    $colNama = null;
    foreach ($namaCandidates as $c) {
        if ($colExists('tb_alternatif', $c)) {
            $colNama = $c;
            break;
        }
    }
    if ($colKode && $colNama) {
        $altRows = $db->get_results("SELECT `$colKode` AS kode, `$colNama` AS nama FROM tb_alternatif WHERE kode_unik_profil='$PROFIL' ORDER BY `$colKode`");
        if ($altRows) {
            foreach ($altRows as $row) {
                $kode = trim($row->kode);
                $nama = trim((string)$row->nama);
                $ALTERNATIF[$kode] = ($nama !== '') ? $nama : $kode;
            }
        }
    }
    // =========================================================================================
?>

    <div class="panel panel-primary">
        <div class="panel-heading"><strong>Mengukur Konsistensi Kriteria (AHP)</strong></div>
        <div class="panel-body">

            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <a role="button" data-toggle="collapse" data-parent="#accordion" href="#c11" aria-expanded="false" aria-controls="c11">
                            Matriks Perbandingan Kriteria
                        </a>
                    </h3>
                </div>
                <div class="panel-body collapse" id="c11">
                    <p>Pertama-tama menyusun hirarki dimana diawali dengan tujuan, kriteria dan alternatif-alternatif pada tingkat paling bawah. Selanjutnya menetapkan perbandingan berpasangan antar kriteria dalam bentuk matriks.</p>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <?php
                            // Ambil matriks mentah
                            $matriks = AHP_get_relkriteria();

                            // === Lengkapi & selaraskan matriks ===
                            $CODES = array_keys($matriks);
                            foreach ($matriks as $row) foreach ($row as $colKey => $_) if (!in_array($colKey, $CODES, true)) $CODES[] = $colKey;
                            natsort($CODES);
                            $CODES = array_values($CODES);

                            foreach ($CODES as $i) {
                                if (!isset($matriks[$i])) $matriks[$i] = [];
                                foreach ($CODES as $j) {
                                    if ($i === $j) {
                                        $matriks[$i][$j] = 1.0;
                                    } elseif (isset($matriks[$i][$j]) && $matriks[$i][$j] !== '' && $matriks[$i][$j] !== null) {
                                        $matriks[$i][$j] = (float)$matriks[$i][$j];
                                    } elseif (isset($matriks[$j][$i]) && $matriks[$j][$i] !== '' && $matriks[$j][$i] !== null) {
                                        $v = (float)$matriks[$j][$i];
                                        $matriks[$i][$j] = ($v != 0.0) ? (1.0 / $v) : 1.0;
                                    } else {
                                        $matriks[$i][$j] = 1.0;
                                    }
                                }
                                $matriks[$i] = array_replace(array_fill_keys($CODES, 1.0), $matriks[$i]);
                            }

                            // Total kolom pakai urutan $CODES
                            $total = [];
                            foreach ($CODES as $j) {
                                $sum = 0.0;
                                foreach ($CODES as $i) $sum += (float)$matriks[$i][$j];
                                $total[$j] = $sum;
                            }

                            echo "<thead><tr><th></th>";
                            foreach ($CODES as $code) echo "<th class='nw'>" . h($code) . "</th>";
                            echo "</tr></thead>";

                            foreach ($CODES as $i) {
                                echo "<tr><th class='nw'>" . h($i) . "</th>";
                                foreach ($CODES as $j) echo "<td>" . round((float)$matriks[$i][$j], 3) . "</td>";
                                echo "</tr>";
                            }

                            echo "<tfoot><tr><th class='nw'>Total</th>";
                            foreach ($CODES as $j) echo "<td class='text-primary'>" . round((float)$total[$j], 3) . "</td>";
                            echo "</tr></tfoot>";
                            ?>
                        </table>
                    </div>
                </div>
            </div>

            <?php
            // Normalisasi & bobot prioritas menggunakan matriks lengkap
            $normal = AHP_normalize($matriks, $total);
            $rata   = AHP_get_rata($normal);
            ?>

            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <a role="button" data-toggle="collapse" data-parent="#accordion" href="#c12" aria-expanded="false" aria-controls="c12">
                            Matriks Bobot Prioritas Kriteria
                        </a>
                    </h3>
                </div>
                <div class="panel-body collapse" id="c12">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <?php
                            echo "<thead><tr><th></th>";
                            foreach ($CODES as $code) echo "<th class='nw'>" . h($code) . "</th>";
                            echo "<th class='nw'>Bobot Prioritas</th></tr></thead>";

                            foreach ($CODES as $i) {
                                echo "<tr>";
                                echo "<th class='nw'>" . h($i) . "</th>";
                                foreach ($CODES as $j) {
                                    $val = isset($normal[$i][$j]) ? (float)$normal[$i][$j] : 0.0;
                                    echo "<td>" . round($val, 3) . "</td>";
                                }
                                $bp = isset($rata[$i]) ? (float)$rata[$i] : 0.0;
                                echo "<td class='text-primary'>" . round($bp, 3) . "</td>";
                                echo "</tr>";
                            }
                            ?>
                        </table>
                    </div>
                </div>
            </div>

            <?php
            // Konsistensi
            $cm = AHP_consistency_measure($matriks, $rata);
            ?>

            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <a role="button" data-toggle="collapse" data-parent="#accordion" href="#c13" aria-expanded="false" aria-controls="c13">
                            Matriks Konsistensi Kriteria
                        </a>
                    </h3>
                </div>
                <div class="panel-body collapse" id="c13">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <?php
                            echo "<thead><tr><th></th>";
                            foreach ($CODES as $code) echo "<th class='nw'>" . h($code) . "</th>";
                            echo "<th>Bobot</th></tr></thead>";

                            foreach ($CODES as $i) {
                                echo "<tr>";
                                echo "<th class='nw'>" . h($i) . "</th>";
                                foreach ($CODES as $j) {
                                    $val = isset($normal[$i][$j]) ? (float)$normal[$i][$j] : 0.0;
                                    echo "<td>" . round($val, 3) . "</td>";
                                }
                                $bw = isset($cm[$i]) ? (float)$cm[$i] : 0.0;
                                echo "<td class='text-primary'>" . round($bw, 3) . "</td>";
                                echo "</tr>";
                            }
                            ?>
                        </table>
                    </div>

                    <p>Berikut tabel ratio index berdasarkan ordo matriks.</p>
                    <table class="table table-bordered">
                        <tr>
                            <th>Ordo matriks</th>
                            <?php global $nRI;
                            foreach ($nRI as $key => $value) {
                                echo (count($CODES) == $key) ? "<td class='text-primary'>$key</td>" : "<td>$key</td>";
                            } ?>
                        </tr>
                        <tr>
                            <th>Ratio index</th>
                            <?php foreach ($nRI as $key => $value) {
                                echo (count($CODES) == $key) ? "<td class='text-primary'>$value</td>" : "<td>$value</td>";
                            } ?>
                        </tr>
                    </table>
                </div>
                <div class="panel-footer">
                    <?php
                    $CI = ((array_sum($cm) / count($cm)) - count($cm)) / (count($cm) - 1);
                    $RI = $nRI[count($CODES)] ?? 1;
                    $CR = $CI / $RI;
                    echo "<p>Consistency Index: " . round((float)$CI, 3) . "<br />";
                    echo "Ratio Index: " . round((float)$RI, 3) . "<br />";
                    echo "Consistency Ratio: " . round((float)$CR, 3);
                    echo ($CR > 0.10) ? " (Tidak konsisten)<br />" : " (Konsisten)<br />";
                    ?>
                </div>
            </div>

        </div>
    </div>

    <!-- TOPSIS -->
    <div class="panel panel-primary">
        <div class="panel-heading"><strong>Perhitungan TOPSIS</strong></div>
        <div class="panel-body">

            <?php
            /* ===================== BANGUN MATRKS KEPUTUSAN X DARI DB ===================== */
            // Kriteria (kode & nama)
            $kriRows = $db->get_results("
                SELECT kode_unik_kriteria AS kode, nama_kriteria AS nama
                FROM tb_kriteria
                WHERE kode_unik_profil = '$PROFIL'
                ORDER BY kode_unik_kriteria
            ") ?: [];
            $CRIT_CODES = [];
            $CRIT_NAME = [];
            foreach ($kriRows as $r) {
                $CRIT_CODES[] = $r->kode;
                $CRIT_NAME[$r->kode] = $r->nama;
            }

            // Alternatif (kode)
            $altRows2 = $db->get_results("
                SELECT kode_unik_alternatif AS kode
                FROM tb_alternatif
                WHERE kode_unik_profil = '$PROFIL'
                ORDER BY kode_unik_alternatif
            ") ?: [];

            // Relasi nilai
            $relRows = $db->get_results("
                SELECT kode_unik_alternatif AS alt, kode_unik_kriteria AS kri, nilai
                FROM tb_rel_alternatif
                WHERE kode_unik_profil = '$PROFIL'
            ") ?: [];
            $REL = [];
            foreach ($relRows as $r) {
                $REL[$r->alt][$r->kri] = (float)$r->nilai;
            }

            // Matriks X berformat: X['A1']['C1']=nilai
            $X = [];
            foreach ($altRows2 as $a) {
                $row = [];
                foreach ($CRIT_CODES as $cj) {
                    $row[$cj] = isset($REL[$a->kode][$cj]) ? (float)$REL[$a->kode][$cj] : 0.0;
                }
                $X[$a->kode] = $row;
            }
            /* ============================================================================ */
            ?>

            <div class="panel panel-primary">
                <div class="panel-heading"><strong>Hasil Analisa</strong></div>
                <div class="panel-body oxa">
                    <table class="table table-bordered table-striped table-hover">
                        <?php
                        // Header pakai NAMA kriteria (sesuai screenshot Hasil Analisa)
                        echo "<tr><th></th>";
                        foreach ($CRIT_CODES as $cj) echo "<th>" . h($CRIT_NAME[$cj]) . "</th>";
                        echo "</tr>";

                        // Baris pakai nama alternatif (mapping $ALTERNATIF), nilai dari X (sinkron dengan rel_alternatif.php)
                        foreach ($X as $altCode => $cols) {
                            $namaAlt = isset($ALTERNATIF[$altCode]) ? $ALTERNATIF[$altCode] : $altCode;
                            echo "<tr><th>" . h($namaAlt) . "</th>";
                            foreach ($CRIT_CODES as $cj) {
                                echo "<td>" . h((string)$cols[$cj]) . "</td>";
                            }
                            echo "</tr>";
                        }
                        ?>
                    </table>
                </div>
            </div>

            <?php
            // =================== Normalisasi dari X (bukan fungsi lama) ===================
            $normalTopsis = TOPSIS_nomalize($X);
            ?>

            <div class="panel panel-primary">
                <div class="panel-heading"><strong>Normalisasi</strong></div>
                <div class="panel-body oxa">
                    <table class="table table-bordered table-striped table-hover">
                        <?php
                        echo "<tr><th></th>";
                        foreach ($CRIT_CODES as $cj) echo "<th>$cj</th>";
                        echo "</tr>";

                        $no = 1;
                        foreach ($normalTopsis as $altCode => $cols) {
                            echo "<tr>";
                            echo "<th>A" . $no . "</th>";
                            foreach ($CRIT_CODES as $cj) {
                                $v = isset($cols[$cj]) ? $cols[$cj] : 0.0;
                                echo "<td>" . round((float)$v, 5) . "</td>";
                            }
                            echo "</tr>";
                            $no++;
                        }
                        ?>
                    </table>
                </div>
            </div>

            <?php
            // Normalisasi Terbobot
            $terbobot = TOPSIS_nomal_terbobot($normalTopsis, $rata);
            ?>

            <div class="panel panel-primary">
                <div class="panel-heading"><strong>Normalisasi Terbobot</strong></div>
                <div class="panel-body oxa">
                    <table class="table table-bordered table-striped table-hover">
                        <?php
                        echo "<tr><th></th>";
                        foreach ($CRIT_CODES as $cj) echo "<th>$cj</th>";
                        echo "</tr>";

                        foreach ($terbobot as $altCode => $cols) {
                            echo "<tr>";
                            echo "<th>$altCode</th>";
                            foreach ($CRIT_CODES as $cj) {
                                $v = isset($cols[$cj]) ? $cols[$cj] : 0.0;
                                echo "<td>" . round((float)$v, 5) . "</td>";
                            }
                            echo "</tr>";
                        }
                        ?>
                    </table>
                </div>
            </div>

            <?php
            // Solusi ideal, jarak & preferensi
            $ideal = TOPSIS_solusi_ideal($terbobot);          // gunakan aturan benefit/cost di fungsi ini
            $jarak = TOPSIS_jarak_solusi($terbobot, $ideal);
            $pref  = TOPSIS_preferensi($jarak);
            ?>

            <div class="panel panel-primary">
                <div class="panel-heading"><strong>Matriks Solusi Ideal</strong></div>
                <div class="panel-body oxa">
                    <table class="table table-bordered table-striped table-hover">
                        <?php
                        echo "<tr><th></th>";
                        foreach ($CRIT_CODES as $cj) echo "<th>$cj</th>";
                        echo "</tr>";

                        foreach ($ideal as $tipe => $cols) {
                            echo "<tr>";
                            echo "<th>$tipe</th>";
                            foreach ($CRIT_CODES as $cj) {
                                $v = isset($cols[$cj]) ? $cols[$cj] : 0.0;
                                echo "<td>" . round((float)$v, 5) . "</td>";
                            }
                            echo "</tr>";
                        }
                        ?>
                    </table>
                </div>
            </div>

            <div class="panel panel-primary">
                <div class="panel-heading"><strong>Jarak Solusi &amp; Nilai Preferensi</strong></div>
                <div class="panel-body oxa">
                    <table class="table table-bordered table-striped table-hover">
                        <tr>
                            <th></th>
                            <th>Positif</th>
                            <th>Negatif</th>
                            <th>Preferensi</th>
                        </tr>
                        <?php
                        foreach ($normalTopsis as $altCode => $_) {
                            echo "<tr>";
                            echo "<th>$altCode</th>";
                            echo "<td>" . round((float)$jarak[$altCode]['positif'], 5) . "</td>";
                            echo "<td>" . round((float)$jarak[$altCode]['negatif'], 5) . "</td>";
                            echo "<td>" . round((float)$pref[$altCode], 5) . "</td>";
                            echo "</tr>";
                        }
                        ?>
                    </table>
                </div>
            </div>

            <div class="panel panel-primary">
                <div class="panel-heading"><strong>Perangkingan</strong></div>
                <div class="panel-body oxa">
                    <table class="table table-bordered table-striped table-hover">
                        <tr>
                            <th></th>
                            <th>Total</th>
                            <th>Rank</th>
                        </tr>
                        <?php
                        global $ALTERNATIF; // mapping dari DB (kode -> nama smartphone)
                        $sorted = $pref;
                        arsort($sorted);
                        $rankNo = 1;
                        foreach ($sorted as $key => $value) {
                            $namaTampil = isset($ALTERNATIF[$key]) ? $ALTERNATIF[$key] : $key;
                            echo "<tr>";
                            echo "<th>" . h($key) . " - " . h($namaTampil) . "</th>";
                            echo "<td class='text-primary'>" . round((float)$value, 3) . "</td>";
                            echo "<td class='text-primary'>" . $rankNo . "</td>";
                            echo "</tr>";
                            $rankNo++;
                        }
                        ?>
                    </table>
                    <div class="form-group">
                        <a class="btn btn-default" target="_blank" href="cetak.php?m=hitung&profil=<?= h(get('profil')) ?>">
                            <span class="glyphicon glyphicon-print"></span> Cetak
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>

<?php } // endif validasi 
?>