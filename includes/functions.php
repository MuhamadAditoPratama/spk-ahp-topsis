<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
session_start();

include 'config.php';
include 'includes/db.php';

// Inisialisasi variabel global untuk mencegah undefined
$msg = null;
$ALTERNATIF = array();
$KRITERIA = array();
// Pastikan kode profil sudah benar
$PROFIL = get('profil') ?: 'default_value';

// Buat koneksi DB, mati jika gagal
$db = new DB($config['server'], $config['username'], $config['password'], $config['database_name']);

include 'includes/general.php';
include 'includes/paging.php';

$mod = get('m');
$act = get('act');

// Fungsi esc_sql() untuk meng-escape string agar aman digunakan dalam query SQL
function esc_sql($str)
{
    global $db;
    return mysqli_real_escape_string($db->conn, (string)$str);
}

// Pastikan fungsi print_msg tidak bentrok
if (!function_exists('print_msg')) {
    function print_msg($message, $type = 'danger')
    {
        global $msg;
        $msg = $message;
    }
}

// Nilai RI untuk AHP
$nRI = array(
    1 => 0,
    2 => 0,
    3 => 0.58,
    4 => 0.9,
    5 => 1.12,
    6 => 1.24,
    7 => 1.32,
    8 => 1.41,
    9 => 1.45,
    10 => 1.49,
    11 => 1.51,
    12 => 1.54,
    13 => 1.56,
    14 => 1.57,
    15 => 1.59
);

