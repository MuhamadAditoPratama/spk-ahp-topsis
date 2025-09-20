<?php
// Menghapus data berdasarkan kode yang dipilih
if (isset($_GET['ID'])) {
    // Mengambil nilai ID dari parameter GET
    $kode = get('ID');

    // Menjalankan query untuk menghapus data dari tabel tb_profil berdasarkan kode yang diberikan
    $db->query("DELETE FROM tb_profil WHERE kode='$kode'");

    // Setelah data berhasil dihapus, mengarahkan kembali ke halaman profil
    header("Location: index.php?m=profil");
}
