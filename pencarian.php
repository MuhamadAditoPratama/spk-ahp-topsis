<?php
include_once('includes/functions.php');
include_once('includes/db.php');

$q = strtolower(trim((string)get('q')));
$profil = get('profil');
$sort = get('sort');

$sql = "SELECT 
            Nomor AS id,
            Merek_tipe AS merek_tipe,
            Harga AS harga,
            Prosesor AS prosesor,
            Kualitas_Prosesor AS kualitas_prosesor,
            Ram AS ram,
            Rom AS rom,
            Kamera_Utama AS kamera
        FROM tb_smartphone";

if ($q !== '') {
    $q_safe = esc_sql($q);
    $sql .= " WHERE (
        LOWER(Merek_tipe) LIKE '%$q_safe%' OR 
        LOWER(Prosesor) LIKE '%$q_safe%' OR 
        LOWER(Ram) LIKE '%$q_safe%' OR 
        LOWER(Rom) LIKE '%$q_safe%' OR 
        LOWER(Kamera_Utama) LIKE '%$q_safe%' OR
        CAST(Kualitas_Prosesor AS CHAR) LIKE '%$q_safe%'
    )";
}

$sql .= ($sort == 'desc')
    ? " ORDER BY LOWER(Merek_tipe) DESC"
    : " ORDER BY LOWER(Merek_tipe) ASC";

$rows = $db->get_results($sql);
?>

<style>
    /* Tabel rapi dan konsisten */
    .table {
        margin-bottom: 0;
    }

    .table thead th,
    .table tbody td {
        vertical-align: middle;
        padding: 10px 12px;
    }

    .table thead th {
        background: #f8f9fa;
        border-bottom: 2px solid #ddd;
    }

    .table-striped>tbody>tr:nth-of-type(odd) {
        background-color: #fbfbfb;
    }

    /* Header kolom */
    th.no-col {
        width: 52px;
        text-align: center;
    }

    th.harga-col {
        min-width: 120px;
        text-align: left;
    }

    /* header Harga rata kiri */
    th.kamera-col {
        text-align: center;
    }

    /* header Kamera Utama rata tengah */
    th.aksi-col {
        width: 200px;
        text-align: center;
    }

    /* Header “Kualitas Prosesor” wrap dua baris, rata tengah */
    th.kualitas-header {
        text-align: center;
        white-space: normal;
        line-height: 1.2;
        min-width: 110px;
        word-break: break-word;
    }

    /* Sel data */
    td.text-center {
        text-align: center;
    }

    td.text-left {
        text-align: left;
    }

    td.kualitas-center {
        text-align: center;
        white-space: nowrap;
    }

    /* Kolom khusus */
    td.harga-cell {
        text-align: left;
    }

    /* isi Harga rata kiri */
    td.kamera-cell {
        text-align: center;
    }

    /* isi Kamera Utama rata tengah */

    /* Tombol aksi horizontal, memanjang natural */
    .td-actions {
        text-align: center;
        white-space: nowrap;
    }

    .td-actions .btn {
        display: inline-block;
        width: auto;
        min-width: 90px;
        margin: 0 6px;
        padding-left: 12px;
        padding-right: 12px;
        vertical-align: middle;
    }

    /* Header form rapi */
    .panel-heading form.form-inline {
        gap: 8px;
        flex-wrap: wrap;
        align-items: center;
    }

    .form-inline .form-group {
        margin-right: 6px;
    }

    .form-inline .form-group:last-child {
        margin-right: 0;
    }
</style>

<div class="panel panel-default">
    <div class="panel-heading">
        <form class="form-inline" method="get">
            <input type="hidden" name="m" value="pencarian" />
            <input type="hidden" name="profil" value="<?= htmlspecialchars($profil) ?>" />

            <div class="form-group" style="flex-grow:1; min-width:260px;">
                <input class="form-control w-100" type="text" name="q" placeholder="Cari merek, RAM, prosesor..." value="<?= htmlspecialchars($q) ?>" />
            </div>

            <div class="form-group">
                <select name="sort" class="form-control">
                    <option value="">Urutkan</option>
                    <option value="asc" <?= get('sort') == 'asc'  ? 'selected' : '' ?>>A - Z</option>
                    <option value="desc" <?= get('sort') == 'desc' ? 'selected' : '' ?>>Z - A</option>
                </select>
            </div>

            <div class="form-group">
                <button class="btn btn-primary" type="submit">
                    <span class="glyphicon glyphicon-search"></span> Cari
                </button>
            </div>

            <div class="form-group">
                <a href="?m=pencarian&profil=<?= urlencode($profil) ?>" class="btn btn-success">
                    <span class="glyphicon glyphicon-refresh"></span> Reset
                </a>
            </div>

            <div class="form-group">
                <a href="?m=pencarian_filter&profil=<?= urlencode($profil) ?>" class="btn btn-default">
                    <span class="glyphicon glyphicon-filter"></span> Filter
                </a>
            </div>

            <div class="form-group">
                <a href="?m=pencarian_tambah" class="btn btn-primary">
                    <span class="glyphicon glyphicon-plus"></span> Tambah
                </a>
            </div>

            <div class="form-group">
                <a href="pencarian_cetak.php?m=pencarian&profil=<?= urlencode($profil) ?>&q=<?= urlencode($q) ?>&sort=<?= urlencode($sort) ?>" class="btn btn-default" target="_blank">
                    <span class="glyphicon glyphicon-print"></span> Cetak
                </a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover table-striped">
            <thead>
                <tr>
                    <th class="no-col">No</th>
                    <th>Merek & Tipe</th>
                    <th class="harga-col">Harga</th> <!-- header rata kiri -->
                    <th>Prosesor</th>
                    <th class="kualitas-header">Kualitas<br>Prosesor</th>
                    <th>RAM</th>
                    <th>ROM</th>
                    <th class="kamera-col">Kamera Utama</th> <!-- header rata tengah -->
                    <th class="aksi-col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 0;
                if ($rows) {
                    foreach ($rows as $row) : $no++; ?>
                        <tr>
                            <td class="text-center"><?= $no ?></td>
                            <td><?= htmlspecialchars($row->merek_tipe) ?></td>
                            <td class="harga-cell">Rp <?= number_format((float)$row->harga, 0, ',', '.') ?></td> <!-- isi rata kiri -->
                            <td><?= htmlspecialchars($row->prosesor) ?></td>
                            <td class="kualitas-center"><?= htmlspecialchars($row->kualitas_prosesor) ?></td>
                            <td><?= htmlspecialchars($row->ram) ?></td>
                            <td><?= htmlspecialchars($row->rom) ?></td>
                            <td class="kamera-cell"><?= htmlspecialchars($row->kamera) ?></td> <!-- isi rata tengah -->
                            <td class="td-actions">
                                <a href="index.php?m=pencarian_ubah&ID=<?= $row->id ?>&profil=<?= urlencode($profil) ?>" class="btn btn-warning btn-sm">
                                    <span class="glyphicon glyphicon-pencil"></span> Edit
                                </a>
                                <a href="aksi.php?act=hapus&id=<?= $row->id ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?');">
                                    <span class="glyphicon glyphicon-trash"></span> Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endforeach;
                } else { ?>
                    <tr>
                        <td colspan="9" class="text-center">Data tidak ditemukan.</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>