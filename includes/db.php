<?php
// ------------------------------------------------------------
// Toggle debug aman: jika tidak didefinisikan di tempat lain,
// default = false agar IntelliSense tidak warning.
// Untuk mengaktifkan debug detail di layar:
//   define('DEBUG_DB', true);
// sebelum require 'includes/db.php'.
// ------------------------------------------------------------
if (!defined('DEBUG_DB')) {
    define('DEBUG_DB', false);
}

/**
 * Class database MySQL
 */
class DB
{
    /**
     * Menyimpan koneksi database
     */
    var $conn = null;

    /**
     * ID auto increment
     */
    public $insert_id = 0;

    /**
     * (Opsional) simpan informasi error terakhir & query terakhir
     */
    public $last_error = '';
    public $last_query = '';

    /**
     * Membuat koneksi ke database
     * @param string $host Alamat host/server MySQL
     * @param string $username Username server MySQL
     * @param string $passwd Password server MySQL
     * @param string $dbname Nama database MySQL
     */
    public function __construct($host, $username, $passwd, $dbname)
    {
        // Banyak environment PHP 8+ menyalakan mysqli exception mode.
        // Kita matikan agar error ditangani manual oleh class ini.
        if (function_exists('mysqli_report')) {
            @mysqli_report(MYSQLI_REPORT_OFF);
        }

        try {
            // Membuat koneksi ke database menggunakan mysqli_connect
            $this->conn = @mysqli_connect($host, $username, $passwd, $dbname);

            // Pengecekan koneksi database
            if (!$this->conn) {
                $msg = 'Koneksi database gagal. Error: ' . mysqli_connect_error();
                $this->last_error = $msg;
                error_log('[DB][CONNECT] ' . $msg);
                // Tampilkan pesan singkat agar tidak merusak layout UI
                $this->fatal('Koneksi database gagal.');
            }

            // Set charset (aman, non-breaking)
            @mysqli_set_charset($this->conn, 'utf8mb4');
        } catch (\mysqli_sql_exception $e) {
            $msg = 'Koneksi database gagal (exception). Error: ' . $e->getMessage();
            $this->last_error = $msg;
            error_log('[DB][CONNECT_EX] ' . $msg);
            $this->fatal('Koneksi database gagal.');
        } catch (\Throwable $e) {
            $msg = 'Koneksi database gagal (unexpected). Error: ' . $e->getMessage();
            $this->last_error = $msg;
            error_log('[DB][CONNECT_T] ' . $msg);
            $this->fatal('Koneksi database gagal.');
        }
    }

    /**
     * Mengeksekusi perintah SQL
     * @param string $sql Perintah SQL yang ingin dieksekusi
     * @return mysqli_result|bool Hasil query atau false jika gagal
     */
    public function query($sql)
    {
        if (!$this->conn) {
            $this->fatal('Koneksi database tidak tersedia.');
        }

        $this->last_query = $sql;

        try {
            $query = @mysqli_query($this->conn, $sql);
        } catch (\mysqli_sql_exception $e) {
            // Tangkap exception agar tidak fatal error tak terkontrol
            $msg = 'Error mysqli_query (exception): ' . $e->getMessage() . ' | SQL: ' . $sql;
            $this->last_error = $msg;
            error_log('[DB][QUERY_EX] ' . $msg);
            $this->fatal('Terjadi kesalahan basis data saat menjalankan perintah.');
        } catch (\Throwable $e) {
            $msg = 'Error mysqli_query (unexpected): ' . $e->getMessage() . ' | SQL: ' . $sql;
            $this->last_error = $msg;
            error_log('[DB][QUERY_T] ' . $msg);
            $this->fatal('Terjadi kesalahan basis data saat menjalankan perintah.');
        }

        if ($query === false) {
            // Kesalahan standar (tanpa exception)
            $err = mysqli_error($this->conn);
            $msg = 'Error mysqli_query: ' . $err . ' | SQL: ' . $sql;
            $this->last_error = $msg;
            error_log('[DB][QUERY] ' . $msg);
            $this->fatal('Terjadi kesalahan basis data saat menjalankan perintah.');
        }

        // Jika query mengandung perintah insert atau replace
        if (preg_match("/^(insert|replace)\s+/i", $sql)) {
            $this->insert_id = $this->conn->insert_id;
        }
        return $query;
    }

    /**
     * Mengambil 1 baris data dari perintah SQL
     */
    public function get_row($sql)
    {
        $query = $this->query($sql);

        // Pastikan query berhasil sebelum melakukan fetch
        if ($query) {
            $obj = mysqli_fetch_object($query);
            // Bebaskan resource result (good practice)
            @mysqli_free_result($query);
            return $obj ?: false;
        }
        return false;  // Jika query gagal, kembalikan false
    }

    /**
     * Mengambil data dari perintah SQL
     */
    public function get_results($sql)
    {
        $query = $this->query($sql);
        $arr = array();

        // Pastikan query berhasil sebelum melakukan fetch
        if ($query) {
            while ($row = mysqli_fetch_object($query)) {
                $arr[] = $row;
            }
            @mysqli_free_result($query);
        }
        return $arr;
    }

    /**
     * Mengambil 1 kolom data dari perintah SQL
     */
    public function get_var($sql)
    {
        $query = $this->query($sql);

        // Pastikan query berhasil sebelum melakukan fetch
        if ($query) {
            $row = mysqli_fetch_row($query);
            @mysqli_free_result($query);
            return $row ? $row[0] : null;
        }
        return null;  // Jika query gagal, kembalikan null
    }

    /**
     * Escape string untuk keamanan input SQL
     */
    public function escape_string($str)
    {
        // PHP 8.1+: jika $str null -> cast agar tidak warning/deprecated
        $s = (string)($str ?? '');
        return mysqli_real_escape_string($this->conn, $s);
    }

    /**
     * Menambahkan method untuk mendapatkan affected rows
     */
    public function affected_rows()
    {
        return mysqli_affected_rows($this->conn);  // Menggunakan koneksi $this->conn untuk mendapatkan affected rows
    }

    /**
     * Tampilkan fatal error yang rapi (tidak mengacau layout). Detail dikirim ke error_log.
     * Untuk debugging detail di layar, define('DEBUG_DB', true) sebelum require db.php
     */
    private function fatal($publicMessage)
    {
        if (defined('DEBUG_DB') && DEBUG_DB) {
            // Mode debug: tampilkan info lengkap agar mudah tracing
            echo '<pre>' . htmlspecialchars($this->last_error ?: $publicMessage, ENT_QUOTES, 'UTF-8') . "</pre>";
        } else {
            // Mode normal: tampilkan pesan singkat & bersih
            echo '<div style="padding:12px;margin:12px;border:1px solid #e0e0e0;background:#fff3cd;color:#856404;border-radius:6px;">'
                . htmlspecialchars($publicMessage, ENT_QUOTES, 'UTF-8')
                . '</div>';
        }
        exit;
    }

    /**
     * Tutup koneksi saat objek dihancurkan (good practice)
     */
    public function __destruct()
    {
        if ($this->conn) {
            @mysqli_close($this->conn);
        }
    }
}
