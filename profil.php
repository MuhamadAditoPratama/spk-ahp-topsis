<div class="page-header">
    <h1>Profil</h1>
</div>

<div class="panel panel-default">
    <div class="panel-heading">
        <form class="form-inline" style="gap:8px; flex-wrap:wrap; align-items:center;">
            <input type="hidden" name="m" value="profil" />

            <div class="form-group" style="flex-grow:1; min-width:220px;">
                <?php
                $q_raw = (string) get('q');
                $sort  = isset($_GET['sort']) ? (string) $_GET['sort'] : 'asc';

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

                function _budget_num_to_label($num)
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

                function budget_display($val)
                {
                    $v = trim((string)$val);
                    if ($v === '') return '';
                    $label = _budget_num_to_label($v);
                    if ($label === '') $label = $v;
                    if (stripos($label, 'rp') !== false) return $label;
                    if (preg_match('/^\s*([\d\.]+)\s*-\s*([\d\.]+)\s*$/', $label, $m)) {
                        return 'Rp' . $m[1] . ' - Rp' . $m[2];
                    }
                    return $label;
                }
                ?>
                <input class="form-control w-100" type="search" placeholder="Pencarian..." name="q" value="<?= htmlspecialchars($q_raw, ENT_QUOTES, 'UTF-8') ?>" />
            </div>

            <div class="form-group">
                <select class="form-control" name="sort">
                    <option value="asc" <?= strtolower($sort) === 'asc' ? 'selected' : '' ?>>Urut A-Z</option>
                    <option value="desc" <?= strtolower($sort) === 'desc' ? 'selected' : '' ?>>Urut Z-A</option>
                </select>
            </div>

            <div class="form-group">
                <button class="btn btn-success" type="submit">
                    <span class="glyphicon glyphicon-refresh"></span> Refresh
                </button>
            </div>

            <div class="form-group">
                <a class="btn btn-primary" href="?m=profil_tambah">
                    <span class="glyphicon glyphicon-plus"></span> Tambah
                </a>
            </div>

            <div class="form-group">
                <a class="btn btn-default" href="profil_cetak.php?q=<?= urlencode($q_raw) ?>&sort=<?= urlencode($sort) ?>" target="_blank">
                    <span class="glyphicon glyphicon-print"></span> Cetak
                </a>
            </div>
        </form>
    </div>

    <div class="table-responsive mt-3">
        <table class="table table-bordered table-hover table-striped table-sm text-nowrap" style="vertical-align:middle;">
            <thead class="thead-light">
                <tr>
                    <th style="width:40px;">No</th>
                    <th style="min-width:120px;">Kode Unik Profil</th>
                    <th>Program Studi</th>
                    <th style="width:90px;">Angkatan</th>
                    <th>Nama Lengkap</th>
                    <th style="text-align:center; min-width:140px;">Pilihan ke-1 (Budget)</th>
                    <th class="text-center" style="max-width:120px; white-space:nowrap;">Pilihan ke-2</th>
                    <th>Pilihan ke-3</th>
                    <th>Pilihan ke-4</th>
                    <th>Pilihan ke-5</th>
                    <th style="min-width:150px;">Smartphone</th>
                    <th style="width:90px;">Aksi</th>
                </tr>
            </thead>

            <?php
            $q = esc_field($q_raw);
            $sort_sql = strtolower($sort) === 'desc' ? 'DESC' : 'ASC';

            $sql = "
                SELECT 
                    kode_unik_profil,
                    program_studi,
                    angkatan,
                    nama_lengkap,
                    pilihan_ke_1,
                    pilihan_ke_2,
                    pilihan_ke_3,
                    pilihan_ke_4,
                    pilihan_ke_5,
                    smartphone
                FROM tb_profil
                WHERE (
                    kode_unik_profil LIKE '%$q%' OR 
                    program_studi   LIKE '%$q%' OR
                    angkatan        LIKE '%$q%' OR 
                    nama_lengkap    LIKE '%$q%' OR
                    pilihan_ke_1    LIKE '%$q%' OR
                    pilihan_ke_2    LIKE '%$q%' OR
                    pilihan_ke_3    LIKE '%$q%' OR
                    pilihan_ke_4    LIKE '%$q%' OR
                    pilihan_ke_5    LIKE '%$q%' OR
                    smartphone      LIKE '%$q%'
                )
                ORDER BY kode_unik_profil $sort_sql
            ";
            $rows = $db->get_results($sql);
            $no = 1;

            if ($rows):
                foreach ($rows as $row): ?>
                    <tr style="vertical-align: middle;">
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row->kode_unik_profil ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(prodi_label($row->program_studi ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($row->angkatan ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->nama_lengkap ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center"><?= htmlspecialchars(budget_display($row->pilihan_ke_1 ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center" style="white-space: nowrap; max-width:120px;">
                            <?= htmlspecialchars($row->pilihan_ke_2 ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td><?= htmlspecialchars($row->pilihan_ke_3 ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->pilihan_ke_4 ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->pilihan_ke_5 ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row->smartphone ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <a class="btn btn-xs btn-warning" href="?m=profil_ubah&ID=<?= urlencode($row->kode_unik_profil) ?>" title="Ubah Profil">
                                <span class="glyphicon glyphicon-edit"></span>
                            </a>
                            <a class="btn btn-xs btn-danger" href="aksi.php?act=profil_hapus&ID=<?= urlencode($row->kode_unik_profil) ?>" onclick="return confirm('Hapus data?')" title="Hapus Profil">
                                <span class="glyphicon glyphicon-trash"></span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach;
            else: ?>
                <tr>
                    <td colspan="12" class="text-center">Data tidak ditemukan.</td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
</div>