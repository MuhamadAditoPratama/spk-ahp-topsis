<?php
// Siapkan variabel aman untuk HTML (hindari deprecated null → htmlspecialchars)
$profil_html = htmlspecialchars((string) get('profil'), ENT_QUOTES, 'UTF-8');

// Ambil nilai form yang mungkin dikirim ulang (POST) untuk repopulate
// Utamakan 'kode_unik_kriteria', fallback ke 'kode' agar kompatibel dengan kode lama
$kode_val = set_value('kode_unik_kriteria', set_value('kode', ''));
$kode_html = htmlspecialchars((string) $kode_val, ENT_QUOTES, 'UTF-8');

$nama_val = set_value('nama', '');
$nama_html = htmlspecialchars((string) $nama_val, ENT_QUOTES, 'UTF-8');

$atribut_val = set_value('atribut', ''); // biarkan kosong saat pertama kali
?>
<div class="page-header">
    <h1>Tambah Kriteria</h1>
    <small>Profil <?= $profil_html ?></small>
</div>
<div class="row">
    <div class="col-sm-6">
        <?php if ($_POST) include 'aksi.php'; ?>
        <form method="post">
            <div class="form-group">
                <label>Kode <span class="text-danger">*</span></label>
                <!-- name disamakan dengan yang dipakai di aksi.php -->
                <input class="form-control" type="text" name="kode_unik_kriteria" value="<?= $kode_html ?>" />
                <!-- alias hidden untuk kompatibilitas bila ada kode lama baca $_POST['kode'] -->
                <input type="hidden" name="kode" value="<?= $kode_html ?>">
            </div>
            <div class="form-group">
                <label>Nama Kriteria <span class="text-danger">*</span></label>
                <input class="form-control" type="text" name="nama" value="<?= $nama_html ?>" />
            </div>
            <div class="form-group">
                <label>Atribut <span class="text-danger">*</span></label>
                <select class="form-control" name="atribut">
                    <option value=""></option>
                    <?= get_atribut_option((string) $atribut_val) ?>
                </select>
            </div>
            <div class="form-group">
                <button class="btn btn-primary"><span class="glyphicon glyphicon-save"></span> Simpan</button>
                <a class="btn btn-danger" href="?m=kriteria&profil=<?= $profil_html ?>"><span class="glyphicon glyphicon-arrow-left"></span> Kembali</a>
            </div>
        </form>
    </div>
</div>