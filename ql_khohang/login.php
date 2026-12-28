<?php
require_once __DIR__ . '/ketnoi.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$thongBao = '';
$username = trim($_POST['username'] ?? ($_COOKIE['remember_username'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    if ($username === '' || $password === '') {
        $thongBao = 'Vui lòng nhập đầy đủ Tên đăng nhập và Mật khẩu!';
    } else {
        $sql = 'SELECT id, username, password_hash, HoTen, role, HoatDong
                FROM users
                WHERE username = :username
                LIMIT 1';
        $stmt = $conn->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ((int)$user['HoatDong'] !== 1) {
                $thongBao = 'Tài khoản đã bị khóa!';
            } else {
                session_regenerate_id(true);

                $_SESSION['id']       = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['HoTen']    = $user['HoTen'];
                $_SESSION['role']     = $user['role'];

                if ($remember) {
                    setcookie('remember_username', $user['username'], time() + 86400 * 30, '/');
                } else {
                    setcookie('remember_username', '', time() - 3600, '/');
                }

                header('Location: index.php');
                exit;
            }
        } else {
            $thongBao = 'Tên đăng nhập hoặc mật khẩu không chính xác!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Hệ thống quản lý kho</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
<div class="container">
    <div class="header">☆ Công ty ABC <span aria-hidden="true"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 17h14l-2-4V9a5 5 0 0 0-10 0v4zM10 20h4"/><circle cx="18" cy="5" r="2" fill="white"/></svg>　⟲</span></div>

    <div class="main">
        <div class="login-box">
            <div class="login-media">
                <img
                    src="assets/img/dang-nhap.png"
                    class="login-image"
                    alt="Hình ảnh kho hàng"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >
                <div class="login-fallback">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <path d="M3 9l9-6 9 6v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9z"/>
                        <path d="M9 21V12h6v9"/>
                    </svg>
                    <p>HỆ THỐNG QUẢN LÝ KHO HÀNG</p>
                    <span>Kết nối trực tiếp dữ liệu XAMPP (ql_khohang)</span>
                </div>
            </div>

            <div class="login-form">
                <h3>ĐĂNG NHẬP VÀO TÀI KHOẢN</h3>

                <?php if ($thongBao !== ''): ?>
                    <div class="thongbao"><?= htmlspecialchars($thongBao) ?></div>
                <?php endif; ?>

                <form method="POST" action="" novalidate>
                    <div class="form-group">
                        <label for="username">Tên đăng nhập</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= htmlspecialchars($username) ?>"
                            required
                            autocomplete="username"
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Mật khẩu</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                        >
                    </div>

                    <div class="options">
                        <label>
                            <input
                                type="checkbox"
                                name="remember"
                                <?= !empty($_COOKIE['remember_username']) ? 'checked' : '' ?>
                            >
                            Ghi nhớ tôi
                        </label>
                        <a href="quenmatkhau.php">Quên mật khẩu?</a>
                    </div>

                    <button type="submit" class="login-btn">ĐĂNG NHẬP</button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>
