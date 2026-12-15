<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên mật khẩu - Hệ thống quản lý kho</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
<div class="container">
    <div class="header">☆ Công ty ABC</div>

    <div class="main">
        <div class="helper-box">
            <h3>Hỗ trợ quên mật khẩu</h3>
            <p>
                Vui lòng liên hệ Quản trị viên hệ thống (<code>admin</code>) để được cấp lại mật khẩu mới cho tài khoản kho của bạn.
            </p>
            <p>
                Nếu bạn đang phát triển cục bộ trên XAMPP, quản trị viên có thể cập nhật cột
                <code>password_hash</code> trong bảng <code>users</code> của CSDL <code>ql_khohang</code> bằng hàm
                <code>password_hash()</code> của PHP.
            </p>
            <a href="login.php" class="login-btn" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;width:auto;padding:0 18px;">
                ← Quay lại đăng nhập
            </a>
        </div>
    </div>
</div>
</body>
</html>
