<?php
$tenHienThi = $user['HoTen'] ?: $user['username'] ?: 'Người dùng';
$vaiTro = $user['role'] ?? 'NhanVienKho';
$laQuanLyHoacAdmin = in_array($vaiTro, ['QuanTri', 'QuanLyKho'], true);
$laAdmin = ($vaiTro === 'QuanTri');
?>
<aside class="sidebar">
    <div class="user">
        <div class="avatar"></div>
        <div>
            <div class="user-name"><?= htmlspecialchars($tenHienThi) ?></div>
            <div class="user-role"><?= htmlspecialchars($vaiTro) ?></div>
        </div>
    </div>

    <nav class="menu">
        <a href="index.php#tong-quan" data-view="tong-quan">Tổng quan</a>

        <details open>
            <summary>Xuất - nhập với NCC</summary>
            <div class="sub">
                <details open>
                    <summary>Xuất kho</summary>
                    <div class="sub"><a href="index.php#phieu-xuat" data-view="phieu-xuat">Phiếu xuất kho</a></div>
                </details>
                <details open>
                    <summary>Nhập kho</summary>
                    <div class="sub"><a href="index.php#phieu-nhap-ncc" data-view="phieu-nhap-ncc">Phiếu nhập kho</a></div>
                </details>
            </div>
        </details>

        <details open>
            <summary>Xuất - nhập với Nội bộ</summary>
            <div class="sub">
                <details open>
                    <summary>Xuất kho</summary>
                    <div class="sub">
                        <a href="index.php#lenh-xuat-nb" data-view="lenh-xuat-nb">Lệnh xuất kho</a>
                        <a href="index.php#phieu-xuat-nb" data-view="phieu-xuat-nb">Phiếu xuất kho</a>
                    </div>
                </details>
                <details open>
                    <summary>Nhập kho</summary>
                    <div class="sub">
                        <a href="index.php#lenh-nhap-nb" data-view="lenh-nhap-nb">Lệnh nhập kho</a>
                        <a href="index.php#phieu-nhap-nb" data-view="phieu-nhap-nb">Phiếu nhập kho</a>
                    </div>
                </details>
            </div>
        </details>

        <details open>
            <summary>Xuất - nhập với NVBH</summary>
            <div class="sub">
                <details open>
                    <summary>Xuất kho</summary>
                    <div class="sub"><a href="index.php#phieu-xuat-nvbh" data-view="phieu-xuat-nvbh">Phiếu xuất kho</a></div>
                </details>
                <details open>
                    <summary>Nhập kho</summary>
                    <div class="sub"><a href="index.php#phieu-nhap-nvbh" data-view="phieu-nhap-nvbh">Phiếu nhập kho</a></div>
                </details>
            </div>
        </details>

        <a href="kiemke.php" data-view="kiem-ke">Quản lý kiểm kê</a>

        <?php if ($laQuanLyHoacAdmin): ?>
        <details open>
            <summary>Báo cáo thống kê</summary>
            <div class="sub">
                <a href="index.php#bc-nhap" data-view="bc-nhap">Báo cáo nhập kho</a>
                <a href="index.php#bc-ton" data-view="bc-ton">Báo cáo tồn kho</a>
                <a href="index.php#bc-xuat-nhap-ton" data-view="bc-xuat-nhap-ton">Báo cáo xuất nhập tồn</a>
                <?php if ($laAdmin): ?>
                <a href="index.php#bc-tong-the" data-view="bc-tong-the">Báo cáo tổng thể (Admin)</a>
                <?php endif; ?>
            </div>
        </details>

        <details open>
            <summary>📑 Danh mục</summary>
            <div class="sub">
                <a href="index.php#nguon-hang" data-view="nguon-hang">Nguồn hàng xuất/nhập</a>
                <a href="index.php#hang-hoa" data-view="hang-hoa">Danh mục hàng hóa</a>
                <a href="index.php#hop-dong" data-view="hop-dong">Hợp đồng</a>
                <a href="index.php#vi-tri-kho" data-view="vi-tri-kho">Sơ đồ vị trí kho</a>
            </div>
        </details>
        <?php endif; ?>

        <?php if ($laAdmin): ?>
        <details open>
            <summary>Quản trị hệ thống</summary>
            <div class="sub">
                <a href="index.php#tai-khoan" data-view="tai-khoan">Tài khoản người dùng</a>
                <a href="index.php#chi-nhanh-kho" data-view="chi-nhanh-kho">Chi nhánh / Kho hàng</a>
                <a href="index.php#nhat-ky" data-view="nhat-ky">Nhật ký hoạt động</a>
            </div>
        </details>
        <?php endif; ?>

        <a href="index.php#tai-lieu" data-view="tai-lieu">Tải tài liệu hệ thống</a>
    </nav>
</aside>
