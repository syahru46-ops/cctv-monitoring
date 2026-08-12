<?php
/**
 * Koneksi Database menggunakan PDO
 * Monitoring CCTV Pegadaian Kanwil 2 Pekanbaru
 */

class Database
{
    private $host = 'localhost';
    private $db_name = 'monitoring_cctv';
    private $username = 'root';   // Ganti sesuai konfigurasi MySQL Anda
    private $password = 'password123';       // Ganti sesuai konfigurasi MySQL Anda
    public $conn;

    public function getConnection()
    {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die('Koneksi database gagal: ' . $e->getMessage());
        }
        return $this->conn;
    }
}
