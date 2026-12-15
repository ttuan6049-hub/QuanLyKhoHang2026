<?php
/**
 * Quản lý phiên đăng nhập và phân quyền cơ bản
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireLoginApi(): void
{
    if (!isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function currentUser(): array
{
    return [
        'id'       => $_SESSION['id'] ?? null,
        'username' => $_SESSION['username'] ?? '',
        'HoTen'    => $_SESSION['HoTen'] ?? 'Quản Lý Kho',
        'role'     => $_SESSION['role'] ?? 'NhanVienKho',
    ];
}

function canApprove(): bool
{
    return in_array($_SESSION['role'] ?? '', ['QuanTri', 'QuanLyKho'], true);
}

