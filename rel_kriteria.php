<div class="page-header">
    <h1>Nilai Bobot Kriteria</h1>
    <!-- Form untuk memilih profil yang akan ditampilkan -->
    <form class="form-inline" action="" method="get">
        <?php
        // Ambil daftar profil dari database
        $profils = $db->get_results("SELECT kode_unik_profil, program_studi, nama_lengkap FROM tb_profil ORDER BY kode_unik_profil") ?: array();

        // Siapkan nilai profil aktif (aman utk GET/HTML/SQL)
        $PROFIL_raw  = (string) get('profil'); // Mengambil parameter profil dari URL
        $PROFIL_html = htmlspecialchars($PROFIL_raw, ENT_QUOTES, 'UTF-8'); // Menjaga karakter khusus pada profil
        ?>
        <!-- Menyertakan nilai profil aktif dalam form -->
        <input type="hidden" name="m" value="<?= htmlspecialchars((string)get('m'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <select class="form-control" name="profil">
                <?php foreach ($profils as $p):
                    // Menampilkan pilihan profil dengan nama lengkap
                    $val = htmlspecialchars($p->kode_unik_profil, ENT_QUOTES, 'UTF-8');
                    $sel = ($p->kode_unik_profil == $PROFIL_raw) ? 'selected' : ''; // Menandai profil yang aktif
                ?>
                    <option value="<?= $val ?>" <?= $sel ?>>
                        <?= $val ?><?= $p->nama_lengkap ? ' - ' . htmlspecialchars($p->nama_lengkap, ENT_QUOTES, 'UTF-8') : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <button class="btn btn-primary" type="submit"><span class="glyphicon glyphicon-list-alt"></span> Set Profil</button>
        </div>
    </form>
</div>

