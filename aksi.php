<?php
require_once 'includes/functions.php';
session_start();

$act = isset($_GET['act']) ? $_GET['act'] : '';
$mod = isset($_GET['m']) ? $_GET['m'] : '';

// Helper normalisasi budget
if (!function_exists('normalize_budget')) {
    function normalize_budget($input)
    {
        $ranges = [
            ['label' => '1.000.000 - 1.499.999', 'min' => 1000000, 'max' => 1499999],
            ['label' => '1.500.000 - 1.999.999', 'min' => 1500000, 'max' => 1999999],
            ['label' => '2.000.000 - 2.499.999', 'min' => 2000000, 'max' => 2499999],
            ['label' => '2.500.000 - 2.999.999', 'min' => 2500000, 'max' => 2999999],
            ['label' => '3.000.000 - 3.499.999', 'min' => 3000000, 'max' => 3499999],
        ];
        $v = trim((string)$input);
        if ($v === '') return '';
        foreach ($ranges as $r) if ($v === $r['label']) return $r['label'];
        if (preg_match('/^\s*([\d\.]+)\s*-\s*([\d\.]+)\s*$/', $v, $m)) {
            $lo = (int)str_replace('.', '', $m[1]);
            $hi = (int)str_replace('.', '', $m[2]);
            foreach ($ranges as $r) if ($lo === $r['min'] && $hi === $r['max']) return $r['label'];
        }
        if (preg_match('/^\d[\d\.]*$/', $v)) {
            $num = (int)str_replace('.', '', $v);
            foreach ($ranges as $r) if ($num >= $r['min'] && $num <= $r['max']) return $r['label'];
        }
        return '';
    }
}

// Profil aktif
$PROFIL = get('profil');
if (!$PROFIL || $PROFIL === 'default_value') {
    $PROFIL = esc_field($_POST['kode_unik_profil'] ?? $_POST['profil'] ?? $_POST['kode_profil'] ?? '');
}

// ==================== LOGIN ====================
if ($act == 'login') {
    $user = esc_field($_POST['user']);
    $pass = esc_field($_POST['pass']);
    $row = $db->get_row("SELECT * FROM tb_user WHERE user='$user'");
    if ($row) {
        $ok = !empty($row->pass) && (password_verify($pass, $row->pass) || $row->pass === $pass);
        if ($ok) {
            $_SESSION['login']   = $row->user;
            $_SESSION['user_id'] = $row->id ?? null;
            $_SESSION['level']   = isset($row->level) ? strtolower((string)$row->level) : 'user';
            redirect_js("index.php");
        } else {
            print_msg("Salah kombinasi username dan password.");
        }
    } else {
        print_msg("Salah kombinasi username dan password.");
    }
}

// ==================== UBAH PASSWORD ====================
elseif ($mod == 'password') {
    if (empty($_SESSION['login'])) {
        $msg = 'Session login tidak ditemukan.';
        return;
    }
    $pass1 = trim($_POST['pass1'] ?? '');
    $pass2 = trim($_POST['pass2'] ?? '');
    $pass3 = trim($_POST['pass3'] ?? '');
    $loginUser = $db->escape_string($_SESSION['login']);
    $row = $db->get_row("SELECT id, user, pass FROM tb_user WHERE user='$loginUser'");
    if (!$row) {
        $msg = 'User tidak ditemukan.';
        return;
    }
    if ($pass1 === '' || $pass2 === '' || $pass3 === '') {
        $msg = 'Field bertanda * tidak boleh kosong!';
        return;
    }
    if (!password_verify($pass1, $row->pass) && $row->pass !== $pass1) {
        $msg = 'Password lama salah.';
        return;
    }
    if ($pass2 !== $pass3) {
        $msg = 'Password baru dan konfirmasi password baru tidak sama.';
        return;
    }
    if (strlen($pass2) < 6) {
        $msg = 'Password baru minimal 6 karakter.';
        return;
    }
    $pass_hash = password_hash($pass2, PASSWORD_DEFAULT);
    $id = $_SESSION['user_id'] ?? $row->id;
    $db->query("UPDATE tb_user SET pass='{$db->escape_string($pass_hash)}' WHERE id='" . intval($id) . "' LIMIT 1");
    $msg = ($db->affected_rows() > 0) ? 'Password berhasil diubah.' : 'Password tidak diubah. Cek password lama/sesi.';
}

