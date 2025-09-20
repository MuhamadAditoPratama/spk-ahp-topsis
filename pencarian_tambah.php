<?php
// Siapkan parameter balik (opsional) supaya tombol Kembali kembali ke list dengan state yang sama
$profil = isset($_GET['profil']) ? $_GET['profil'] : '';  // Ganti periode menjadi profil
$q       = isset($_GET['q']) ? $_GET['q'] : '';  // Parameter pencarian
$sort    = isset($_GET['sort']) ? $_GET['sort'] : '';  // Parameter pengurutan

// Rakitan query balik untuk tombol Kembali
$parts = [];
if ($profil !== '') $parts[] = 'profil=' . urlencode($profil);  // Ganti periode menjadi profil
if ($q !== '')       $parts[] = 'q=' . urlencode($q);  // Menambahkan parameter pencarian
if ($sort !== '')    $parts[] = 'sort=' . urlencode($sort);  // Menambahkan parameter pengurutan
$backQuery = $parts ? '&' . implode('&', $parts) : '';  // Menggabungkan parameter-parameter untuk kembali ke URL sebelumnya
?>

<!-- Form untuk menambah data smartphone baru -->
<form action="aksi.php?m=pencarian_tambah&act=simpan" method="POST" class="smartphone-form">
    <!-- Input untuk Merek dan Tipe Smartphone -->
    <div class="form-group">
        <label for="merek_tipe">Merek & Tipe:</label>
        <input type="text" name="merek_tipe" id="merek_tipe" required>
    </div>

    <!-- Input untuk Harga Smartphone -->
    <div class="form-group">
        <label for="harga">Harga:</label>
        <input type="number" name="harga" id="harga" required>
    </div>

    <!-- Input untuk Prosesor Smartphone -->
    <div class="form-group">
        <label for="prosesor">Prosesor:</label>
        <input type="text" name="prosesor" id="prosesor" required>
    </div>

    <!-- Input untuk Kualitas Prosesor -->
    <div class="form-group">
        <label for="kualitas_prosesor">Kualitas Prosesor:</label>
        <input type="number" name="kualitas_prosesor" id="kualitas_prosesor" required>
    </div>

    <!-- Input untuk RAM Smartphone -->
    <div class="form-group">
        <label for="ram">RAM:</label>
        <input type="text" name="ram" id="ram" required>
    </div>

    <!-- Input untuk ROM Smartphone -->
    <div class="form-group">
        <label for="rom">ROM:</label>
        <input type="text" name="rom" id="rom" required>
    </div>

    <!-- Input untuk Kamera Utama Smartphone -->
    <div class="form-group">
        <label for="kamera">Kamera:</label>
        <input type="text" name="kamera" id="kamera" required>
    </div>

    <!-- Tombol Simpan dan Kembali -->
    <div class="form-group">
        <button type="submit" class="submit-btn">Simpan</button>
        <a class="btn-link" href="index.php?m=pencarian<?= $backQuery ?>" style="margin-left:8px">Kembali</a> <!-- Tombol Kembali dengan state yang sama -->
    </div>
</form>

<!-- Add this CSS to style the form -->
<style>
    .smartphone-form {
        max-width: 600px;
        /* Lebar maksimal form */
        margin: 0 auto;
        /* Center form di halaman */
        padding: 20px;
        /* Padding form */
        background-color: #f9f9f9;
        /* Warna latar belakang form */
        border-radius: 8px;
        /* Sudut tumpul */
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        /* Bayangan untuk memberi efek kedalaman */
    }

    .form-group {
        margin-bottom: 15px;
        /* Spasi antar elemen input */
    }

    .form-group label {
        display: block;
        font-weight: bold;
        /* Membuat label lebih tebal */
        margin-bottom: 5px;
        /* Spasi bawah label */
    }

    .form-group input {
        width: 100%;
        /* Input mengisi lebar container */
        padding: 8px;
        /* Padding input */
        border: 1px solid #ccc;
        /* Border input */
        border-radius: 4px;
        /* Sudut tumpul pada input */
        box-sizing: border-box;
        /* Menghitung padding dan border dalam lebar input */
    }

    .submit-btn {
        background-color: #4CAF50;
        /* Warna tombol simpan */
        color: white;
        padding: 10px 20px;
        /* Padding tombol */
        border: none;
        border-radius: 4px;
        /* Sudut tumpul pada tombol */
        cursor: pointer;
        font-size: 16px;
        /* Ukuran font tombol */
    }

    .submit-btn:hover {
        background-color: #45a049;
        /* Warna tombol saat hover */
    }

    /* Tombol Kembali */
    .btn-link {
        display: inline-block;
        padding: 10px 16px;
        border: 1px solid #ccc;
        border-radius: 4px;
        text-decoration: none;
        /* Menghapus garis bawah */
        color: #333;
        background: #fff;
    }

    .btn-link:hover {
        background: #f0f0f0;
        /* Warna tombol Kembali saat hover */
    }
</style>