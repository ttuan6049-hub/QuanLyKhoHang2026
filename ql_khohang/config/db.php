<?php
/**
 * Cấu hình kết nối cơ sở dữ liệu MySQL (XAMPP)
 */
$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'ql_khohang';
$dbUser = 'root';
$dbPass = '';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset={$dbCharset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
    // Giữ tương thích với các file cũ dùng biến $conn
    $conn = $pdo;
} catch (PDOException $e) {
    http_response_code(500);
    die('Không thể kết nối cơ sở dữ liệu XAMPP (ql_khohang). Vui lòng kiểm tra MySQL đang chạy trong XAMPP Control Panel. Chi tiết: ' . htmlspecialchars($e->getMessage()));
}
