<?php
include_once 'includes/functions.php';
include_once 'includes/db.php';

// Ambil parameter mentah (bisa null), lalu siapkan versi untuk HTML & SQL
$PROFIL_raw  = (string) get('profil');
$PROFIL_sql  = esc_field($PROFIL_raw);                               // untuk query
$PROFIL_html = htmlspecialchars($PROFIL_raw, ENT_QUOTES, 'UTF-8');   // untuk atribut/link HTML

$q_raw  = (string) get('q');
$q_sql  = esc_field($q_raw);                                         // untuk query
$q_html = htmlspecialchars($q_raw, ENT_QUOTES, 'UTF-8');             // untuk input value

$mod_raw  = (string) get('m');
$mod_html = htmlspecialchars($mod_raw, ENT_QUOTES, 'UTF-8');

// Ambil daftar profil untuk dropdown (hindari warning jika null)
$profils = $db->get_results("SELECT * FROM tb_profil ORDER BY kode_unik_profil") ?: array();
?>
<div class="page-header">
    <h1>Kriteria</h1>
    <form class="form-inline" action="" method="get">
        <input type="hidden" name="m" value="<?= $mod_html ?>">
        <div class="form-group">
            <select class="form-control" name="profil">
                <?php foreach ($profils as $p) {
                    $val = htmlspecialchars($p->kode_unik_profil, ENT_QUOTES, 'UTF-8');
                    $sel = ($p->kode_unik_profil == $PROFIL_raw) ? 'selected' : '';
                ?>
                    <option value="<?= $val ?>" <?= $sel ?>>
                        <?= $val ?>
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
        <form class="form-inline">
            <input type="hidden" name="m" value="kriteria" />
            <input type="hidden" name="profil" value="<?= $PROFIL_html ?>" />
            <div class="form-group">
                <input class="form-control" type="search" placeholder="Pencarian. . ." name="q" value="<?= $q_html ?>" />
            </div>
            <div class="form-group">
                <button class="btn btn-success"><span class="glyphicon glyphicon-refresh"></span> Refresh</button>
            </div>
            <div class="form-group">
                <a class="btn btn-primary" href="?m=kriteria_tambah&profil=<?= $PROFIL_html ?>">
                    <span class="glyphicon glyphicon-plus"></span> Tambah
                </a>
            </div>
            <div class="form-group">
                <a class="btn btn-default" target="_blank" href="cetak.php?m=kriteria&profil=<?= $PROFIL_html ?>">
                    <span class="glyphicon glyphicon-print"></span> Cetak
                </a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover table-striped">
            <thead>
                <tr>
                    <!-- Tanpa underscore & tanpa kolom Bobot -->
                    <th>Kode Unik Kriteria</th>
                    <th>Kode Unik Profil</th>
                    <th>Nama Kriteria</th>
                    <th>Atribut</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Tetap ambil bobot di SELECT (boleh), tapi tidak ditampilkan
                $sql = "
                    SELECT kode_unik_kriteria, kode_unik_profil, nama_kriteria, bobot, atribut
                    FROM tb_kriteria
                    WHERE nama_kriteria LIKE '%$q_sql%'
                      AND kode_unik_profil = '$PROFIL_sql'
                    ORDER BY kode_unik_kriteria
                ";
                $rows = $db->get_results($sql) ?: array();

                foreach ($rows as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row->kode_unik_kriteria, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->kode_unik_profil, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->nama_kriteria, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->atribut, ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <a class="btn btn-xs btn-warning" href="?m=kriteria_ubah&ID=<?= urlencode($row->kode_unik_kriteria) ?>&profil=<?= $PROFIL_html ?>">
                                <span class="glyphicon glyphicon-edit"></span>
                            </a>
                            <a class="btn btn-xs btn-danger" href="aksi.php?act=kriteria_hapus&ID=<?= urlencode($row->kode_unik_kriteria) ?>&profil=<?= $PROFIL_html ?>" onclick="return confirm('Hapus data?')">
                                <span class="glyphicon glyphicon-trash"></span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!count($rows)): ?>
                    <tr>
                        <td colspan="5" class="text-center">Data tidak ditemukan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>