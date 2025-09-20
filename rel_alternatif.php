<div class="page-header">
    <h1>Nilai Bobot Alternatif</h1>

    <?php
    // helper aman untuk mencegah serangan XSS (Cross Site Scripting)
    if (!function_exists('h')) {
        function h($v)
        {
            return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        }
    }
    ?>

    <!-- Form untuk memilih profil -->
    <form class="form-inline" action="" method="get">
        <?php
        // Ambil daftar profil dari database
        $profils = $db->get_results("SELECT * FROM tb_profil ORDER BY kode_unik_profil");
        ?>
        <input type="hidden" name="m" value="<?= h(get('m')) ?>"> <!-- Menyimpan parameter m dalam form -->
        <div class="form-group">
            <select class="form-control" name="profil">
                <!-- Looping untuk menampilkan semua profil yang tersedia -->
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

<div class="panel panel-default">
    <div class="panel-heading">
        <!-- Form untuk pencarian berdasarkan nama alternatif -->
        <form class="form-inline">
            <input type="hidden" name="m" value="rel_alternatif" />
            <input type="hidden" name="profil" value="<?= h(get('profil')) ?>" />
            <div class="form-group">
                <input class="form-control" type="text" name="q" value="<?= h(get('q')) ?>" placeholder="Pencarian" />
            </div>
            <div class="form-group">
                <button class="btn btn-success"><span class="glyphicon glyphicon-refresh"></span> Refresh</button>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <!-- Tabel untuk menampilkan data bobot alternatif -->
        <table class="table table-bordered table-hover table-striped">
            <thead>
                <tr>
                    <th>Kode Unik Alternatif</th>
                    <th>Nama Smartphone Alternatif</th>
                    <?php
                    // Ambil daftar kriteria untuk profil aktif
                    $PROFIL = esc_field(get('profil')); // Mengambil profil yang dipilih
                    $kriterias = [];
                    if ($PROFIL) {
                        $kriterias = $db->get_results("
                            SELECT kode_unik_kriteria, nama_kriteria
                            FROM tb_kriteria
                            WHERE kode_unik_profil = '$PROFIL'
                            ORDER BY kode_unik_kriteria
                        ");
                    }
                    // Menampilkan kolom kriteria di tabel
                    foreach ($kriterias as $k) {
                        echo '<th>' . h($k->kode_unik_kriteria) . '</th>';
                    }
                    ?>
                    <th style="width:90px;">Aksi</th> <!-- Kolom untuk aksi (ubah) -->
                </tr>
            </thead>
            <tbody>
                <?php
                if (!$PROFIL) {
                    // Jika profil belum dipilih, tampilkan pesan
                    echo "<tr><td colspan='" . (2 + count($kriterias) + 1) . "'>Profil belum dipilih!</td></tr>";
                } else {
                    $q = esc_field(get('q')); // Mendapatkan parameter pencarian

                    // Cek apakah kolom 'nama_smartphone_alternatif' ada di tabel
                    $cekNama = $db->get_results("SHOW COLUMNS FROM tb_alternatif LIKE 'nama_smartphone_alternatif'");
                    $colNama = ($cekNama && count($cekNama) > 0) ? 'nama_smartphone_alternatif' : 'nama_alternatif';

                    // Ambil daftar alternatif untuk profil yang dipilih
                    $alts = $db->get_results("
                        SELECT kode_unik_alternatif, $colNama AS nama_alternatif
                        FROM tb_alternatif
                        WHERE kode_unik_profil = '$PROFIL'
                          AND $colNama LIKE '%$q%'
                        ORDER BY kode_unik_alternatif
                    ");

                    // Ambil nilai relasi antara alternatif dan kriteria
                    $rels = $db->get_results("
                        SELECT kode_unik_alternatif, kode_unik_kriteria, nilai
                        FROM tb_rel_alternatif
                        WHERE kode_unik_profil = '$PROFIL'
                    ");
                    $M = []; // Matriks relasi alternatif dan kriteria
                    if ($rels) {
                        foreach ($rels as $r) {
                            $M[$r->kode_unik_alternatif][$r->kode_unik_kriteria] = $r->nilai; // Menyusun matriks
                        }
                    }

                    if ($alts) {
                        // Menampilkan data alternatif dan nilai bobot kriteria
                        foreach ($alts as $a) {
                            echo '<tr>';
                            echo '<td>' . h($a->kode_unik_alternatif) . '</td>';
                            echo '<td>' . h($a->nama_alternatif) . '</td>';
                            foreach ($kriterias as $k) {
                                // Menampilkan nilai bobot untuk setiap kriteria
                                $val = isset($M[$a->kode_unik_alternatif][$k->kode_unik_kriteria])
                                    ? $M[$a->kode_unik_alternatif][$k->kode_unik_kriteria] : 0;
                                echo '<td>' . h($val) . '</td>';
                            }
                            // Menampilkan tombol untuk mengubah data alternatif
                            echo '<td>
                                    <a class="btn btn-xs btn-warning"
                                       href="?m=rel_alternatif_ubah&ID=' . urlencode($a->kode_unik_alternatif) . '&profil=' . urlencode((string)get('profil')) . '">
                                       <span class="glyphicon glyphicon-edit"></span> Ubah
                                    </a>
                                  </td>';
                            echo '</tr>';
                        }
                    } else {
                        // Jika tidak ada alternatif untuk profil yang dipilih
                        echo "<tr><td colspan='" . (2 + count($kriterias) + 1) . "'>Belum ada alternatif untuk profil ini.</td></tr>";
                    }
                }
                ?>
            </tbody>
        </table>
    </div>
</div>