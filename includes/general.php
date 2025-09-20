<?php

/**
 * Menampilkan value dari variabel POST atau GET
 * @param string $key nama field atau variabel
 * @param string $default data asli jika null
 * @return string Isi variabel POST atau GET
 */
function set_value($key = null, $default = null)
{
    global $_POST;
    if (isset($_POST[$key]))
        return $_POST[$key];

    if (!is_null(get($key)))
        return get($key);

    return $default;
}

function esc_field($str)
{
    global $db;
    // Hindari deprecation trim(null) di PHP 8.1+
    if ($str === null) {
        $str = '';
    } elseif (is_array($str) || is_object($str)) {
        // Jika ada array/object tak sengaja dikirim, ubah ke string aman
        $str = json_encode($str, JSON_UNESCAPED_UNICODE);
    }
    // Cast ke string agar selalu valid untuk trim()
    $str = (string)$str;
    return $db->escape_string(trim($str));
}

function get_option($option_name)
{
    global $db;
    return $db->get_var("SELECT option_value FROM tb_options WHERE option_name='$option_name'");
}

function update_option($option_name, $option_value)
{
    global $db;
    return $db->query("UPDATE tb_options SET option_value='$option_value' WHERE option_name='$option_name'");
}

function alert($msg)
{
    echo '<script type="text/javascript">alert("' . $msg . '");</script>';
}

function print_msg($msg, $type = 'danger')
{
    echo '<div class="alert alert-' . $type . ' alert-dismissible" role="alert">
  <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>' . $msg . '</div>';
}

function get_client_ip()
{
    $ipaddress = '';
    if (getenv('HTTP_CLIENT_IP'))
        $ipaddress = getenv('HTTP_CLIENT_IP');
    else if (getenv('HTTP_X_FORWARDED_FOR'))
        $ipaddress = getenv('HTTP_X_FORWARDED_FOR');
    else if (getenv('HTTP_X_FORWARDED'))
        $ipaddress = getenv('HTTP_X_FORWARDED');
    else if (getenv('HTTP_FORWARDED_FOR'))
        $ipaddress = getenv('HTTP_FORWARDED_FOR');
    else if (getenv('HTTP_FORWARDED'))
        $ipaddress = getenv('HTTP_FORWARDED');
    else if (getenv('REMOTE_ADDR'))
        $ipaddress = getenv('REMOTE_ADDR');
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

function ses_id()
{
    return session_id();
}

function get_jk_radio($selected)
{
    $a = "";
    $array = array('Laki-laki', 'Perempuan');
    foreach ($array as $arr) {
        if ($arr == $selected)
            $a .= "<label class='radio-inline'>
                  <input type='radio' name='jk' value='$arr' checked> $arr
                </label>";
        else
            $a .= "<label class='radio-inline'>
                  <input type='radio' name='jk' value='$arr'> $arr
                </label>";
    }
    return '<div class="radio">' . $a . '</div>';
}

function print_error($msg)
{
    die('<!DOCTYPE html>
    <html>
        <head>
            <title>Error</title>
            <link href="../assets/css/united-bootstrap.min.css" rel="stylesheet"/>
        </head>
        <body>
            <div class="container" style="margin:20px auto; width:400px">
                <p class="alert alert-warning">' . $msg . ' <a href="javascript:history.back(-1)">Kembali</a></p>
            </div>
        </body>
    </html>');
}

/**
 * Format tanggal Indonesia dari string "YYYY-MM-DD" menjadi "DD NamaBulan YYYY"
 */
function tgl_indo($date)
{
    if (!$date) return '';

    $tanggal = explode('-', $date); // [0]=YYYY, [1]=MM, [2]=DD
    if (count($tanggal) < 3) return $date;

    $array_bulan = array(
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    );

    $tahun = (string)$tanggal[0];
    $bulanNum = (int)$tanggal[1];
    $hari  = (string)$tanggal[2];

    $bulan = isset($array_bulan[$bulanNum]) ? $array_bulan[$bulanNum] : '';

    return trim($hari . ' ' . $bulan . ' ' . $tahun);
}

function terbilang($x)
{
    $abil = array("", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas");
    if ($x < 12)
        return " " . $abil[$x];
    elseif ($x < 20)
        return terbilang($x - 10) . " belas";
    elseif ($x < 100)
        return terbilang(intval($x / 10)) . " puluh" . terbilang($x % 10);
    elseif ($x < 200)
        return " seratus" . terbilang($x - 100);
    elseif ($x < 1000)
        return terbilang(intval($x / 100)) . " ratus" . terbilang($x % 100);
    elseif ($x < 2000)
        return " seribu" . terbilang($x - 1000);
    elseif ($x < 1000000)
        return terbilang(intval($x / 1000)) . " ribu" . terbilang($x % 1000);
    elseif ($x < 1000000000)
        return terbilang(intval($x / 1000000)) . " juta" . terbilang($x % 1000000);
}
