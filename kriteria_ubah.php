<?php
include_once 'includes/functions.php';
include_once 'includes/db.php';

// Ambil & siapkan parameter profil dan ID (aman utk SQL & HTML)
$PROFIL_raw  = (string) get('profil');
$PROFIL_sql  = esc_field($PROFIL_raw);
$PROFIL_html = htmlspecialchars($PROFIL_raw, ENT_QUOTES, 'UTF-8');

$ID_raw  = (string) get('ID');
$ID_sql  = esc_field($ID_raw);
$ID_html = htmlspecialchars($ID_raw, ENT_QUOTES, 'UTF-8');

// Ambil data kriteria sesuai profil & ID lama (PK lama di URL)
$row = $db->get_row("
    SELECT kode_unik_kriteria, kode_unik_profil, nama_kriteria, atribut, bobot
    FROM tb_kriteria
    WHERE kode_unik_kriteria = '$ID_sql'
      AND kode_unik_profil   = '$PROFIL_sql'
    LIMIT 1
");

// Kalau data nggak ketemu, kasih pesan dan stop
if (!$row) {
    print_msg('Data kriteria tidak ditemukan untuk profil ini.');
    echo '<a class="btn btn-default" href="?m=kriteria&profil=' . $PROFIL_html . '">Kembali</a>';
    return;
}

// Repopulate form jika submit gagal (pakai set_value), fallback ke nilai DB
$kode_val   = set_value('kode_unik_kriteria', $row->kode_unik_kriteria);
$nama_val   = set_value('nama', $row->nama_kriteria);
$atrib_val  = set_value('atribut', $row->atribut);

// Siapkan output aman untuk HTML
$kode_html  = htmlspecialchars((string)$kode_val, ENT_QUOTES, 'UTF-8');
$nama_html  = htmlspecialchars((string)$nama_val, ENT_QUOTES, 'UTF-8');
?>
<div class="page-header">
    <h1>Ubah Kriteria</h1>
    <small>Profil <?= $PROFIL_html ?></small>
</div>
<div class="row">
    <div class="col-sm-6">
        <?php if ($_POST) include 'aksi.php'; ?>
        <form method="post">
            <!-- (opsional) pastikan param m tetap ada di URL, form post ke URL yang sama -->
            <div class="form-group">
                <label>Kode <span class="text-danger">*</span></label>
                <!-- NAME disamakan dengan yang dicek di aksi.php -->
                <input class="form-control" type="text" name="kode_unik_kriteria" value="<?= $kode_html ?>" />
                <!-- Kirim juga PK lama sebagai hidden jika nanti aksi.php mau pakai -->
                <input type="hidden" name="old_kode_unik_kriteria" value="<?= $ID_html ?>">
            </div>

            <div class="form-group">
                <label>Nama Kriteria <span class="text-danger">*</span></label>
                <input class="form-control" type="text" name="nama" value="<?= $nama_html ?>" />
            </div>

            <div class="form-group">
                <label>Atribut <span class="text-danger">*</span></label>
                <select class="form-control" name="atribut">
                    <option value=""></option>
                    <!-- get_atribut_option sebaiknya terima nilai RAW (tanpa htmlspecialchars) -->
                    <?= get_atribut_option((string)$atrib_val) ?>
                </select>
            </div>

            <div class="form-group">
                <button class="btn btn-primary">
                    <span class="glyphicon glyphicon-save"></span> Simpan
                </button>
                <a class="btn btn-danger" href="?m=kriteria&profil=<?= $PROFIL_html ?>">
                    <span class="glyphicon glyphicon-arrow-left"></span> Kembali
                </a>
            </div>
        </form>
    </div>
</div>