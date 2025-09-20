<div class="page-header">
    <h1>Tambah Alternatif</h1>
    <small>Profil <?= htmlspecialchars((string) get('profil'), ENT_QUOTES, 'UTF-8') ?></small>
</div>
<div class="row">
    <div class="col-sm-6">
        <?php if ($_POST) include 'aksi.php'; ?>

        <?php
        // Helper aman untuk htmlspecialchars yang tahan null
        if (!function_exists('h')) {
            function h($val)
            {
                return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
            }
        }

        // Prefill dari POST atau fallback dari GET
        $prefill_kode_profil = set_value('kode_unik_profil');
        if ($prefill_kode_profil === '' || $prefill_kode_profil === null) {
            $prefill_kode_profil = get('profil');
        }

        $prefill_kode_alt = set_value('kode_unik_alternatif');

        // Ambil nama dari key baru/lama agar kompatibel
        $prefill_nama = set_value('nama_smartphone_alternatif');
        if ($prefill_nama === '' || $prefill_nama === null) {
            $prefill_nama = set_value('nama_alternatif');
        }

        $prefill_os = set_value('sistem_operasi');
        ?>

        <form method="post" id="formAlternatif">
            <!-- routing untuk aksi.php (umum dipakai) -->
            <input type="hidden" name="act" value="alternatif_tambah" />

            <!-- mirror untuk kompatibilitas nama field (jaga-jaga aksi.php mengecek variasi nama) -->
            <input type="hidden" name="profil" value="<?= h($prefill_kode_profil) ?>" />
            <input type="hidden" name="kode_profil" value="<?= h($prefill_kode_profil) ?>" />
            <input type="hidden" name="nama_alternatif" id="nama_alternatif_hidden" value="<?= h($prefill_nama) ?>" />

            <!-- Kode Profil (relasi) -->
            <div class="form-group">
                <label for="kode_unik_profil">Kode Profil <span class="text-danger">*</span></label>
                <input
                    class="form-control"
                    type="text"
                    name="kode_unik_profil"
                    id="kode_unik_profil"
                    value="<?= h($prefill_kode_profil) ?>"
                    placeholder="Isi kode profil (mis. MTK-23-SIL)"
                    required />
            </div>

            <!-- Kode Unik Alternatif -->
            <div class="form-group">
                <label for="kode_unik_alternatif">Kode Unik Alternatif <span class="text-danger">*</span></label>
                <input
                    class="form-control"
                    type="text"
                    name="kode_unik_alternatif"
                    id="kode_unik_alternatif"
                    value="<?= h($prefill_kode_alt) ?>"
                    placeholder="Isi kode unik alternatif (mis. A1 / ALT001)"
                    required />
                <!-- mirror kemungkinan nama lain yang dicek di aksi.php -->
                <input type="hidden" name="kode" id="kode_hidden" value="<?= h($prefill_kode_alt) ?>" />
                <input type="hidden" name="kode_alternatif" id="kode_alternatif_hidden" value="<?= h($prefill_kode_alt) ?>" />
            </div>

            <!-- Nama Smartphone Alternatif -->
            <div class="form-group">
                <label for="nama_smartphone_alternatif">Nama Smartphone Alternatif <span class="text-danger">*</span></label>
                <input
                    class="form-control"
                    type="text"
                    name="nama_smartphone_alternatif"
                    id="nama_smartphone_alternatif"
                    value="<?= h($prefill_nama) ?>"
                    placeholder="Isi nama smartphone alternatif (mis. Infinix Note 50 Pro)"
                    required />
            </div>

            <!-- Sistem Operasi -->
            <div class="form-group">
                <label for="sistem_operasi">Sistem Operasi</label>
                <textarea
                    class="form-control"
                    name="sistem_operasi"
                    id="sistem_operasi"
                    placeholder="Contoh: Android 14, iOS 17, dll."><?= h($prefill_os) ?></textarea>
            </div>

            <div class="form-group">
                <button class="btn btn-primary" type="submit">
                    <span class="glyphicon glyphicon-save"></span> Simpan
                </button>
                <a class="btn btn-danger" href="?m=alternatif&profil=<?= urlencode((string) get('profil')) ?>">
                    <span class="glyphicon glyphicon-arrow-left"></span> Kembali
                </a>
            </div>
        </form>

        <script>
            (function() {
                var f = document.getElementById('formAlternatif');
                if (!f) return;

                f.addEventListener('submit', function() {
                    // sinkron mirror fields sebelum submit
                    var kodeAlt = document.getElementById('kode_unik_alternatif')?.value || '';
                    var namaAlt = document.getElementById('nama_smartphone_alternatif')?.value || '';
                    var kdProfil = document.getElementById('kode_unik_profil')?.value || '';

                    var setVal = function(id, val) {
                        var el = document.getElementById(id);
                        if (el) el.value = val;
                    };

                    setVal('kode_hidden', kodeAlt);
                    setVal('kode_alternatif_hidden', kodeAlt);
                    setVal('nama_alternatif_hidden', namaAlt);

                    // pastikan hidden profil mirror juga terisi
                    var inputs = f.querySelectorAll('input[name="profil"], input[name="kode_profil"]');
                    inputs.forEach(function(inp) {
                        inp.value = kdProfil;
                    });
                });
            })();
        </script>
    </div>
</div>