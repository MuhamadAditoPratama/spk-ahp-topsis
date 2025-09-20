<?php
// Ambil data berdasarkan PK + profil (hindari tabrakan antar profil)
$ID     = esc_field(get('ID'));
$PROFIL = esc_field(get('profil'));

$row = $db->get_row("
    SELECT *
    FROM tb_alternatif
    WHERE kode_unik_alternatif = '$ID'
      AND kode_unik_profil = '$PROFIL'
");

if (!$row) {
    print_msg('Data alternatif tidak ditemukan untuk profil ini.');
    return;
}

// Helper aman (hindari deprecated htmlspecialchars null)
if (!function_exists('h')) {
    function h($v)
    {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
}

// Ambil nama saat ini (kompatibel kolom lama/baru)
$nama_now = isset($row->nama_smartphone_alternatif) && $row->nama_smartphone_alternatif !== ''
    ? $row->nama_smartphone_alternatif
    : (isset($row->nama_alternatif) ? $row->nama_alternatif : '');
?>
<div class="page-header">
    <h1>Ubah Alternatif</h1>
    <small>Profil <?= h($PROFIL) ?></small>
</div>

<div class="row">
    <div class="col-sm-6">
        <?php if ($_POST) include 'aksi.php'; ?>

        <form method="post"
            id="formAltUbah"
            action="?m=alternatif_ubah&ID=<?= urlencode($ID) ?>&profil=<?= urlencode($PROFIL) ?>">

            <!-- penanda aksi (fallback jika aksi.php pakai $act) -->
            <input type="hidden" name="act" value="alternatif_ubah" />

            <!-- simpan PK lama untuk WHERE saat update -->
            <input type="hidden" name="old_kode_unik_profil" value="<?= h($row->kode_unik_profil) ?>">
            <input type="hidden" name="old_kode_unik_alternatif" value="<?= h($row->kode_unik_alternatif) ?>">

            <!-- Kode Profil (boleh diedit) -->
            <div class="form-group">
                <label for="kode_unik_profil">Kode Profil <span class="text-danger">*</span></label>
                <input class="form-control" type="text" name="kode_unik_profil" id="kode_unik_profil"
                    value="<?= h($row->kode_unik_profil) ?>" required />
            </div>

            <!-- Kode Unik Alternatif (PK) – boleh diedit -->
            <div class="form-group">
                <label for="kode_unik_alternatif">Kode Unik Alternatif <span class="text-danger">*</span></label>
                <input class="form-control" type="text" name="kode_unik_alternatif" id="kode_unik_alternatif"
                    value="<?= h($row->kode_unik_alternatif) ?>" required />
            </div>

            <!-- Nama (label baru, mirror agar kompatibel dengan aksi.php lama) -->
            <div class="form-group">
                <label for="nama_smartphone_alternatif">Nama Smartphone Alternatif <span class="text-danger">*</span></label>
                <input class="form-control" type="text" name="nama_smartphone_alternatif" id="nama_smartphone_alternatif"
                    value="<?= h($nama_now) ?>" required />
                <input type="hidden" name="nama_alternatif" id="nama_alternatif_hidden" value="<?= h($nama_now) ?>">
            </div>

            <!-- Sistem Operasi -->
            <div class="form-group">
                <label for="sistem_operasi">Sistem Operasi</label>
                <textarea class="form-control" name="sistem_operasi" id="sistem_operasi"><?= h($row->sistem_operasi) ?></textarea>
            </div>

            <div class="page-header">
                <button class="btn btn-primary" type="submit">
                    <span class="glyphicon glyphicon-save"></span> Simpan
                </button>
                <a class="btn btn-danger" href="?m=alternatif&profil=<?= h($PROFIL) ?>">
                    <span class="glyphicon glyphicon-arrow-left"></span> Kembali
                </a>
            </div>
        </form>

        <script>
            (function() {
                var src = document.getElementById('nama_smartphone_alternatif');
                var dst = document.getElementById('nama_alternatif_hidden');
                if (src && dst) src.addEventListener('input', function() {
                    dst.value = this.value;
                });
            })();
        </script>
    </div>
</div>