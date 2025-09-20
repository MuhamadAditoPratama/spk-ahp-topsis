<?php
// Koneksi ke database
include('koneksi.php'); // Memanggil file koneksi.php untuk menghubungkan ke database

// Ambil ID dari URL
$id = $_GET['ID']; // Mengambil ID yang akan dihapus dari parameter URL

// Pastikan ID valid dan ada dalam database
if (isset($id) && !empty($id)) {
    // Query untuk menghapus data berdasarkan ID
    $query = "DELETE FROM tb_smartphone WHERE id = '$id'"; // Menyiapkan query SQL untuk menghapus data berdasarkan ID

    if (mysqli_query($db, $query)) {
        // Jika query berhasil, redirect ke halaman pencarian.php setelah berhasil menghapus
        header("Location: pencarian.php"); // Arahkan kembali ke halaman pencarian
    } else {
        // Jika terjadi kesalahan dalam eksekusi query
        echo "Error: Gagal menghapus data. " . mysqli_error($db); // Menampilkan pesan error jika penghapusan gagal
    }
} else {
    // Jika ID tidak valid atau kosong
    echo "ID tidak valid."; // Menampilkan pesan jika ID tidak ditemukan atau tidak valid
}
