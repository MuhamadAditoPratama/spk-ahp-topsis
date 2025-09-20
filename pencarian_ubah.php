<?php
// Pastikan file fungsi dan database dipanggil dengan path yang benar
require_once __DIR__ . '/includes/functions.php'; // Memanggil file fungsi untuk akses database dan helper

/* Fallback kalau build_back_query() belum ditambahkan di functions.php */
if (!function_exists('build_back_query')) {
    function build_back_query()
    {
        $profil = isset($_GET['profil']) ? $_GET['profil'] : '';  // Ganti periode menjadi profil
        $q       = isset($_GET['q']) ? $_GET['q'] : '';
        $sort    = isset($_GET['sort']) ? $_GET['sort'] : '';
        $parts = [];
        if ($profil !== '') $parts[] = 'profil=' . urlencode($profil);  // Ganti periode menjadi profil
        if ($q !== '')       $parts[] = 'q=' . urlencode($q);
        if ($sort !== '')    $parts[] = 'sort=' . urlencode($sort);
        return $parts ? '&' . implode('&', $parts) : ''; // Mengembalikan string query
    }
}

// ambil param & state balik (toleran id/ID)
$id      = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['ID']) ? (int)$_GET['ID'] : 0); // Mengambil ID dari URL
$profil = get('profil') ?? '';  // Ganti periode menjadi profil
$q       = get('q') ?? ''; // Pencarian
$sort    = get('sort') ?? ''; // Urutan pengurutan

// validasi id
if ($id <= 0) {
    redirect_js('index.php?m=pencarian' . build_back_query()); // Jika ID tidak valid, redirect ke halaman pencarian
    exit;
}

// ambil data lama - SESUAIKAN KOLOM DB + ALIAS agar kompatibel dengan kode lama
$row = $db->get_row("
    SELECT 
        Nomor AS id,
        Merek_tipe AS merek_tipe,
        Harga AS harga,
        Prosesor AS prosesor,
        Kualitas_Prosesor AS kualitas_prosesor,
        Ram AS ram,
        Rom AS rom,
        Kamera_Utama AS kamera
    FROM tb_smartphone 
    WHERE Nomor = '$id'
    LIMIT 1
"); // Mengambil data smartphone berdasarkan ID

if (!$row) {
    print_msg('Data tidak ditemukan.'); // Menampilkan pesan jika data tidak ditemukan
    redirect_js('index.php?m=pencarian' . build_back_query()); // Redirect kembali ke halaman pencarian
    exit;
}

// helper aman output untuk mencegah XSS
if (!function_exists('h')) {
    function h($s)
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); // Melakukan HTML encoding untuk keamanan
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Ubah Data Smartphone</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        .smartphone-form {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, .1)
        }

        .form-group {
            margin-bottom: 15px
        }

        .form-group label {
            display: block;
            font-weight: 700;
            margin-bottom: 5px
        }

        .form-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box
        }

        .submit-btn {
            background: #2196F3;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px
        }

        .submit-btn:hover {
            background: #1E88E5
        }

        .btn-link {
            display: inline-block;
            padding: 10px 16px;
            border: 1px solid #ccc;
            border-radius: 4px;
            text-decoration: none
        }
    </style>
</head>

<body>

    <h2 style="text-align:center">Ubah Data Smartphone</h2>

    <!-- Form untuk mengubah data smartphone -->
    <form action="aksi.php?m=pencarian_ubah&act=update<?= build_back_query() ?>"
        method="POST" class="smartphone-form">

        <!-- id untuk update -->
        <input type="hidden" name="id" value="<?= (int)$row->id ?>">

        <!-- bawa balik state (kalau nanti mau dibaca dari POST juga) -->
        <input type="hidden" name="profil" value="<?= h($profil) ?>"> <!-- Ganti periode menjadi profil -->
        <input type="hidden" name="q" value="<?= h($q) ?>">
        <input type="hidden" name="sort" value="<?= h($sort) ?>">

        <!-- Input untuk Merek dan Tipe Smartphone -->
        <div class="form-group">
            <label for="merek_tipe">Merek & Tipe:</label>
            <input type="text" name="merek_tipe" id="merek_tipe" required value="<?= h($row->merek_tipe) ?>">
        </div>

        <!-- Input untuk Harga Smartphone -->
        <div class="form-group">
            <label for="harga">Harga:</label>
            <input type="number" name="harga" id="harga" required min="0" step="1" inputmode="numeric" value="<?= h($row->harga) ?>">
        </div>

        <!-- Input untuk Prosesor Smartphone -->
        <div class="form-group">
            <label for="prosesor">Prosesor:</label>
            <input type="text" name="prosesor" id="prosesor" required value="<?= h($row->prosesor) ?>">
        </div>

        <!-- Input untuk Kualitas Prosesor (skor) -->
        <div class="form-group">
            <label for="kualitas_prosesor">Kualitas Prosesor (skor):</label>
            <input type="number" name="kualitas_prosesor" id="kualitas_prosesor" required min="0" step="1" inputmode="numeric" value="<?= h($row->kualitas_prosesor) ?>">
        </div>

        <!-- Input untuk RAM Smartphone -->
        <div class="form-group">
            <label for="ram">RAM:</label>
            <input type="text" name="ram" id="ram" required value="<?= h($row->ram) ?>">
        </div>

        <!-- Input untuk ROM Smartphone -->
        <div class="form-group">
            <label for="rom">ROM:</label>
            <input type="text" name="rom" id="rom" required value="<?= h($row->rom) ?>">
        </div>

        <!-- Input untuk Kamera Utama Smartphone -->
        <div class="form-group">
            <label for="kamera">Kamera:</label>
            <input type="text" name="kamera" id="kamera" required value="<?= h($row->kamera) ?>">
        </div>

        <!-- Tombol untuk menyimpan perubahan -->
        <div class="form-group">
            <button type="submit" class="submit-btn">Simpan Perubahan</button>
            <!-- Tombol untuk membatalkan dan kembali ke halaman pencarian -->
            <a class="btn-link" href="index.php?m=pencarian<?= build_back_query() ?>" style="margin-left:8px">Batal</a>
        </div>
    </form>

</body>

</html>