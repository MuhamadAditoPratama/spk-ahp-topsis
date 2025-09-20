<?php
// Password_ubah_action.php
session_start();
require_once 'includes/functions.php'; // harus memunculkan $db (class DB Anda)

header('Content-Type: application/json');

// Wajib login
if (empty($_SESSION['login'])) {
    echo json_encode(['ok' => false, 'msg' => 'Session login tidak ditemukan. Silakan login ulang.']);
    exit;
}

$pass1 = trim($_POST['pass1'] ?? '');
$pass2 = trim($_POST['pass2'] ?? '');
$pass3 = trim($_POST['pass3'] ?? '');

if ($pass1 === '' || $pass2 === '' || $pass3 === '') {
    echo json_encode(['ok' => false, 'msg' => 'Field bertanda * tidak boleh kosong!']);
    exit;
}
if ($pass2 !== $pass3) {
    echo json_encode(['ok' => false, 'msg' => 'Password baru dan konfirmasi tidak sama.']);
    exit;
}
if (strlen($pass2) < 6) {
    echo json_encode(['ok' => false, 'msg' => 'Password baru minimal 6 karakter.']);
    exit;
}

$user = $db->escape_string($_SESSION['login']);
$row  = $db->get_row("SELECT id, user, pass FROM tb_user WHERE user='$user'");
if (!$row) {
    echo json_encode(['ok' => false, 'msg' => 'User tidak ditemukan.']);
    exit;
}

// Verifikasi password lama (dukung transisi plaintext lama)
if (!(password_verify($pass1, $row->pass) || $row->pass === $pass1)) {
    echo json_encode(['ok' => false, 'msg' => 'Password lama salah.']);
    exit;
}

// Hash baru dan update berdasarkan id
$newHash = password_hash($pass2, PASSWORD_DEFAULT);
$id      = $_SESSION['user_id'] ?? $row->id;
$sql     = "UPDATE tb_user SET pass='" . $db->escape_string($newHash) . "' WHERE id='" . intval($id) . "' LIMIT 1";
$db->query($sql);

// Opsional debug (hapus di produksi)
// error_log('[PASS][UPDATE] sql='.$db->last_query.'; affected='.$db->affected_rows().'; err='.$db->last_error);

if ($db->affected_rows() > 0) {
    echo json_encode(['ok' => true, 'msg' => 'Password berhasil diubah.']);
} else {
    echo json_encode(['ok' => false, 'msg' => 'Password tidak diubah. Pastikan session/username valid.']);
}