<?php
// =======================================================
// PROSES SIMPAN: pastikan update benar-benar masuk DB
// =======================================================
if ($_POST) {
    // Jika aksi.php sudah handle normalisasi & upsert, biarkan bekerja.
    // Kalau tidak, lakukan fallback aman di sini tanpa ubah struktur lain.
    $didHandle = false;
    if (file_exists(__DIR__ . '/aksi.php')) {
        include 'aksi.php';
        $didHandle = true;
    }
    if (!$didHandle) {
        // Fallback minimal-invasif
        $PROFIL_sql = esc_field((string)$PROFIL_raw);
        $ID1 = esc_field((string)post('ID1'));
        $ID2 = esc_field((string)post('ID2'));
        $nilai = (float)post('nilai');

        if ($ID1 !== '' && $ID2 !== '' && $PROFIL_sql !== '') {
            // Paksa diagonal jadi 1
            if ($ID1 === $ID2) $nilai = 1.0;

            // Normalisasi penyimpanan: simpan di sisi atas (ID1 < ID2)
            if (strcmp($ID1, $ID2) > 0) {
                // Tukar agar ID1 < ID2, balik nilai jadi resiprokal
                $tmp = $ID1;
                $ID1 = $ID2;
                $ID2 = $tmp;
                $nilai = ($nilai != 0.0) ? (1.0 / $nilai) : 1.0;
            }

            // Upsert ke tb_rel_kriteria untuk profil aktif
            // Hapus duplikat lama (jika ada), lalu insert baru
            $db->query("DELETE FROM tb_rel_kriteria 
                        WHERE kode_unik_profil='$PROFIL_sql' AND ID1='$ID1' AND ID2='$ID2'");
            $db->query("INSERT INTO tb_rel_kriteria (kode_unik_profil, ID1, ID2, nilai)
                        VALUES ('$PROFIL_sql', '$ID1', '$ID2', '$nilai')");
        }
    }
}

// Filter berdasarkan profil aktif
$PROFIL_sql = esc_field($PROFIL_raw);

/* ===========================================================
   Ambil data relasi & daftar kriteria untuk profil aktif
   =========================================================== */

// Ambil relasi berpasangan yang tersimpan (biasanya setengah matriks)
$rows = $db->get_results("
    SELECT k.nama_kriteria, rk.ID1, rk.ID2, rk.nilai
    FROM tb_rel_kriteria rk
    INNER JOIN tb_kriteria k ON k.kode_unik_kriteria = rk.ID1
    WHERE rk.kode_unik_profil = '$PROFIL_sql'
    ORDER BY rk.ID1, rk.ID2
") ?: array(); // Mengambil relasi nilai kriteria

// Ambil seluruh kode kriteria untuk membentuk matriks n×n lengkap
$kriteria_list = $db->get_results("
    SELECT kode_unik_kriteria AS kode
    FROM tb_kriteria
    WHERE kode_unik_profil = '$PROFIL_sql'
    ORDER BY kode_unik_kriteria
") ?: array(); // Mengambil daftar kriteria berdasarkan profil aktif

// Bangun set kode kriteria (urut stabil sesuai query)
$KODES = array();
foreach ($kriteria_list as $kr) {
    $KODES[] = (string)$kr->kode; // Menyusun daftar kode kriteria
}

// Simpan data input sebagai pasangan langsung (ID1, ID2)
$data = array(); // $data[ID1][ID2] = nilai
foreach ($rows as $row) {
    $i = (string)$row->ID1;
    $j = (string)$row->ID2;
    $v = (float)$row->nilai;
    if (!isset($data[$i])) $data[$i] = array();
    $data[$i][$j] = $v; // Menyimpan nilai dalam array $data
}

/* ===========================================================
   Bentuk matriks lengkap: isi diagonal = 1, dan sisi kosong
   diisi resiprokal (1 / nilai lawan) jika tersedia
   =========================================================== */
$matrix = array();         // $matrix[i][j]
$indexMap = array();       // posisi kolom untuk pewarnaan (C1..Cn -> 1..n)
$pos = 1;
foreach ($KODES as $k) {
    $indexMap[$k] = $pos++; // Menyusun indeks untuk pewarnaan
}

foreach ($KODES as $i) {
    if (!isset($matrix[$i])) $matrix[$i] = array();
    foreach ($KODES as $j) {
        if ($i === $j) {
            $matrix[$i][$j] = 1.0; // Isi diagonal dengan nilai 1
        } elseif (isset($data[$i]) && array_key_exists($j, $data[$i])) {
            // nilai yang disimpan langsung (asumsi ID1 < ID2 saat simpan)
            $matrix[$i][$j] = (float)$data[$i][$j];
        } elseif (isset($data[$j]) && array_key_exists($i, $data[$j])) {
            // Isi sisi kebalikan dengan resiprokal
            $rev = (float)$data[$j][$i];
            $matrix[$i][$j] = ($rev != 0.0) ? (1.0 / $rev) : 1.0;
        } else {
            // Jika keduanya belum ada, defaultkan 1 (netral)
            $matrix[$i][$j] = 1.0;
        }
    }
}
?>

<div class="panel panel-default">
    <div class="panel-heading">
        <!-- Form untuk memilih kriteria dan nilai yang akan diubah -->
        <form class="form-inline" action="?m=rel_kriteria&profil=<?= $PROFIL_html ?>" method="post">
            <div class="form-group">
                <select class="form-control" name="ID1">
                    <?= get_kriteria_option(post('ID1')) ?> <!-- Fungsi untuk menampilkan pilihan kriteria -->
                </select>
            </div>
            <div class="form-group">
                <select class="form-control" name="nilai">
                    <?= AHP_get_nilai_option(post('nilai')) ?> <!-- Fungsi untuk menampilkan pilihan nilai -->
                </select>
            </div>
            <div class="form-group">
                <select class="form-control" name="ID2">
                    <?= get_kriteria_option(post('ID2')) ?> <!-- Fungsi untuk menampilkan pilihan kriteria -->
                </select>
            </div>
            <div class="form-group">
                <button class="btn btn-primary"><span class="glyphicon glyphicon-edit"></span> Ubah</button>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <!-- Tabel untuk menampilkan matriks kriteria -->
        <table class="table table-bordered table-hover table-striped">
            <thead>
                <tr>
                    <th>Kode</th>
                    <?php foreach ($KODES as $kode): ?>
                        <th><?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') ?></th> <!-- Menampilkan kode kriteria di header -->
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (count($KODES)): ?>
                    <?php foreach ($KODES as $i): ?>
                        <tr>
                            <th class="nw"><?= htmlspecialchars($i, ENT_QUOTES, 'UTF-8') ?></th>
                            <?php foreach ($KODES as $j):
                                // baca aman dengan fallback numerik
                                $v = isset($matrix[$i][$j]) ? (float)$matrix[$i][$j] : 1.0;
                                // Pewarnaan: diagonal = success, segitiga atas = danger
                                $class = '';
                                if ($i === $j) {
                                    $class = 'success'; // Diagonal diberi kelas success
                                } elseif (($indexMap[$j] ?? 0) > ($indexMap[$i] ?? 0)) {
                                    $class = 'danger'; // Segitiga atas diberi kelas danger
                                }
                                // Format tampilan: 3 desimal tanpa trailing nol
                                $valTampil = ($i === $j) ? '1' : rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');
                            ?>
                                <td class="<?= $class ?>"><?= htmlspecialchars($valTampil, ENT_QUOTES, 'UTF-8') ?></td> <!-- Menampilkan nilai dalam matriks -->
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="100" class="text-center">Data tidak ditemukan / profil belum dipilih.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>