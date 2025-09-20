<?php
// helper aman untuk mencegah serangan XSS (Cross Site Scripting)
if (!function_exists('h')) {
    function h($v)
    {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
}

// Mengambil parameter ID dan profil yang dikirim melalui URL
$ID     = esc_field(get('ID'));      // ID alternatif
$PROFIL = esc_field(get('profil'));  // Profil yang dipilih

// Cek apakah kolom 'nama_smartphone_alternatif' ada, jika ada gunakan nama tersebut
$cekNama = $db->get_results("SHOW COLUMNS FROM tb_alternatif LIKE 'nama_smartphone_alternatif'");
$colNama = ($cekNama && count($cekNama) > 0) ? 'nama_smartphone_alternatif' : 'nama_alternatif';

// Ambil data alternatif yang akan diubah
$rowAlt = $db->get_row("
    SELECT kode_unik_alternatif, kode_unik_profil, $colNama AS nama_alternatif
    FROM tb_alternatif
    WHERE kode_unik_alternatif = '$ID'
      AND kode_unik_profil = '$PROFIL'
    LIMIT 1
");

// Jika data alternatif tidak ditemukan, tampilkan pesan error
if (!$rowAlt) {
    print_msg('Data alternatif tidak ditemukan untuk profil ini.');
    return;
}
?>

<div class="page-header">
    <!-- Judul halaman dan informasi profil -->
    <h1>Ubah Nilai Bobot &raquo; <small><?= h($rowAlt->nama_alternatif) ?></small></h1>
    <small>Profil <?= h($PROFIL) ?></small>
</div>

<div class="row">
    <div class="col-sm-4">
        <!-- Jika ada form POST, panggil aksi.php untuk memprosesnya -->
        <?php if ($_POST) include 'aksi.php'; ?>

        <!-- Form untuk mengubah nilai bobot kriteria untuk alternatif yang dipilih -->
        <form method="post" action="?m=rel_alternatif_ubah&ID=<?= urlencode($ID) ?>&profil=<?= urlencode($PROFIL) ?>">

            <?php
            // Ambil daftar relasi antara alternatif dan kriteria untuk profil ini
            $rows = $db->get_results("
                SELECT ra.ID, k.kode_unik_kriteria, k.nama_kriteria, ra.nilai
                FROM tb_rel_alternatif ra
                INNER JOIN tb_kriteria k
                        ON k.kode_unik_kriteria = ra.kode_unik_kriteria
                       AND k.kode_unik_profil   = ra.kode_unik_profil
                WHERE ra.kode_unik_profil     = '$PROFIL'
                  AND ra.kode_unik_alternatif = '$ID'
                ORDER BY k.kode_unik_kriteria
            ");

            // Jika ada data relasi, tampilkan form untuk setiap kriteria
            if ($rows) {
                foreach ($rows as $r) { ?>
                    <div class="form-group">
                        <label><?= h($r->kode_unik_kriteria . ' - ' . $r->nama_kriteria) ?></label>
                        <!-- Input untuk mengubah nilai bobot kriteria -->
                        <input
                            class="form-control"
                            type="number"
                            min="0" max="10" step="0.01"
                            name="ID-<?= h($r->ID) ?>"
                            value="<?= h($r->nilai) ?>" />
                    </div>
            <?php }
            } else {
                // Jika belum ada kriteria untuk profil ini, tampilkan pesan
                echo '<div class="alert alert-warning">Belum ada kriteria untuk profil ini.</div>';
            }
            ?>

            <!-- Tombol untuk menyimpan perubahan -->
            <button class="btn btn-primary"><span class="glyphicon glyphicon-save"></span> Simpan</button>
            <!-- Tombol untuk kembali ke halaman rel_alternatif -->
            <a class="btn btn-danger" href="?m=rel_alternatif&profil=<?= h($PROFIL) ?>">
                <span class="glyphicon glyphicon-arrow-left"></span> Kembali
            </a>
        </form>
    </div>
</div>