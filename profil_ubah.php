<?php
$ID = esc_field(get('ID'));
if (!$ID) {
    print_msg('Parameter ID tidak valid.');
    redirect_js('index.php?m=profil');
    exit;
}

$row = $db->get_row("SELECT * FROM tb_profil WHERE kode_unik_profil='$ID' LIMIT 1");
if (!$row) {
    print_msg('Data profil tidak ditemukan.');
    redirect_js('index.php?m=profil');
    exit;
}

function sel_prodi($current, $code, $label)
{
    $cur = trim((string)$current);
    return ($cur === $code || strcasecmp($cur, $label) === 0) ? 'selected' : '';
}
function sel_equal($current, $value)
{
    $cur = trim((string)$current);
    return (strcasecmp($cur, (string)$value) === 0) ? 'selected' : '';
}
function budget_num_to_label($num)
{
    switch (trim((string)$num)) {
        case '5':
            return '1.000.000 - 1.499.999';
        case '4':
            return '1.500.000 - 1.999.999';
        case '3':
            return '2.000.000 - 2.499.999';
        case '2':
            return '2.500.000 - 2.999.999';
        case '1':
            return '3.000.000 - 3.499.999';
        default:
            return '';
    }
}
function sel_budget($current, $label)
{
    $cur = trim((string)$current);
    $lab = trim((string)$label);
    return (strcasecmp($cur, $lab) === 0 || strcasecmp(budget_num_to_label($cur), $lab) === 0) ? 'selected' : '';
}

// state saat ini
$cur_smartphone = isset($row->smartphone) ? $row->smartphone : '';
$cur_budget     = isset($row->pilihan_ke_1) ? (string)$row->pilihan_ke_1 : '';

// data smartphone per klasifikasi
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

function prodi_label($v)
{
    switch (trim((string)$v)) {
        case 'SI':
            return 'Sistem Informasi';
        case 'INF':
            return 'Informatika';
        case 'MTK':
            return 'Matematika';
        default:
            return $v;
    }
}
?>
<div class="page-header">
    <h1>Ubah Profil</h1>
</div>
<div class="row">
    <div class="col-sm-6">
        <?php if ($_POST) include 'aksi.php'; ?>
        <form method="post">
            <div class="form-group">
                <label>Kode Unik Profil <span class="text-danger">*</span></label>
                <input class="form-control" type="text" name="kode_unik_profil" value="<?= htmlspecialchars($row->kode_unik_profil, ENT_QUOTES, 'UTF-8') ?>" required />
                <input type="hidden" name="old_kode_unik_profil" value="<?= htmlspecialchars($row->kode_unik_profil, ENT_QUOTES, 'UTF-8') ?>" />
            </div>

            <div class="form-group">
                <label>Program Studi <span class="text-danger">*</span></label>
                <select class="form-control" name="program_studi" required>
                    <option value="INF" <?= sel_prodi($row->program_studi, 'INF', 'Informatika') ?>>Informatika</option>
                    <option value="SI" <?= sel_prodi($row->program_studi, 'SI',  'Sistem Informasi') ?>>Sistem Informasi</option>
                    <option value="MTK" <?= sel_prodi($row->program_studi, 'MTK', 'Matematika') ?>>Matematika</option>
                </select>
            </div>

            <div class="form-group">
                <label>Angkatan <span class="text-danger">*</span></label>
                <select class="form-control" name="angkatan" required>
                    <option value="">- Pilih Angkatan -</option>
                    <option value="2021" <?= sel_equal($row->angkatan, '2021') ?>>2021</option>
                    <option value="2022" <?= sel_equal($row->angkatan, '2022') ?>>2022</option>
                    <option value="2023" <?= sel_equal($row->angkatan, '2023') ?>>2023</option>
                    <option value="2024" <?= sel_equal($row->angkatan, '2024') ?>>2024</option>
                </select>
            </div>

            <div class="form-group">
                <label>Nama Lengkap <span class="text-danger">*</span></label>
                <input class="form-control" type="text" name="nama_lengkap" value="<?= htmlspecialchars($row->nama_lengkap, ENT_QUOTES, 'UTF-8') ?>" required />
            </div>

            <!-- Pilihan ke-1 (Budget) -->
            <div class="form-group">
                <label>Pilihan ke-1 (Budget)</label>
                <select class="form-control" name="pilihan_ke_1" id="budget">
                    <option value="">- Pilih Budget -</option>
                    <option value="1.000.000 - 1.499.999" <?= sel_budget($cur_budget, '1.000.000 - 1.499.999') ?>>1.000.000 - 1.499.999 (5)</option>
                    <option value="1.500.000 - 1.999.999" <?= sel_budget($cur_budget, '1.500.000 - 1.999.999') ?>>1.500.000 - 1.999.999 (4)</option>
                    <option value="2.000.000 - 2.499.999" <?= sel_budget($cur_budget, '2.000.000 - 2.499.999') ?>>2.000.000 - 2.499.999 (3)</option>
                    <option value="2.500.000 - 2.999.999" <?= sel_budget($cur_budget, '2.500.000 - 2.999.999') ?>>2.500.000 - 2.999.999 (2)</option>
                    <option value="3.000.000 - 3.499.999" <?= sel_budget($cur_budget, '3.000.000 - 3.499.999') ?>>3.000.000 - 3.499.999 (1)</option>
                </select>
            </div>

            <!-- Pilihan ke-2 s/d ke-5: dropdown tetap -->
            <div class="form-group">
                <label>Pilihan ke-2</label>
                <select class="form-control" name="pilihan_ke_2" id="pilihan_ke_2">
                    <option value="">- Pilih -</option>
                    <?php
                    $opts = ['Prosesor', 'RAM', 'ROM', 'Kamera'];
                    $cur2 = trim((string)($row->pilihan_ke_2 ?? ''));
                    foreach ($opts as $o) {
                        $sel = (strcasecmp($cur2, $o) === 0) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($o, ENT_QUOTES, 'UTF-8') . "\" $sel>$o</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label>Pilihan ke-3</label>
                <select class="form-control" name="pilihan_ke_3" id="pilihan_ke_3">
                    <option value="">- Pilih -</option>
                    <?php
                    $cur3 = trim((string)($row->pilihan_ke_3 ?? ''));
                    foreach ($opts as $o) {
                        $sel = (strcasecmp($cur3, $o) === 0) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($o, ENT_QUOTES, 'UTF-8') . "\" $sel>$o</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label>Pilihan ke-4</label>
                <select class="form-control" name="pilihan_ke_4" id="pilihan_ke_4">
                    <option value="">- Pilih -</option>
                    <?php
                    $cur4 = trim((string)($row->pilihan_ke_4 ?? ''));
                    foreach ($opts as $o) {
                        $sel = (strcasecmp($cur4, $o) === 0) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($o, ENT_QUOTES, 'UTF-8') . "\" $sel>$o</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label>Pilihan ke-5</label>
                <select class="form-control" name="pilihan_ke_5" id="pilihan_ke_5">
                    <option value="">- Pilih -</option>
                    <?php
                    $cur5 = trim((string)($row->pilihan_ke_5 ?? ''));
                    foreach ($opts as $o) {
                        $sel = (strcasecmp($cur5, $o) === 0) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($o, ENT_QUOTES, 'UTF-8') . "\" $sel>$o</option>";
                    }
                    ?>
                </select>
            </div>

            <!-- Smartphone -->
            <div class="form-group">
                <label>Smartphone</label>
                <select class="form-control" name="smartphone" id="smartphone" data-current="<?= htmlspecialchars($cur_smartphone, ENT_QUOTES, 'UTF-8') ?>">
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