<?php
/**
 * Konfigurasi Koneksi Database MySQL / MariaDB via PDO
 * Proyek: KOPMA Multi-Unit Layanan
 * Bahasa: PHP Native (Prepared Statements, ERRMODE_EXCEPTION)
 */

declare(strict_types=1);

class Database
{
    private static ?PDO $instance = null;

    private const DB_HOST = '127.0.0.1';
    private const DB_PORT = '3306';
    private const DB_NAME = 'db_kopma';
    private const DB_USER = 'root';
    private const DB_PASS = '';
    private const DB_CHAR = 'utf8mb4';

    /**
     * Dapatkan instance koneksi PDO (Singleton Pattern)
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                self::DB_HOST,
                self::DB_PORT,
                self::DB_NAME,
                self::DB_CHAR
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+07:00'"
            ];

            try {
                self::$instance = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);
            } catch (PDOException $e) {
                try {
                    $dsnFallback = sprintf('mysql:host=%s;port=%s;dbname=db_kopma_polinela;charset=%s', self::DB_HOST, self::DB_PORT, self::DB_CHAR);
                    self::$instance = new PDO($dsnFallback, self::DB_USER, self::DB_PASS, $options);
                } catch (PDOException $e2) {
                    error_log("Database connection error: " . $e->getMessage());
                    die("Koneksi ke database gagal. Pastikan MySQL di XAMPP aktif dan database 'db_kopma' atau 'db_kopma_polinela' telah diimpor.");
                }
            }
        }

        return self::$instance;
    }
}

/**
 * Helper global untuk mengambil koneksi database
 */
function get_db(): PDO
{
    return Database::getConnection();
}