// ==================== LOGOUT ====================
elseif ($act == 'logout') {
    unset($_SESSION['login']);
    session_destroy();
    header("location:login.php");
}

// ==================== SMARTPHONE (Pencarian) ====================
elseif ($mod == 'pencarian_tambah' && $act == 'simpan') {
    $merek_tipe = esc_field($_POST['merek_tipe']);
    $harga = esc_field($_POST['harga']);
    $prosesor = esc_field($_POST['prosesor']);
    $kualitas_prosesor = esc_field($_POST['kualitas_prosesor']);
    $ram = esc_field($_POST['ram']);
    $rom = esc_field($_POST['rom']);
    $kamera = esc_field($_POST['kamera']);
    if ($merek_tipe == '' || $harga == '' || $prosesor == '' || $kualitas_prosesor == '' || $ram == '' || $rom == '' || $kamera == '') {
        print_msg("Semua field harus diisi.");
    } else {
        $ok = $db->query("INSERT INTO tb_smartphone (Merek_tipe, Harga, Prosesor, Kualitas_Prosesor, Ram, Rom, Kamera_Utama)
                          VALUES ('$merek_tipe', '$harga', '$prosesor', '$kualitas_prosesor', '$ram', '$rom', '$kamera')");
        if ($ok) {
            print_msg("Data berhasil disimpan.", 'success');
            header("Location: index.php?m=pencarian&profil=$PROFIL");
            exit();
        } else {
            print_msg("Terjadi kesalahan dalam penyimpanan data.");
        }
    }
} elseif ($mod == 'pencarian_ubah' && $act == 'update') {
    $id = esc_field($_POST['id']);
    $merek_tipe = esc_field($_POST['merek_tipe']);
    $harga = esc_field($_POST['harga']);
    $prosesor = esc_field($_POST['prosesor']);
    $kualitas_prosesor = esc_field($_POST['kualitas_prosesor']);
    $ram = esc_field($_POST['ram']);
    $rom = esc_field($_POST['rom']);
    $kamera = esc_field($_POST['kamera']);
    if ($merek_tipe == '' || $harga == '' || $prosesor == '' || $kualitas_prosesor == '' || $ram == '' || $rom == '' || $kamera == '') {
        print_msg("Semua field harus diisi!");
    } else {
        $exists = $db->get_var("SELECT 1 FROM tb_smartphone WHERE Nomor='$id' LIMIT 1");
        if (!$exists) {
            print_msg("Data tidak ditemukan.");
        } else {
            $db->query("UPDATE tb_smartphone SET 
                            Merek_tipe='$merek_tipe', Harga='$harga', Prosesor='$prosesor',
                            Kualitas_Prosesor='$kualitas_prosesor', Ram='$ram', Rom='$rom', Kamera_Utama='$kamera'
                        WHERE Nomor='$id'");
            print_msg("Data berhasil diubah.", 'success');
            header("Location: index.php?m=pencarian&profil=$PROFIL");
            exit();
        }
    }
} elseif ($act == 'hapus') {
    $id = esc_field(get('id'));
    $db->query("DELETE FROM tb_smartphone WHERE Nomor='$id'");
    if ($db->affected_rows() > 0) {
        print_msg("Data berhasil dihapus.", 'success');
        header("Location: index.php?m=pencarian&profil=$PROFIL");
        exit();
    } else {
        print_msg("Terjadi kesalahan dalam penghapusan data.");
    }
}

// ==================== ALTERNATIF ====================
elseif ($mod == 'alternatif_tambah') {
    $kode_unik_alternatif = esc_field($_POST['kode_unik_alternatif'] ?? $_POST['kode_alternatif'] ?? $_POST['kode'] ?? '');
    $nama_input = $_POST['nama_smartphone_alternatif'] ?? $_POST['nama_alternatif'] ?? $_POST['nama'] ?? '';
    $nama = esc_field($nama_input);
    $sistem_operasi = esc_field($_POST['sistem_operasi'] ?? '');
    if ($kode_unik_alternatif == '' || $nama == '' || $PROFIL == '') {
        print_msg("Field yang bertanda * tidak boleh kosong!");
    } elseif ($db->get_results("SELECT 1 FROM tb_alternatif WHERE kode_unik_alternatif='$kode_unik_alternatif' AND kode_unik_profil='$PROFIL'")) {
        print_msg("Kode sudah ada!");
    } else {
        $has_new = $db->get_results("SHOW COLUMNS FROM tb_alternatif LIKE 'nama_smartphone_alternatif'");
        $col_nama = ($has_new && count($has_new) > 0) ? 'nama_smartphone_alternatif' : 'nama_alternatif';
        $db->query("INSERT INTO tb_alternatif (kode_unik_profil, kode_unik_alternatif, $col_nama, sistem_operasi) 
                    VALUES ('$PROFIL', '$kode_unik_alternatif', '$nama', '$sistem_operasi')");
        $db->query("INSERT INTO tb_rel_alternatif(kode_unik_profil, kode_unik_alternatif, kode_unik_kriteria, nilai) 
                    SELECT '$PROFIL', '$kode_unik_alternatif', kode_unik_kriteria, 0 
                      FROM tb_kriteria WHERE kode_unik_profil = '$PROFIL'");
        redirect_js("index.php?m=alternatif&profil=$PROFIL");
    }
} elseif ($mod == 'alternatif_ubah' || $act == 'alternatif_ubah') {
    $old_profil = esc_field($_POST['old_kode_unik_profil'] ?? get('profil') ?? '');
    $old_alt    = esc_field($_POST['old_kode_unik_alternatif'] ?? get('ID') ?? '');
    $new_profil = esc_field($_POST['kode_unik_profil'] ?? '');
    $new_alt    = esc_field($_POST['kode_unik_alternatif'] ?? '');
    $nama_input = $_POST['nama_smartphone_alternatif'] ?? $_POST['nama_alternatif'] ?? $_POST['nama'] ?? '';
    $nama = esc_field($nama_input);
    $sistem_operasi = esc_field($_POST['sistem_operasi'] ?? '');
    if (!$PROFIL || $PROFIL === 'default_value') {
        $PROFIL = $new_profil ?: $old_profil;
    }
    if ($new_profil == '' || $new_alt == '' || $nama == '') {
        print_msg("Field yang bertanda * tidak boleh kosong!");
    } else {
        if ($new_profil !== $old_profil || $new_alt !== $old_alt) {
            $dup = $db->get_var("SELECT 1 FROM tb_alternatif WHERE kode_unik_profil='$new_profil' AND kode_unik_alternatif='$new_alt' LIMIT 1");
            if ($dup) {
                print_msg("Kode unik alternatif sudah ada pada profil tersebut.");
                return;
            }
        }
        $has_new = $db->get_results("SHOW COLUMNS FROM tb_alternatif LIKE 'nama_smartphone_alternatif'");
        $col_nama = ($has_new && count($has_new) > 0) ? 'nama_smartphone_alternatif' : 'nama_alternatif';
        $db->query("
            UPDATE tb_alternatif
               SET kode_unik_profil='$new_profil',
                   kode_unik_alternatif='$new_alt',
                   $col_nama='$nama',
                   sistem_operasi='$sistem_operasi'
             WHERE kode_unik_profil='$old_profil'
               AND kode_unik_alternatif='$old_alt'
             LIMIT 1
        ");
        if ($new_profil !== $old_profil || $new_alt !== $old_alt) {
            $db->query("
                UPDATE tb_rel_alternatif
                   SET kode_unik_profil='$new_profil',
                       kode_unik_alternatif='$new_alt'
                 WHERE kode_unik_profil='$old_profil'
                   AND kode_unik_alternatif='$old_alt'
            ");
        }
        redirect_js("index.php?m=alternatif&profil=$new_profil");
    }
} elseif ($act == 'alternatif_hapus') {
    $id = esc_field(get('ID'));
    $profilH = esc_field(get('profil') ?: $PROFIL);
    if ($id != '' && $profilH != '') {
        $db->query("DELETE FROM tb_rel_alternatif WHERE kode_unik_profil='$profilH' AND kode_unik_alternatif='$id'");
        $db->query("DELETE FROM tb_alternatif WHERE kode_unik_profil='$profilH' AND kode_unik_alternatif='$id' LIMIT 1");
    }
    header("location:index.php?m=alternatif&profil=$profilH");
}

// ==================== KRITERIA ====================
elseif ($mod == 'kriteria_tambah') {
    $kode_unik_kriteria = $_POST['kode_unik_kriteria'];
    $nama = $_POST['nama'];
    $atribut = $_POST['atribut'];
    if ($kode_unik_kriteria == '' || $nama == '' || $atribut == '') {
        print_msg("Field bertanda * tidak boleh kosong!");
    } elseif ($db->get_results("SELECT * FROM tb_kriteria WHERE kode_unik_kriteria='$kode_unik_kriteria' and kode_unik_profil = '$PROFIL'")) {
        print_msg("Kode sudah ada!");
    } else {
        $db->query("INSERT INTO tb_kriteria (kode_unik_profil, kode_unik_kriteria, nama_kriteria, atribut) 
                    VALUES ('$PROFIL', '$kode_unik_kriteria', '$nama', '$atribut')");
        $db->query("INSERT INTO tb_rel_kriteria(kode_unik_profil, ID1, ID2, nilai) 
                    SELECT '$PROFIL', '$kode_unik_kriteria', kode_unik_kriteria, 1 FROM tb_kriteria WHERE kode_unik_profil = '$PROFIL'");
        $db->query("INSERT INTO tb_rel_kriteria(kode_unik_profil, ID1, ID2, nilai) 
                    SELECT '$PROFIL', kode_unik_kriteria, '$kode_unik_kriteria', 1 FROM tb_kriteria WHERE kode_unik_kriteria<>'$kode_unik_kriteria' and kode_unik_profil = '$PROFIL'");
        $db->query("INSERT INTO tb_rel_alternatif(kode_unik_profil, kode_unik_alternatif, kode_unik_kriteria, nilai) 
                    SELECT '$PROFIL', kode_unik_alternatif, '$kode_unik_kriteria', 0 FROM tb_alternatif WHERE kode_unik_profil = '$PROFIL'");
        redirect_js("index.php?m=kriteria&profil=$PROFIL");
    }
} elseif ($mod == 'kriteria_ubah') {
    $kode_unik_kriteria = $_POST['kode_unik_kriteria'];
    $nama = $_POST['nama'];
    $atribut = $_POST['atribut'];
    if ($kode_unik_kriteria == '' || $nama == '' || $atribut == '') {
        print_msg("Field bertanda * tidak boleh kosong!");
    } elseif ($db->get_results("SELECT * FROM tb_kriteria WHERE kode_unik_kriteria='$kode_unik_kriteria' and kode_unik_profil = '$PROFIL' AND kode_unik_kriteria<>'" . get('ID') . "'")) {
        print_msg("Kode sudah ada!");
    } else {
        $db->query("UPDATE tb_kriteria 
                       SET kode_unik_kriteria='$kode_unik_kriteria', nama_kriteria='$nama', atribut='$atribut' 
                     WHERE kode_unik_kriteria='" . get('ID') . "' and kode_unik_profil = '$PROFIL'");
        redirect_js("index.php?m=kriteria&profil=$PROFIL");
    }
} elseif ($act == 'kriteria_hapus') {
    $db->query("DELETE FROM tb_kriteria WHERE kode_unik_kriteria='" . get('ID') . "' and kode_unik_profil = '$PROFIL'");
    $db->query("DELETE FROM tb_rel_kriteria WHERE (ID1='" . get('ID') . "' OR ID2='" . get('ID') . "') and kode_unik_profil = '$PROFIL'");
    $db->query("DELETE FROM tb_rel_alternatif WHERE kode_unik_kriteria='" . get('ID') . "' and kode_unik_profil = '$PROFIL'");
    header("location:index.php?m=kriteria&profil=$PROFIL");
}

// ==================== CRIPS ====================
elseif ($mod == 'crips_tambah') {
    $nilai = $_POST['nilai'];
    $jabatan = $_POST['jabatan'];
    if ($nilai == '' || $jabatan == '') print_msg("Nilai dan nama tidak boleh kosong!");
    else {
        $db->query("INSERT INTO tb_crips (kode_unik_kriteria, nilai, jabatan) VALUES ('$_POST[kode_unik_kriteria]', '$nilai', '$jabatan')");
        redirect_js("index.php?m=crips&kode_unik_kriteria=" . get('kode_unik_kriteria'));
    }
} elseif ($mod == 'crips_ubah') {
    $nilai = $_POST['nilai'];
    $jabatan = $_POST['jabatan'];
    if ($nilai == '' || $jabatan == '') print_msg("Nilai dan nama tidak boleh kosong!");
    else {
        $db->query("UPDATE tb_crips SET nilai='$nilai', jabatan='$jabatan' WHERE kode_crips='" . get('ID') . "'");
        redirect_js("index.php?m=crips&kode_unik_kriteria=" . get('kode_unik_kriteria'));
    }
} elseif ($act == 'crips_hapus') {
    $db->query("DELETE FROM tb_crips WHERE kode_crips='" . get('ID') . "'");
    header("location:index.php?m=crips&kode_unik_kriteria=" . get('kode_unik_kriteria'));
}

// ==================== RELASI ALTERNATIF ====================
elseif ($mod == 'rel_alternatif_ubah') {
    foreach ($_POST as $key => $value) {
        $ID = str_replace('ID-', '', $key);
        $db->query("UPDATE tb_rel_alternatif SET nilai='$value' WHERE ID='$ID' and kode_unik_profil = '$PROFIL'");
    }
    redirect_js("index.php?m=rel_alternatif&profil=$PROFIL");
}

// ==================== RELASI KRITERIA ====================
elseif ($mod == 'rel_kriteria') {
    $ID1 = esc_field($_POST['ID1'] ?? '');
    $ID2 = esc_field($_POST['ID2'] ?? '');
    $nilaiRaw = $_POST['nilai'] ?? '';
    $nilai = is_numeric($nilaiRaw) ? abs((float)$nilaiRaw) : 1.0;

    if ($ID1 === '' || $ID2 === '') {
        print_msg("Silakan pilih kedua kriteria.");
    } elseif ($ID1 == $ID2 && $nilai != 1.0) {
        print_msg("Kriteria yang sama harus bernilai 1.");
    } else {
        if (strcmp($ID1, $ID2) > 0) {
            $tmp = $ID1;
            $ID1 = $ID2;
            $ID2 = $tmp;
            $nilai = ($nilai != 0.0) ? (1.0 / $nilai) : 1.0;
        }

        $exists = $db->get_var("SELECT 1 FROM tb_rel_kriteria WHERE kode_unik_profil='$PROFIL' AND ID1='$ID1' AND ID2='$ID2' LIMIT 1");
        if ($exists) $db->query("UPDATE tb_rel_kriteria SET nilai=$nilai WHERE kode_unik_profil='$PROFIL' AND ID1='$ID1' AND ID2='$ID2'");
        else $db->query("INSERT INTO tb_rel_kriteria (kode_unik_profil, ID1, ID2, nilai) VALUES ('$PROFIL', '$ID1', '$ID2', $nilai)");

        $revVal = ($nilai != 0.0) ? (1.0 / $nilai) : 1.0;
        $exists2 = $db->get_var("SELECT 1 FROM tb_rel_kriteria WHERE kode_unik_profil='$PROFIL' AND ID1='$ID2' AND ID2='$ID1' LIMIT 1");
        if ($exists2) $db->query("UPDATE tb_rel_kriteria SET nilai=$revVal WHERE kode_unik_profil='$PROFIL' AND ID1='$ID2' AND ID2='$ID1'");
        else $db->query("INSERT INTO tb_rel_kriteria (kode_unik_profil, ID1, ID2, nilai) VALUES ('$PROFIL', '$ID2', '$ID1', $revVal)");

        print_msg("Nilai kriteria berhasil diubah.", 'success');
    }
}

// ==================== PROFIL ====================
elseif ($mod == 'profil_tambah') {
    $kode_unik_profil = esc_field($_POST['kode_unik_profil']);
    $program_studi    = esc_field($_POST['program_studi']);
    $nama_lengkap     = esc_field($_POST['nama_lengkap']);

    $angkatan_raw = $_POST['angkatan'] ?? '';
    $angkatan_str = trim((string)$angkatan_raw);
    if ($angkatan_str === '') {
        $angkatan_sql = "NULL";
    } else {
        if (!ctype_digit($angkatan_str)) {
            print_msg("Angkatan harus berupa angka (contoh: 2023).");
            return;
        }
        $angkatan_int = (int)$angkatan_str;
        if ($angkatan_int < 1900 || $angkatan_int > 2099) {
            print_msg("Angkatan di luar rentang wajar (1900–2099).");
            return;
        }
        $angkatan_sql = $angkatan_int;
    }

    $pk1_input = $_POST['pilihan_ke_1'] ?? ($_POST['budget'] ?? '');
    $pk1_label = normalize_budget($pk1_input);
    $pk1_sql   = ($pk1_label !== '') ? "'" . esc_field($pk1_label) . "'" : "NULL";

    $pk2_input = $_POST['pilihan_ke_2'] ?? ($_POST['keterangan'] ?? '');
    $pk2_trim  = trim((string)$pk2_input);
    $pk2_sql   = ($pk2_trim !== '') ? "'" . esc_field($pk2_trim) . "'" : "NULL";

    $pk3_trim = trim((string)($_POST['pilihan_ke_3'] ?? ''));
    $pk4_trim = trim((string)($_POST['pilihan_ke_4'] ?? ''));
    $pk5_trim = trim((string)($_POST['pilihan_ke_5'] ?? ''));
    $pk3_sql  = ($pk3_trim !== '') ? "'" . esc_field($pk3_trim) . "'" : "NULL";
    $pk4_sql  = ($pk4_trim !== '') ? "'" . esc_field($pk4_trim) . "'" : "NULL";
    $pk5_sql  = ($pk5_trim !== '') ? "'" . esc_field($pk5_trim) . "'" : "NULL";

    $smartphone_input = $_POST['smartphone'] ?? '';
    $smartphone_trim  = trim((string)$smartphone_input);
    $smartphone_sql   = ($smartphone_trim !== '') ? "'" . esc_field($smartphone_trim) . "'" : "NULL";

    if ($kode_unik_profil == '' || $program_studi == '' || $nama_lengkap == '') {
        print_msg("Field bertanda * tidak boleh kosong!");
    } elseif ($db->get_results("SELECT 1 FROM tb_profil WHERE kode_unik_profil='$kode_unik_profil'")) {
        print_msg("Kode Profil sudah ada!");
    } else {
        $db->query("INSERT INTO tb_profil 
            (kode_unik_profil, program_studi, angkatan, nama_lengkap, 
             pilihan_ke_1, pilihan_ke_2, pilihan_ke_3, pilihan_ke_4, pilihan_ke_5, smartphone) 
            VALUES 
            ('$kode_unik_profil', '$program_studi', $angkatan_sql, '$nama_lengkap', 
             $pk1_sql, $pk2_sql, $pk3_sql, $pk4_sql, $pk5_sql, $smartphone_sql)");
        redirect_js("index.php?m=profil");
    }
} elseif ($mod == 'profil_ubah') {
    $kode_unik_profil = esc_field($_POST['kode_unik_profil']);
    $program_studi    = esc_field($_POST['program_studi']);
    $nama_lengkap     = esc_field($_POST['nama_lengkap']);
    $old_kode         = esc_field($_POST['old_kode_unik_profil'] ?? get('ID'));
    $angkatan_raw = $_POST['angkatan'] ?? '';
    $angkatan_str = trim((string)$angkatan_raw);
    if ($angkatan_str === '') {
        $angkatan_sql = "NULL";
    } else {
        if (!ctype_digit($angkatan_str)) {
            print_msg("Angkatan harus berupa angka (contoh: 2023).");
            return;
        }
        $angkatan_int = (int)$angkatan_str;
        if ($angkatan_int < 1900 || $angkatan_int > 2099) {
            print_msg("Angkatan di luar rentang wajar (1900–2099).");
            return;
        }
        $angkatan_sql = $angkatan_int;
    }

    $pk1_input = $_POST['pilihan_ke_1'] ?? ($_POST['budget'] ?? '');
    $pk1_label = normalize_budget($pk1_input);
    $pk1_sql   = ($pk1_label !== '') ? "'" . esc_field($pk1_label) . "'" : "NULL";

    $pk2_input = $_POST['pilihan_ke_2'] ?? ($_POST['keterangan'] ?? '');
    $pk2_trim  = trim((string)$pk2_input);
    $pk2_sql   = ($pk2_trim !== '') ? "'" . esc_field($pk2_trim) . "'" : "NULL";

    $pk3_trim = trim((string)($_POST['pilihan_ke_3'] ?? ''));
    $pk4_trim = trim((string)($_POST['pilihan_ke_4'] ?? ''));
    $pk5_trim = trim((string)($_POST['pilihan_ke_5'] ?? ''));
    $pk3_sql  = ($pk3_trim !== '') ? "'" . esc_field($pk3_trim) . "'" : "NULL";
    $pk4_sql  = ($pk4_trim !== '') ? "'" . esc_field($pk4_trim) . "'" : "NULL";
    $pk5_sql  = ($pk5_trim !== '') ? "'" . esc_field($pk5_trim) . "'" : "NULL";

    $smartphone_input = $_POST['smartphone'] ?? '';
    $smartphone_trim  = trim((string)$smartphone_input);
    $smartphone_sql   = ($smartphone_trim !== '') ? "'" . esc_field($smartphone_trim) . "'" : "NULL";

    if ($kode_unik_profil == '' || $program_studi == '' || $nama_lengkap == '') {
        print_msg("Field bertanda * tidak boleh kosong!");
    } elseif ($db->get_results("SELECT 1 FROM tb_profil WHERE kode_unik_profil='$kode_unik_profil' AND kode_unik_profil<>'$old_kode'")) {
        print_msg("Kode Profil sudah ada!");
    } else {
        $db->query("UPDATE tb_profil SET 
                        kode_unik_profil='$kode_unik_profil', 
                        program_studi='$program_studi', 
                        angkatan=$angkatan_sql,
                        nama_lengkap='$nama_lengkap',
                        pilihan_ke_1=$pk1_sql,
                        pilihan_ke_2=$pk2_sql,
                        pilihan_ke_3=$pk3_sql,
                        pilihan_ke_4=$pk4_sql,
                        pilihan_ke_5=$pk5_sql,
                        smartphone=$smartphone_sql
                    WHERE kode_unik_profil='$old_kode' 
                    LIMIT 1");
        redirect_js("index.php?m=profil");
    }
} elseif ($act == 'profil_hapus') {
    $db->query("DELETE FROM tb_profil WHERE kode_unik_profil='" . get('ID') . "'");
    header("location:index.php?m=profil");
}
