<div class="page-header">
    <h1>Alternatif</h1>

    <?php
    // Helper aman untuk htmlspecialchars (hindari deprecated saat value null)
    if (!function_exists('h')) {
        function h($v)
        {
            return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        }
    }
    ?>

    <form class="form-inline" action="" method="get">
        <?php
        // Ambil daftar profil
        $profils = $db->get_results("SELECT * FROM tb_profil ORDER BY kode_unik_profil");
        ?>
        <input type="hidden" name="m" value="<?= h(get('m')) ?>">
        <div class="form-group">
            <select class="form-control" name="profil">
                <?php foreach ($profils as $profil) { ?>
                    <option
                        value="<?= h($profil->kode_unik_profil) ?>"
                        <?= $profil->kode_unik_profil == get('profil') ? 'selected' : '' ?>><?= h($profil->kode_unik_profil) ?></option>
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
        <form class="form-inline">
            <input type="hidden" name="m" value="alternatif" />
            <input type="hidden" name="profil" value="<?= h(get('profil')) ?>" />
            <div class="form-group">
                <input class="form-control" type="search" placeholder="Pencarian. . ." name="q" value="<?= h(get('q')) ?>" />
            </div>
            <div class="form-group">
                <button class="btn btn-success" type="submit">
                    <span class="glyphicon glyphicon-refresh"></span> Refresh
                </button>
            </div>
            <div class="form-group">
                <a class="btn btn-primary" href="?m=alternatif_tambah&profil=<?= urlencode((string)get('profil')) ?>">
                    <span class="glyphicon glyphicon-plus"></span> Tambah
                </a>
            </div>
            <div class="form-group">
                <a class="btn btn-default" target="_blank" href="cetak.php?m=alternatif&profil=<?= urlencode((string)get('profil')) ?>">
                    <span class="glyphicon glyphicon-print"></span> Cetak
                </a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover table-striped">
            <thead>
                <tr>
                    <th>Kode Unik Alternatif</th>
                    <th>Kode Unik Profil</th>
                    <th>Nama Smartphone Alternatif</th>
                    <th>Sistem Operasi</th>
                    <th style="width:110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $q      = esc_field(get('q'));
                $PROFIL = esc_field(get('profil'));

                if (!$PROFIL) {
                    echo "<tr><td colspan='5'>Profil belum dipilih!</td></tr>";
                } else {
                    // Tentukan kolom nama yang tersedia (lama/baru) agar kompatibel
                    $cekNama = $db->get_results("SHOW COLUMNS FROM tb_alternatif LIKE 'nama_smartphone_alternatif'");
                    $colNama = ($cekNama && count($cekNama) > 0) ? 'nama_smartphone_alternatif' : 'nama_alternatif';

                    $sql = "
                        SELECT
                            kode_unik_alternatif,
                            kode_unik_profil,
                            $colNama AS nama_alternatif,
                            sistem_operasi
                        FROM tb_alternatif
                        WHERE $colNama LIKE '%$q%'
                          AND kode_unik_profil = '$PROFIL'
                        ORDER BY kode_unik_alternatif
                    ";
                    $rows = $db->get_results($sql);

                    if ($rows) {
                        foreach ($rows as $row) { ?>
                            <tr>
                                <td><?= h($row->kode_unik_alternatif) ?></td>
                                <td><?= h($row->kode_unik_profil) ?></td>
                                <td><?= h($row->nama_alternatif) ?></td>
                                <td><?= h($row->sistem_operasi) ?></td>
                                <td>
                                    <a class="btn btn-xs btn-warning"
                                        href="?m=alternatif_ubah&ID=<?= urlencode($row->kode_unik_alternatif) ?>&profil=<?= urlencode((string)get('profil')) ?>">
                                        <span class="glyphicon glyphicon-edit"></span>
                                    </a>
                                    <a class="btn btn-xs btn-danger"
                                        href="aksi.php?act=alternatif_hapus&ID=<?= urlencode($row->kode_unik_alternatif) ?>&profil=<?= urlencode((string)get('profil')) ?>"
                                        onclick="return confirm('Hapus data?');">
                                        <span class="glyphicon glyphicon-trash"></span>
                                    </a>
                                </td>
                            </tr>
                <?php   }
                    } else {
                        echo "<tr><td colspan='5'>Belum ada data alternatif untuk profil ini.</td></tr>";
                    }
                }
                ?>
            </tbody>
        </table>
    </div>
</div>