// Ambil data alternatif
$rows = $db->get_results("SELECT kode_unik_alternatif, COALESCE(nama_smartphone_alternatif, nama_alternatif) AS nama_alternatif 
                          FROM tb_alternatif 
                          WHERE kode_unik_profil = '{$PROFIL}' 
                          ORDER BY kode_unik_alternatif");
if ($rows) {
    foreach ($rows as $row) {
        $ALTERNATIF[$row->kode_unik_alternatif] = $row->nama_alternatif;
    }
}

// Ambil data kriteria
$rows = $db->get_results("SELECT kode_unik_kriteria AS kode_kriteria, nama_kriteria, atribut, bobot 
                          FROM tb_kriteria 
                          WHERE kode_unik_profil = '{$PROFIL}' 
                          ORDER BY kode_unik_kriteria");
if ($rows) {
    foreach ($rows as $row) {
        $KRITERIA[$row->kode_kriteria] = array(
            'nama_kriteria' => $row->nama_kriteria,
            'atribut' => $row->atribut,
            'bobot' => isset($row->bobot) ? (float)$row->bobot : null
        );
    }
}

function AHP_get_relkriteria()
{
    global $db, $PROFIL;
    $data = array();
    $rows = $db->get_results("SELECT k.nama_kriteria, rk.ID1, rk.ID2, rk.nilai 
        FROM tb_rel_kriteria rk 
        INNER JOIN tb_kriteria k ON k.kode_unik_kriteria = rk.ID1
        WHERE rk.kode_unik_profil = '{$PROFIL}'
        ORDER BY rk.ID1, rk.ID2");
    foreach ($rows as $row) {
        $data[$row->ID1][$row->ID2] = (float)$row->nilai;
    }
    return $data;
}

/**
 * Matriks pairwise alternatif berbasis nilai per alternatif:
 * M[i][j] = nilai_i / nilai_j, diagonal = 1, dan M[j][i] = 1 / M[i][j].
 */
function AHP_get_relalternatif($kriteria = '')
{
    global $db, $PROFIL;

    $rows = $db->get_results("
        SELECT ra.kode_unik_alternatif AS alt, ra.nilai
        FROM tb_rel_alternatif ra
        WHERE ra.kode_unik_kriteria = '" . esc_sql($kriteria) . "'
          AND ra.kode_unik_profil  = '{$PROFIL}'
        ORDER BY ra.kode_unik_alternatif
    ");

    $nilai = array();
    $matriks = array();

    if ($rows) {
        foreach ($rows as $row) {
            $v = is_numeric($row->nilai) ? (float)$row->nilai : 0.0;
            $nilai[$row->alt] = $v;
        }

        $alts = array_keys($nilai);
        foreach ($alts as $i) {
            foreach ($alts as $j) {
                if ($i === $j) {
                    $matriks[$i][$j] = 1.0;
                } else {
                    $vi = ($nilai[$i] == 0.0) ? 0.0000001 : $nilai[$i];
                    $vj = ($nilai[$j] == 0.0) ? 0.0000001 : $nilai[$j];
                    $matriks[$i][$j] = $vi / $vj;
                }
            }
        }
    }
    return $matriks;
}

function get_kriteria_option($selected = 0)
{
    global $KRITERIA;
    $a = "";
    foreach ($KRITERIA as $key => $value) {
        if ((string)$key === (string)$selected)
            $a .= "<option value='$key' selected>{$value['nama_kriteria']}</option>";
        else
            $a .= "<option value='$key'>{$value['nama_kriteria']}</option>";
    }
    return $a;
}

function get_atribut_option($selected = '')
{
    $a = "";
    $atribut = array('benefit' => 'Benefit', 'cost' => 'Cost');
    foreach ($atribut as $key => $value) {
        if ($selected == $key)
            $a .= "<option value='$key' selected>$value</option>";
        else
            $a .= "<option value='$key'>$value</option>";
    }
    return $a;
}

function AHP_get_alternatif_option($selected = '')
{
    global $db, $PROFIL;
    $a = "";
    $rows = $db->get_results("SELECT kode_unik_alternatif, COALESCE(nama_smartphone_alternatif, nama_alternatif) AS nama_alternatif 
                              FROM tb_alternatif 
                              WHERE kode_unik_profil='{$PROFIL}'
                              ORDER BY kode_unik_alternatif");
    foreach ($rows as $row) {
        if ((string)$row->kode_unik_alternatif === (string)$selected)
            $a .= "<option value='{$row->kode_unik_alternatif}' selected>{$row->kode_unik_alternatif} - {$row->nama_alternatif}</option>";
        else
            $a .= "<option value='{$row->kode_unik_alternatif}'>{$row->kode_unik_alternatif} - {$row->nama_alternatif}</option>";
    }
    return $a;
}

function AHP_get_nilai_option($selected = '')
{
    $a = "";
    $nilai = array(
        '1' => 'Keduanya sama pentingnya',
        '2' => 'Mendekati sedikit lebih penting dari',
        '3' => 'Sedikit lebih penting dari',
        '4' => 'Mendekati lebih penting dari',
        '5' => 'Lebih penting dari',
        '6' => 'Mendekati sangat penting dari',
        '7' => 'Sangat penting dari',
        '8' => 'Mendekati mutlak dari',
        '9' => 'Mutlak sangat penting dari',
    );
    foreach ($nilai as $key => $value) {
        if ((string)$selected === (string)$key)
            $a .= "<option value='$key' selected>$key - $value</option>";
        else
            $a .= "<option value='$key'>$key - $value</option>";
    }
    return $a;
}

function AHP_get_total_kolom($matriks = array())
{
    $total = array();
    foreach ($matriks as $key => $value) {
        foreach ($value as $k => $v) {
            $total[$k] = isset($total[$k]) ? ($total[$k] + (float)$v) : (float)$v;
        }
    }
    return $total;
}

function AHP_normalize($matriks = array(), $total = array())
{
    foreach ($matriks as $key => $value) {
        foreach ($value as $k => $v) {
            $den = isset($total[$k]) && $total[$k] != 0.0 ? (float)$total[$k] : 1.0;
            $matriks[$key][$k] = (float)$v / $den;
        }
    }
    return $matriks;
}

function AHP_get_rata($normal)
{
    $rata = array();
    foreach ($normal as $key => $value) {
        $cnt = max(1, count($value));
        $rata[$key] = array_sum($value) / $cnt;
    }
    return $rata;
}

function AHP_mmult($matriks = array(), $rata = array())
{
    $data = array();
    $rata = array_values($rata);
    foreach ($matriks as $key => $value) {
        $no = 0;
        foreach ($value as $k => $v) {
            $data[$key] = isset($data[$key]) ? ($data[$key] + ($v * ($rata[$no] ?? 0.0))) : $v * ($rata[$no] ?? 0.0);
            $no++;
        }
    }
    return $data;
}

function AHP_consistency_measure($matriks, $rata)
{
    $mm = AHP_mmult($matriks, $rata);
    $data = array();
    foreach ($mm as $key => $value) {
        $den = ($rata[$key] ?? 0.0);
        $data[$key] = ($den != 0.0) ? ($value / $den) : 0.0;
    }
    return $data;
}

function AHP_get_eigen_alternatif($kriteria = array())
{
    $data = array();
    foreach ($kriteria as $key => $value) {
        $kode_kriteria = $key;
        $matriks = AHP_get_relalternatif($kode_kriteria);
        if (!$matriks) continue;
        $total  = AHP_get_total_kolom($matriks);
        $normal = AHP_normalize($matriks, $total);
        $rata   = AHP_get_rata($normal);
        $data[$kode_kriteria] = $rata;
    }
    $new = array();
    foreach ($data as $key => $value) {
        foreach ($value as $k => $v) {
            $new[$k][$key] = $v;
        }
    }
    return $new;
}

function AHP_get_rank($array)
{
    $data = $array;
    arsort($data);
    $no = 1;
    $new = array();
    foreach ($data as $key => $value) {
        $new[$key] = $no++;
    }
    return $new;
}

function TOPSIS_get_hasil_analisa()
{
    global $db, $PROFIL;
    $rows = $db->get_results("SELECT a.kode_unik_alternatif, k.kode_unik_kriteria AS kode_kriteria, ra.nilai
        FROM tb_alternatif a 
            INNER JOIN tb_rel_alternatif ra ON ra.kode_unik_alternatif=a.kode_unik_alternatif
            INNER JOIN tb_kriteria k ON k.kode_unik_kriteria=ra.kode_unik_kriteria
        WHERE a.kode_unik_profil = '{$PROFIL}'
        ORDER BY a.kode_unik_alternatif, k.kode_unik_kriteria");
    $data = array();
    foreach ($rows as $row) {
        $data[$row->kode_unik_alternatif][$row->kode_kriteria] = (float)$row->nilai;
    }
    return $data;
}

function TOPSIS_hasil_analisa($echo = true)
{
    global $ALTERNATIF, $KRITERIA;
    $r = "";
    $data = TOPSIS_get_hasil_analisa();

    if (!$echo) return $data;

    if (!$data) return "";

    $r .= "<tr><th></th>";
    foreach ($data[key($data)] as $key => $value) {
        $r .= "<th>" . htmlspecialchars($KRITERIA[$key]['nama_kriteria'] ?? $key, ENT_QUOTES, 'UTF-8') . "</th>";
    }

    foreach ($data as $key => $value) {
        $r .= "<tr>";
        $r .= "<th nowrap>" . htmlspecialchars($ALTERNATIF[$key] ?? $key, ENT_QUOTES, 'UTF-8') . "</th>";
        foreach ($value as $k => $v) {
            $r .= "<td>" . htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') . "</td>";
        }
        $r .= "</tr>";
    }
    $r .= "</tr>";
    return $r;
}

// Kompatibilitas nama fungsi "nomalize"
function TOPSIS_nomalize($array, $max = true)
{
    $data = array();
    $kuadrat = array();

    foreach ($array as $key => $value) {
        foreach ($value as $k => $v) {
            $vv = (float)$v;
            $kuadrat[$k] = isset($kuadrat[$k]) ? ($kuadrat[$k] + ($vv * $vv)) : ($vv * $vv);
        }
    }

    foreach ($array as $key => $value) {
        foreach ($value as $k => $v) {
            $den = sqrt($kuadrat[$k] ?? 0.0);
            if ($den == 0.0) $den = 1.0;
            $data[$key][$k] = (float)$v / $den;
        }
    }
    return $data;
}

function TOPSIS_nomal_terbobot($array, $bobot)
{
    $data = array();
    foreach ($array as $key => $value) {
        foreach ($value as $k => $v) {
            $w = (float)($bobot[$k] ?? 0.0);
            $data[$key][$k] = (float)$v * $w;
        }
    }
    return $data;
}

function TOPSIS_solusi_ideal($array)
{
    global $KRITERIA;
    $data = array();
    $temp = array();

    foreach ($array as $key => $value) {
        foreach ($value as $k => $v) {
            $temp[$k][] = (float)$v;
        }
    }

    foreach ($temp as $key => $value) {
        $max = max($value);
        $min = min($value);
        if (($KRITERIA[$key]['atribut'] ?? 'benefit') == 'benefit') {
            $data['positif'][$key] = $max;
            $data['negatif'][$key] = $min;
        } else {
            $data['positif'][$key] = $min;
            $data['negatif'][$key] = $max;
        }
    }
    return $data;
}

function TOPSIS_jarak_solusi($array, $ideal)
{
    $temp = array();
    foreach ($array as $key => $value) {
        $sumPos = 0.0;
        $sumNeg = 0.0;
        foreach ($value as $k => $v) {
            $vp = (float)$v - (float)($ideal['positif'][$k] ?? 0.0);
            $vn = (float)$v - (float)($ideal['negatif'][$k] ?? 0.0);
            $sumPos += $vp * $vp;
            $sumNeg += $vn * $vn;
        }
        $temp[$key]['positif'] = sqrt($sumPos);
        $temp[$key]['negatif'] = sqrt($sumNeg);
    }
    return $temp;
}

function TOPSIS_preferensi($array)
{
    $temp = array();
    foreach ($array as $key => $value) {
        $dpos = (float)($value['positif'] ?? 0.0);
        $dneg = (float)($value['negatif'] ?? 0.0);
        $den = $dpos + $dneg;
        $temp[$key] = ($den != 0.0) ? ($dneg / $den) : 0.0;
    }
    return $temp;
}

function get_rank($array)
{
    $data = $array;
    arsort($data);
    $no = 1;
    $new = array();
    foreach ($data as $key => $value) {
        $new[$key] = $no++;
    }
    return $new;
}

function get($key)
{
    return isset($_GET[$key]) ? $_GET[$key] : null;
}

function post($key)
{
    return isset($_POST[$key]) ? $_POST[$key] : null;
}

function isActive($name)
{
    if (is_array($name)) {
        $result = false;
        foreach ($name as $m) {
            if ($m == get('m')) {
                $result = true;
            }
        }
        return $result ? 'active' : null;
    }
    return get('m') == $name ? 'active' : null;
}

// Fungsi untuk melakukan pengalihan dengan JavaScript
function redirect_js($url)
{
    echo "<script type='text/javascript'>window.location.href = '" . addslashes($url) . "';</script>";
}
