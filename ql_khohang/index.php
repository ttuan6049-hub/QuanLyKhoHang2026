<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/kho_data.php';

requireLogin();
$user = currentUser();

$nguonHang   = layNguonHang($pdo);
$danhMucKho  = layDanhMucKho($pdo);
$danhMucHang = layDanhMucHang($pdo);
$phieuXuat   = layDanhSachPhieuXuat($pdo);
$thongKe     = layThongKeTongQuan($pdo, 'thang');
$duLieuMenu  = layDuLieuMenu($pdo);

$pageTitle = 'Hệ thống quản lý kho hàng';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="content">
    <?php
    require __DIR__ . '/views/tong_quan.php';
    require __DIR__ . '/views/phieu_xuat.php';
    require __DIR__ . '/views/form_phieu_xuat.php';
    require __DIR__ . '/views/bang_du_lieu.php';
    ?>
</main>

<script>
window.APP_DATA = <?= json_encode([
    'nguonHang'   => $nguonHang,
    'danhMucKho'  => $danhMucKho,
    'danhMucHang' => $danhMucHang,
    'phieuXuat'   => $phieuXuat,
    'thongKe'     => $thongKe,
    'duLieuMenu'  => $duLieuMenu,
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="assets/js/app.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
