<div class="page-header">
    <h1>Tambah Profil</h1>
</div>

<div class="row">
    <div class="col-sm-6">
        <?php if ($_POST) include 'aksi.php'; ?>

        <?php
        // Ambil daftar smartphone per klasifikasi
        $__phone_by_class = [1 => [], 2 => [], 3 => [], 4 => [], 5 => []];
        $__rows_phone = $db->get_results("SELECT DISTINCT Merek_tipe, Klasifikasi_Harga FROM tb_smartphone WHERE Klasifikasi_Harga IS NOT NULL ORDER BY Merek_tipe");
        if ($__rows_phone) {
            foreach ($__rows_phone as $__p) {
                $kh = (int)$__p->Klasifikasi_Harga;
                if ($kh >= 1 && $kh <= 5) $__phone_by_class[$kh][] = $__p->Merek_tipe;
            }
            foreach ($__phone_by_class as $__k => $__arr) {
                $__phone_by_class[$__k] = array_values(array_unique($__arr));
            }
        }
        ?>

        <form method="post">
            <div class="form-group">
                <label for="kode_unik_profil">Kode Unik Profil <span class="text-danger">*</span></label>
                <input class="form-control" type="text" name="kode_unik_profil" id="kode_unik_profil" value="<?= set_value('kode_unik_profil') ?>" required />
            </div>

            <div class="form-group">
                <label for="program_studi">Program Studi <span class="text-danger">*</span></label>
                <select class="form-control" name="program_studi" id="program_studi" required>
                    <option value="INF">Informatika</option>
                    <option value="SI">Sistem Informasi</option>
                    <option value="MTK">Matematika</option>
                </select>
            </div>

            <div class="form-group">
                <label for="angkatan">Angkatan <span class="text-danger">*</span></label>
                <select class="form-control" name="angkatan" id="angkatan" required>
                    <option value="">- Pilih Angkatan -</option>
                    <option value="2021" <?= set_value('angkatan') === '2021' ? 'selected' : '' ?>>2021</option>
                    <option value="2022" <?= set_value('angkatan') === '2022' ? 'selected' : '' ?>>2022</option>
                    <option value="2023" <?= set_value('angkatan') === '2023' ? 'selected' : '' ?>>2023</option>
                    <option value="2024" <?= set_value('angkatan') === '2024' ? 'selected' : '' ?>>2024</option>
                </select>
            </div>

            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap <span class="text-danger">*</span></label>
                <input class="form-control" type="text" name="nama_lengkap" id="nama_lengkap" value="<?= set_value('nama_lengkap') ?>" required />
            </div>

            <!-- Pilihan ke-1 (Budget) -->
            <div class="form-group">
                <label for="pilihan_ke_1">Pilihan ke-1 (Budget)</label>
                <select class="form-control" name="pilihan_ke_1" id="budget">
                    <option value="">- Pilih Budget -</option>
                    <option value="1.000.000 - 1.499.999" <?= (set_value('pilihan_ke_1') === '5' || set_value('pilihan_ke_1') === '1.000.000 - 1.499.999') ? 'selected' : '' ?>>1.000.000 - 1.499.999 (5)</option>
                    <option value="1.500.000 - 1.999.999" <?= (set_value('pilihan_ke_1') === '4' || set_value('pilihan_ke_1') === '1.500.000 - 1.999.999') ? 'selected' : '' ?>>1.500.000 - 1.999.999 (4)</option>
                    <option value="2.000.000 - 2.499.999" <?= (set_value('pilihan_ke_1') === '3' || set_value('pilihan_ke_1') === '2.000.000 - 2.499.999') ? 'selected' : '' ?>>2.000.000 - 2.499.999 (3)</option>
                    <option value="2.500.000 - 2.999.999" <?= (set_value('pilihan_ke_1') === '2' || set_value('pilihan_ke_1') === '2.500.000 - 2.999.999') ? 'selected' : '' ?>>2.500.000 - 2.999.999 (2)</option>
                    <option value="3.000.000 - 3.499.999" <?= (set_value('pilihan_ke_1') === '1' || set_value('pilihan_ke_1') === '3.000.000 - 3.499.999') ? 'selected' : '' ?>>3.000.000 - 3.499.999 (1)</option>
                </select>
            </div>

            <!-- Pilihan ke-2 s.d. ke-5: dropdown tetap -->
            <?php
            $opts = ['Prosesor', 'RAM', 'ROM', 'Kamera'];
            for ($i = 2; $i <= 5; $i++):
                $val = set_value("pilihan_ke_$i");
            ?>
                <div class="form-group">
                    <label for="pilihan_ke_<?= $i ?>">Pilihan ke-<?= $i ?></label>
                    <select class="form-control" name="pilihan_ke_<?= $i ?>" id="pilihan_ke_<?= $i ?>">
                        <option value="">- Pilih -</option>
                        <?php foreach ($opts as $opt): ?>
                            <option value="<?= htmlspecialchars($opt, ENT_QUOTES) ?>" <?= ($val === $opt) ? 'selected' : '' ?>><?= htmlspecialchars($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endfor; ?>

            <!-- Smartphone -->
            <div class="form-group">
                <label for="smartphone">Smartphone</label>
                <select class="form-control" name="smartphone" id="smartphone"
                    data-current="<?= htmlspecialchars(set_value('smartphone'), ENT_QUOTES, 'UTF-8') ?>">
                    <option value="">- Pilih Smartphone -</option>
                </select>
            </div>

            <div class="form-group">
                <button class="btn btn-primary"><span class="glyphicon glyphicon-save"></span> Simpan</button>
                <a class="btn btn-danger" href="?m=profil"><span class="glyphicon glyphicon-arrow-left"></span> Kembali</a>
            </div>
        </form>
    </div>
</div>

<script>
    (function() {
        var budgetEl = document.getElementById('budget');
        var phoneEl = document.getElementById('smartphone');

        var budgetMap = {
            '1.000.000 - 1.499.999': 5,
            '1.500.000 - 1.999.999': 4,
            '2.000.000 - 2.499.999': 3,
            '2.500.000 - 2.999.999': 2,
            '3.000.000 - 3.499.999': 1
        };

        var phoneData = <?= json_encode($__phone_by_class, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

        function fillPhones() {
            var label = budgetEl.value;
            var klass = budgetMap[label] || '';
            var current = phoneEl.getAttribute('data-current') || '';

            phoneEl.innerHTML = '';
            var opt0 = document.createElement('option');
            opt0.value = '';
            opt0.textContent = '- Pilih Smartphone -';
            phoneEl.appendChild(opt0);

            if (!klass || !phoneData[klass] || phoneData[klass].length === 0) return;

            phoneData[klass].forEach(function(name) {
                var o = document.createElement('option');
                o.value = name;
                o.textContent = name;
                if (current && current === name) o.selected = true;
                phoneEl.appendChild(o);
            });
        }

        document.addEventListener('DOMContentLoaded', fillPhones);
        budgetEl.addEventListener('change', function() {
            phoneEl.setAttribute('data-current', '');
            fillPhones();
        });
    })();
</script>