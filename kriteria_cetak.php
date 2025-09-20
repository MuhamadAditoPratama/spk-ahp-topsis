<?php
// Gunakan fungsi & koneksi dari cetak.php (sudah include functions & db)

// Sanitasi parameter profil
$profil_raw  = (string) get('profil');
$profil_sql  = esc_field($profil_raw);                               // untuk query
$profil_html = htmlspecialchars($profil_raw, ENT_QUOTES, 'UTF-8');   // untuk tampil

// Ambil data kriteria TANPA kolom bobot
$rows = $db->get_results("
    SELECT kode_unik_kriteria, nama_kriteria, atribut
    FROM tb_kriteria
    WHERE kode_unik_profil = '$profil_sql'
    ORDER BY kode_unik_kriteria
") ?: [];

// Helper output aman
function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
?>

<h1>Laporan Data Kriteria</h1>
<small>Profil: <strong><?= $profil_html ?></strong></small>

<table style="text-align:center;">
    <thead>
        <tr>
            <th>Kode Kriteria</th>
            <th>Nama Kriteria</th>
            <th>Atribut</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($rows): ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= h($row->kode_unik_kriteria) ?></td>
                    <td><?= h($row->nama_kriteria) ?></td>
                    <td><?= h($row->atribut) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="3">Data tidak ditemukan.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>