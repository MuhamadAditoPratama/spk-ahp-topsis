<?php
session_start(); // mulai session untuk pengecekan login
include 'includes/functions.php'; // perbaiki path include agar benar

if (empty($_SESSION['login'])) {
  header("Location: login.php");
  exit;
}

$mod = isset($_GET['m']) ? $_GET['m'] : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="description" content="Sistem Pendukung Keputusan (SPK) Metode Analytical Hierarchy Proccess(AHP) dan Technique For Others Reference by Similarity to Ideal Solution (TOPSIS) berbasis web dengan PHP dan MySQL. Studi kasus: pemilihan handphone." />
  <meta name="keywords" content="Sistem Pendukung Keputusan, Decision Support System, Analytical Hierarchy Proccess, AHP, Technique For Others Reference by Similarity to Ideal Solution, TOPSIS, Pemilihan Handphone, Tugas Akhir, Skripsi, Jurnal, Source Code, PHP, MySQL, CSS, JavaScript, Bootstrap, jQuery" />
  <meta name="author" content="herdikayan" />
  <link rel="icon" href="favicon.ico" />
  <link rel="canonical" href="http://ilmuskripsi.com" />

  <title> SPK Metode AHP-TOPSIS</title>
  <link href="assets/css/flatly-bootstrap.min.css" rel="stylesheet" />
  <link href="assets/css/general.css" rel="stylesheet" />
  <script src="assets/js/jquery.min.js"></script>
  <script src="assets/js/bootstrap.min.js"></script>
</head>

<body>
  <nav class="navbar navbar-default navbar-static-top">
    <div class="container">
      <div class="navbar-header">
        <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#navbar" aria-expanded="false"
          aria-controls="navbar">
          <span class="sr-only">Toggle navigation</span>
          <span class="icon-bar"></span>
          <span class="icon-bar"></span>
          <span class="icon-bar"></span>
        </button>
        <a class="navbar-brand" href="?">AHP TOPSIS</a>
      </div>
      <div id="navbar" class="navbar-collapse collapse">
        <ul class="nav navbar-nav">
          <li class="<?= isActive(['pencarian', 'pencarian_filter']) ?>">
            <a href="?m=pencarian"><span class="glyphicon glyphicon-search"></span> Pencarian</a>
          </li>

          <li class="<?= isActive(['profil', 'profil_tambah']) ?>">
            <a href="?m=profil&profil=<?= get('profil') ?>"><span class="glyphicon glyphicon-list-alt"></span> Profil</a>
          </li>

          <li class="dropdown <?= isActive(['kriteria', 'rel_kriteria', 'kriteria_tambah', 'kriteria_ubah']) ?>">
            <a href="?m=kriteria&profil=<?= get('profil') ?>" class="dropdown-toggle" data-toggle="dropdown" role="button"
              aria-expanded="false"><span class="glyphicon glyphicon-th-large"></span> Kriteria <span class="caret"></span></a>
            <ul class="dropdown-menu" role="menu">
              <li class="<?= isActive(['kriteria', 'kriteria_tambah', 'kriteria_ubah']) ?>"><a href="?m=kriteria&profil=<?= get('profil') ?>"><span class="glyphicon glyphicon-th-large"></span> Kriteria</a></li>
              <li class="<?= isActive('rel_kriteria') ?>"><a href="?m=rel_kriteria&profil=<?= get('profil') ?>"><span class="glyphicon glyphicon-th-list"></span> Nilai bobot kriteria</a></li>
            </ul>
          </li>

          <li class="dropdown <?= isActive(['alternatif', 'rel_alternatif', 'alternatif_tambah', 'alternatif_ubah', 'rel_alternatif_ubah']) ?>">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-expanded="false"><span
                class="glyphicon glyphicon-user"></span> Alternatif <span class="caret"></span></a>
            <ul class="dropdown-menu" role="menu">
              <li class="<?= isActive(['alternatif', 'alternatif_tambah', 'alternatif_ubah']) ?>"><a href="?m=alternatif&profil=<?= get('profil') ?>"><span class="glyphicon glyphicon-user"></span> Alternatif</a></li>
              <li class="<?= isActive(['rel_alternatif', 'rel_alternatif_ubah']) ?>"><a href="?m=rel_alternatif&profil=<?= get('profil') ?>"><span
                    class="glyphicon glyphicon-signal"></span> Nilai bobot alternatif</a></li>
            </ul>
          </li>

          <li class="<?= isActive('hitung') ?>"><a href="?m=hitung&profil=<?= get('profil') ?>"><span class="glyphicon glyphicon-calendar"></span>
              Perhitungan</a></li>

          <!-- Menu Password kini memuat modul Password.php -->
          <li class="<?= isActive('Password') ?>"><a href="?m=Password&profil=<?= get('profil') ?>"><span class="glyphicon glyphicon-lock"></span>
              Password</a></li>

          <li class="<?= isActive('logout') ?>"><a href="aksi.php?act=logout"><span class="glyphicon glyphicon-log-out"></span> Logout</a></li>
        </ul>
        <div class="navbar-text"></div>
      </div><!--/.nav-collapse -->
    </div>
  </nav>

  <div class="container">
    <?php
    if ($mod) {
      if (file_exists($mod . '.php')) {
        if (!in_array($mod, ['profil', 'profil_cetak', 'profil_tambah', 'profil_ubah'])) {
          // cek profil
          if (is_null(get('profil')) || get('profil') == '') {
            $row = $db->get_row("SELECT * FROM tb_profil ORDER BY kode_unik_profil DESC LIMIT 1"); // Menggunakan kode_unik_profil
            if (is_null($row)) {
              // jika profil belum ada
              redirect_js("index.php?m=profil");
              die;
            } else {
              // lempar jika profil tidak valid ke profil terbaru
              redirect_js("index.php?m=$mod&profil=$row->kode_unik_profil");
              die;
            }
          }

          // jika parameter profil ada
          $row = $db->get_row("SELECT * FROM tb_profil WHERE kode_unik_profil='" . get('profil') . "'"); // Menggunakan kode_unik_profil
          if (is_null($row)) {
            // jika profil tidak valid
            $row = $db->get_row("SELECT * FROM tb_profil ORDER BY kode_unik_profil DESC LIMIT 1");
            if (is_null($row)) {
              // jika profil belum ada
              redirect_js("index.php?m=profil");
              die;
            } else {
              // lempar jika profil tidak valid ke profil terbaru
              redirect_js("index.php?m=$mod&profil=$row->kode_unik_profil");
              die;
            }
          }
        }

        $PROFIL = get('profil');
        include $mod . '.php';
      } else {
        include 'home.php';
      }
    } else {
      include 'home.php';
    }
    ?>
  </div>
  <footer class="footer bg-primary">
    <div class="container">
      <p>&copy; <?= date('Y') ?> || Repost By : <a
          href="https://youtube.com/@muhamadaditopratama9700?si=p59jq_rYQwvmln9">Muhamad Adito Pratama</a> <em
          class="pull-right"></em></p>
    </div>
  </footer>
</body>

</html>