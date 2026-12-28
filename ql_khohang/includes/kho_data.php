<?php
/**
 * Các hàm truy vấn dữ liệu từ cơ sở dữ liệu ql_khohang (XAMPP MySQL)
 */

function truyVanAnToan(PDO $pdo, string $sql, array $params = []): array
{
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        return $rows;
    } catch (Throwable $e) {
        return [];
    }
}

function layNguonHang(PDO $pdo): array
{
    $rows = truyVanAnToan($pdo, "
        SELECT MaNguon AS ma,
               TenNguon AS ten,
               LoaiNguon AS loai,
               COALESCE(SoDienThoai, '') AS sdt,
               COALESCE(DiaChi, '') AS diaChi
        FROM nguonhang
        ORDER BY MaNguon
    ");
    if (!empty($rows)) {
        return $rows;
    }
    return truyVanAnToan($pdo, "
        SELECT MaNguon AS ma,
               TenNguon AS ten,
               '' AS loai,
               '' AS sdt,
               '' AS diaChi
        FROM nguonhang
        ORDER BY MaNguon
    ");
}

function layDanhMucKho(PDO $pdo): array
{
    return truyVanAnToan($pdo, "
        SELECT Makho AS ma,
               Tenkho AS ten,
               LoaiDonVi AS loai,
               COALESCE(SoDienThoai, '') AS sdt,
               COALESCE(DiaChi, '') AS diaChi
        FROM kho
        ORDER BY Makho
    ");
}

function layDanhMucHang(PDO $pdo): array
{
    $hangList = truyVanAnToan($pdo, "
        SELECT h.MaHang AS ma,
               h.TenHang AS ten,
               COALESCE(h.MaVach, '') AS maVach,
               COALESCE(h.LoaiSanPham, '') AS loaiSp,
               COALESCE(d.TenDVT, '') AS dvt,
               CAST(COALESCE(
                   (SELECT hd.GiaThoaThuan
                    FROM hopdongchitiet hd
                    WHERE hd.MaHang = h.MaHang
                    ORDER BY hd.id DESC
                    LIMIT 1),
                   (SELECT ct.DonGia
                    FROM phieukhochitiet ct
                    WHERE ct.MaHang = h.MaHang
                    ORDER BY ct.id DESC
                    LIMIT 1),
                   0
               ) AS UNSIGNED) AS gia
        FROM hanghoa h
        LEFT JOIN donvitinh d ON h.MaDVT = d.MaDVT
        ORDER BY h.MaHang
    ");

    // Gắn tồn kho khả dụng theo từng kho để kiểm tra ngay trên giao diện (TC-02.02)
    $tonRows = truyVanAnToan($pdo, "
        SELECT MaKho, MaHang, COALESCE(SUM(SoLuong), 0) AS ton
        FROM tonkho
        WHERE TrangThai = 'Bình Thường'
        GROUP BY MaKho, MaHang
    ");
    $tonMap = [];
    foreach ($tonRows as $r) {
        $tonMap[$r['MaHang']][$r['MaKho']] = (int)$r['ton'];
    }

    foreach ($hangList as &$h) {
        $h['tonTheoKho'] = $tonMap[$h['ma']] ?? [];
    }
    unset($h);

    return $hangList;
}

function layNhanVienBanHang(PDO $pdo): array
{
    return truyVanAnToan($pdo, "
        SELECT MaNvbh AS ma,
               HoTen AS ten,
               COALESCE(SoDienThoai, '') AS sdt,
               1 AS hoatDong
        FROM nhanvienbanhang
        ORDER BY MaNvbh
    ");
}

function layDanhSachLenhDieuChuyen(PDO $pdo): array
{
    $lenhList = truyVanAnToan($pdo, "
        SELECT l.MaLenh AS ma,
               l.Loai AS loai,
               l.SoDienThoai AS sdt, l.DiaChi AS diaChi,
               l.MaKhoXuat AS maKhoXuat,
               COALESCE(kx.Tenkho, l.MaKhoXuat) AS tenKhoXuat,
               l.MaKhoNhap AS maKhoNhap,
               COALESCE(kn.Tenkho, l.MaKhoNhap) AS tenKhoNhap,
               COALESCE(l.LyDo, '') AS lyDo,
               COALESCE(l.TrangThaiDuyet, 'Chờ Phê Duyệt') AS tinhTrang,
               DATE_FORMAT(l.NgayTao, '%d/%m/%Y %H:%i') AS thoiGian
        FROM lenhdieuchuyen l
        LEFT JOIN kho kx ON l.MaKhoXuat = kx.Makho
        LEFT JOIN kho kn ON l.MaKhoNhap = kn.Makho
        ORDER BY l.NgayTao DESC
    ");

    foreach ($lenhList as &$l) {
        $l['ds'] = truyVanAnToan($pdo, "
            SELECT ct.MaHang AS ma,
                   COALESCE(h.TenHang, ct.MaHang) AS ten,
                   COALESCE(ct.DonViTinh, '') AS dvt,
                   COALESCE(ct.DonGia, 0) AS gia,
                   COALESCE(ct.SoLuong, 0) AS sl,
                   COALESCE(ct.ChietKhau, 0) AS ck
            FROM lenhdieuchuyenchitiet ct
            LEFT JOIN hanghoa h ON ct.MaHang = h.MaHang
            WHERE ct.MaLenh = :ma
        ", [':ma' => $l['ma']]);
    }
    unset($l);

    return $lenhList;
}

function napChiTietPhieuKho(PDO $pdo, array &$danhSachPhieu): void
{
    if (empty($danhSachPhieu)) {
        return;
    }

    $stmtCt = $pdo->prepare("
        SELECT ct.MaHang AS ma,
               COALESCE(h.TenHang, ct.MaHang) AS ten,
               COALESCE(ct.DonViTinh, '') AS dvt,
               COALESCE(ct.TrangThai, 'Bình Thường') AS trangThai,
               CAST(COALESCE(ct.DonGia, 0) AS UNSIGNED) AS gia,
               CAST(COALESCE(ct.SoLuong, 0) AS UNSIGNED) AS sl,
               CAST(COALESCE(ct.ChietKhau, 0) AS DECIMAL(5,2)) AS ck
        FROM phieukhochitiet ct
        LEFT JOIN hanghoa h ON ct.MaHang = h.MaHang
        WHERE ct.MaPhieu = :ma
        ORDER BY ct.id ASC
    ");

    foreach ($danhSachPhieu as &$p) {
        try {
            $stmtCt->execute([':ma' => $p['ma']]);
            $p['ds'] = $stmtCt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $p['ds'] = [];
        }
    }
    unset($p);
}

function layDanhSachPhieuTheoLoai(PDO $pdo, string $loaiPhieu): array
{
    $rows = truyVanAnToan($pdo, "
        SELECT p.MaPhieu AS ma,
               p.LoaiPhieu AS loaiPhieu,
               CASE
                   WHEN n.TenNguon IS NOT NULL THEN n.TenNguon
                   WHEN nv.HoTen IS NOT NULL THEN CONCAT('NVBH: ', nv.HoTen)
                   WHEN p.MaLenh IS NOT NULL THEN CONCAT('Điều chuyển (', p.MaLenh, ')')
                   ELSE COALESCE(p.NghiepVu, '')
               END AS nguon,
               COALESCE(p.MaNguon, '') AS maNguon,
               COALESCE(p.MaKho, 'KHO01') AS maKho,
               COALESCE(k.Tenkho, p.MaKho, '') AS tenKho,
               COALESCE(p.NghiepVu, '') AS nghiepVu,
               COALESCE(p.MaNvbh, '') AS maNvbh,
               COALESCE(p.MaLenh, '') AS maLenh,
               COALESCE(p.SoDienThoai, '') AS sdt,
               COALESCE(p.DiaChi, '') AS diaChi,
               COALESCE(p.LyDo, '') AS lyDo,
               COALESCE(p.TrangThaiDuyet, 'Chờ Phê Duyệt') AS tinhTrang,
               COALESCE(p.LyDoTuChoi, '') AS lyDoTuChoi,
               COALESCE(uDuyet.HoTen, '') AS nguoiDuyet,
               DATE_FORMAT(p.NgayDuyet, '%Y-%m-%dT%H:%i') AS ngayDuyet,
               DATE_FORMAT(p.NgayTao, '%Y-%m-%dT%H:%i') AS thoiGian
        FROM phieukho p
        LEFT JOIN kho k ON p.MaKho = k.Makho
        LEFT JOIN nguonhang n ON p.MaNguon = n.MaNguon
        LEFT JOIN nhanvienbanhang nv ON p.MaNvbh = nv.MaNvbh
        LEFT JOIN users uDuyet ON p.NguoiDuyet = uDuyet.id
        WHERE p.LoaiPhieu = :loai
        ORDER BY p.NgayTao DESC, p.MaPhieu DESC
    ", [':loai' => $loaiPhieu]);

    napChiTietPhieuKho($pdo, $rows);
    return $rows;
}

function layMotPhieuKho(PDO $pdo, string $maPhieu): ?array
{
    $rows = truyVanAnToan($pdo, "
        SELECT p.MaPhieu AS ma,
               p.LoaiPhieu AS loaiPhieu,
               CASE
                   WHEN n.TenNguon IS NOT NULL THEN n.TenNguon
                   WHEN nv.HoTen IS NOT NULL THEN CONCAT('NVBH: ', nv.HoTen)
                   WHEN p.MaLenh IS NOT NULL THEN CONCAT('Điều chuyển (', p.MaLenh, ')')
                   ELSE COALESCE(p.NghiepVu, '')
               END AS nguon,
               COALESCE(p.MaNguon, '') AS maNguon,
               COALESCE(p.MaKho, 'KHO01') AS maKho,
               COALESCE(k.Tenkho, p.MaKho, '') AS tenKho,
               COALESCE(p.NghiepVu, '') AS nghiepVu,
               COALESCE(p.MaNvbh, '') AS maNvbh,
               COALESCE(p.MaLenh, '') AS maLenh,
               COALESCE(p.SoDienThoai, '') AS sdt,
               COALESCE(p.DiaChi, '') AS diaChi,
               COALESCE(p.LyDo, '') AS lyDo,
               COALESCE(p.TrangThaiDuyet, 'Chờ Phê Duyệt') AS tinhTrang,
               COALESCE(p.LyDoTuChoi, '') AS lyDoTuChoi,
               COALESCE(uDuyet.HoTen, '') AS nguoiDuyet,
               DATE_FORMAT(p.NgayDuyet, '%Y-%m-%dT%H:%i') AS ngayDuyet,
               DATE_FORMAT(p.NgayTao, '%Y-%m-%dT%H:%i') AS thoiGian
        FROM phieukho p
        LEFT JOIN kho k ON p.MaKho = k.Makho
        LEFT JOIN nguonhang n ON p.MaNguon = n.MaNguon
        LEFT JOIN nhanvienbanhang nv ON p.MaNvbh = nv.MaNvbh
        LEFT JOIN users uDuyet ON p.NguoiDuyet = uDuyet.id
        WHERE p.MaPhieu = :ma
        LIMIT 1
    ", [':ma' => $maPhieu]);

    if (empty($rows)) {
        return null;
    }

    napChiTietPhieuKho($pdo, $rows);
    return $rows[0];
}

function layDanhSachPhieuXuat(PDO $pdo): array
{
    return layDanhSachPhieuTheoLoai($pdo, 'Xuất');
}

function layDanhSachPhieuNhap(PDO $pdo): array
{
    return layDanhSachPhieuTheoLoai($pdo, 'Nhập');
}

function layThongKeTongQuan(PDO $pdo, string $phamVi = 'thang'): array
{
    $phamVi = in_array($phamVi, ['ngay', 'tuan', 'thang', 'nam'], true) ? $phamVi : 'thang';

    $anchorRow = truyVanAnToan($pdo, "SELECT DATE(COALESCE(MAX(NgayTao), CURDATE())) AS anchor FROM phieukho");
    $anchor = $anchorRow[0]['anchor'] ?? date('Y-m-d');

    $where = '';
    $params = [];
    if ($phamVi === 'ngay') {
        $where = 'WHERE DATE(p.NgayTao) = :anchor';
        $params[':anchor'] = $anchor;
    } elseif ($phamVi === 'tuan') {
        $where = 'WHERE YEARWEEK(p.NgayTao, 1) = YEARWEEK(:anchor, 1)';
        $params[':anchor'] = $anchor;
    } elseif ($phamVi === 'thang') {
        $where = "WHERE DATE_FORMAT(p.NgayTao, '%Y-%m') = DATE_FORMAT(:anchor, '%Y-%m')";
        $params[':anchor'] = $anchor;
    } elseif ($phamVi === 'nam') {
        $where = 'WHERE YEAR(p.NgayTao) = YEAR(:anchor)';
        $params[':anchor'] = $anchor;
    }

    $tongHop = truyVanAnToan($pdo, "
        SELECT COUNT(*) AS tongPhieu,
               SUM(CASE WHEN p.LoaiPhieu = 'Xuất' THEN 1 ELSE 0 END) AS soPhieuXuat,
               SUM(CASE WHEN p.LoaiPhieu = 'Nhập' THEN 1 ELSE 0 END) AS soPhieuNhap
        FROM phieukho p
        {$where}
    ", $params);

    $tongPhieu   = (int)($tongHop[0]['tongPhieu'] ?? 0);
    $soPhieuXuat = (int)($tongHop[0]['soPhieuXuat'] ?? 0);
    $soPhieuNhap = (int)($tongHop[0]['soPhieuNhap'] ?? 0);

    $tonKhoRows = truyVanAnToan($pdo, "SELECT COALESCE(SUM(SoLuong), 0) AS tongTon FROM tonkho WHERE TrangThai = 'Bình Thường'");
    $tongTonKho = (int)($tonKhoRows[0]['tongTon'] ?? 0);

    // Các chỉ số bổ sung theo UC-01 & TC-01.01
    $matHangRows = truyVanAnToan($pdo, "SELECT COUNT(*) AS cnt FROM hanghoa");
    $tongMatHang = (int)($matHangRows[0]['cnt'] ?? 0);

    $sapHetRows = truyVanAnToan($pdo, "
        SELECT COUNT(*) AS cnt FROM (
            SELECT h.MaHang, COALESCE(SUM(t.SoLuong), 0) AS tong
            FROM hanghoa h
            LEFT JOIN tonkho t ON h.MaHang = t.MaHang AND t.TrangThai = 'Bình Thường'
            GROUP BY h.MaHang
            HAVING tong <= 10
        ) x
    ");
    $sapHetHang = (int)($sapHetRows[0]['cnt'] ?? 0);

    $choDuyetPhieu = (int)(truyVanAnToan($pdo, "SELECT COUNT(*) AS c FROM phieukho WHERE TrangThaiDuyet = 'Chờ Phê Duyệt'")[0]['c'] ?? 0);
    $choDuyetKk    = (int)(truyVanAnToan($pdo, "SELECT COUNT(*) AS c FROM kiemke WHERE TrangThaiDuyet = 'Chờ Phê Duyệt'")[0]['c'] ?? 0);
    $choPheDuyet   = $choDuyetPhieu + $choDuyetKk;

    $whereXuat = $where ? ($where . " AND p.LoaiPhieu = 'Xuất'") : "WHERE p.LoaiPhieu = 'Xuất'";
    $chiTietXuat = truyVanAnToan($pdo, "
        SELECT p.NghiepVu, COUNT(*) AS soPhieu
        FROM phieukho p
        {$whereXuat}
        GROUP BY p.NghiepVu
    ", $params);

    $slXuatRows = truyVanAnToan($pdo, "
        SELECT COALESCE(SUM(ct.SoLuong), 0) AS tongSlXuat
        FROM phieukho p
        JOIN phieukhochitiet ct ON p.MaPhieu = ct.MaPhieu
        {$whereXuat}
    ", $params);
    $tongSlXuat = (int)($slXuatRows[0]['tongSlXuat'] ?? 0);

    $demTheoNghiepVu = [
        'xuat_hoan_ncc'    => 0,
        'xuat_dieu_chuyen' => 0,
        'xuat_nvbh'        => 0,
    ];
    foreach ($chiTietXuat as $r) {
        $nv = $r['NghiepVu'] ?? '';
        if (isset($demTheoNghiepVu[$nv])) {
            $demTheoNghiepVu[$nv] = (int)$r['soPhieu'];
        }
    }

    $pctXuat = $tongPhieu > 0 ? (int)round(($soPhieuXuat / $tongPhieu) * 100) : 0;
    $pctNhap = $tongPhieu > 0 ? (100 - $pctXuat) : 0;

    $tongXuatNv = array_sum($demTheoNghiepVu);
    if ($tongXuatNv > 0) {
        $pctHoanNcc    = (int)round(($demTheoNghiepVu['xuat_hoan_ncc'] / $tongXuatNv) * 100);
        $pctDieuChuyen = (int)round(($demTheoNghiepVu['xuat_dieu_chuyen'] / $tongXuatNv) * 100);
        $pctNvbh       = max(0, 100 - $pctHoanNcc - $pctDieuChuyen);
    } else {
        $pctHoanNcc = 0;
        $pctDieuChuyen = 0;
        $pctNvbh = 0;
    }

    return [
        'phamVi'      => $phamVi,
        'mocNgay'     => $anchor,
        'tongMatHang' => $tongMatHang,
        'sapHetHang'  => $sapHetHang,
        'choPheDuyet' => $choPheDuyet,
        'tongPhieu'   => $tongPhieu,
        'tongTonKho'  => $tongTonKho,
        'soPhieuXuat' => $soPhieuXuat,
        'tongSlXuat'  => $tongSlXuat,
        'overviewSlices' => [
            ['label' => 'Xuất kho', 'value' => $pctXuat, 'count' => $soPhieuXuat, 'color' => 'var(--amber)'],
            ['label' => 'Nhập kho', 'value' => $pctNhap, 'count' => $soPhieuNhap, 'color' => 'var(--green)'],
        ],
        'exportSlices' => [
            ['label' => 'Xuất cho NCC',     'value' => $pctHoanNcc,    'count' => $demTheoNghiepVu['xuat_hoan_ncc'],    'color' => 'var(--amber)'],
            ['label' => 'Xuất điều chuyển', 'value' => $pctDieuChuyen, 'count' => $demTheoNghiepVu['xuat_dieu_chuyen'], 'color' => 'var(--amber-light)'],
            ['label' => 'Xuất cho NVBH',    'value' => $pctNvbh,       'count' => $demTheoNghiepVu['xuat_nvbh'],        'color' => 'var(--amber-pale)'],
        ],
    ];
}

function layDuLieuMenu(PDO $pdo): array
{
    $sqlPhieuTheoNghiepVu = "
        SELECT p.MaPhieu AS `Mã phiếu`,
               k.Tenkho AS `Kho`,
               COALESCE(n.TenNguon, nv.HoTen, p.MaLenh, '-') AS `Đối tác / Tham chiếu`,
               FORMAT(COALESCE(p.TongTien, 0), 0) AS `Tổng tiền (đ)`,
               p.TrangThaiDuyet AS `Trạng thái`,
               DATE_FORMAT(p.NgayTao, '%d/%m/%Y %H:%i') AS `Ngày tạo`
        FROM phieukho p
        LEFT JOIN kho k ON p.MaKho = k.Makho
        LEFT JOIN nguonhang n ON p.MaNguon = n.MaNguon
        LEFT JOIN nhanvienbanhang nv ON p.MaNvbh = nv.MaNvbh
        WHERE p.NghiepVu = :nv
        ORDER BY p.NgayTao DESC
    ";

    $sqlLenh = "
        SELECT l.MaLenh AS `Mã lệnh`,
               l.Loai AS `Loại`,
               COALESCE(kx.Tenkho, l.MaKhoXuat, '-') AS `Kho xuất`,
               COALESCE(kn.Tenkho, l.MaKhoNhap, '-') AS `Kho nhập`,
               l.LyDo AS `Lý do`,
               l.TrangThai AS `Xử lý`,
               l.TrangThaiDuyet AS `Phê duyệt`,
               DATE_FORMAT(l.NgayTao, '%d/%m/%Y %H:%i') AS `Ngày tạo`
        FROM lenhdieuchuyen l
        LEFT JOIN kho kx ON l.MaKhoXuat = kx.Makho
        LEFT JOIN kho kn ON l.MaKhoNhap = kn.Makho
        WHERE l.Loai = :loai
        ORDER BY l.NgayTao DESC
    ";

    return [
        'phieu-nhap-ncc' => [
            'table' => 'phieukho (nhap_ncc)',
            'rows'  => truyVanAnToan($pdo, $sqlPhieuTheoNghiepVu, [':nv' => 'nhap_ncc']),
        ],
        'lenh-xuat-nb' => [
            'table' => 'lenhdieuchuyen (Xuất)',
            'rows'  => truyVanAnToan($pdo, $sqlLenh, [':loai' => 'Xuất']),
        ],
        'phieu-xuat-nb' => [
            'table' => 'phieukho (xuat_dieu_chuyen)',
            'rows'  => truyVanAnToan($pdo, $sqlPhieuTheoNghiepVu, [':nv' => 'xuat_dieu_chuyen']),
        ],
        'lenh-nhap-nb' => [
            'table' => 'lenhdieuchuyen (Nhập)',
            'rows'  => truyVanAnToan($pdo, $sqlLenh, [':loai' => 'Nhập']),
        ],
        'phieu-nhap-nb' => [
            'table' => 'phieukho (nhap_dieu_chuyen)',
            'rows'  => truyVanAnToan($pdo, $sqlPhieuTheoNghiepVu, [':nv' => 'nhap_dieu_chuyen']),
        ],
        'phieu-xuat-nvbh' => [
            'table' => 'phieukho (xuat_nvbh)',
            'rows'  => truyVanAnToan($pdo, $sqlPhieuTheoNghiepVu, [':nv' => 'xuat_nvbh']),
        ],
        'phieu-nhap-nvbh' => [
            'table' => 'phieukho (nhap_tra_lai_nvbh)',
            'rows'  => truyVanAnToan($pdo, $sqlPhieuTheoNghiepVu, [':nv' => 'nhap_tra_lai_nvbh']),
        ],
        'bc-nhap' => [
            'table' => 'v_baocaonhapncc',
            'rows'  => (function () use ($pdo) {
                $r = truyVanAnToan($pdo, "
                    SELECT DATE_FORMAT(Ngay, '%d/%m/%Y') AS `Ngày`,
                           TenNguon AS `Nhà cung cấp`,
                           MaPhieu AS `Mã phiếu`,
                           FORMAT(TongTien, 0) AS `Tổng tiền (đ)`
                    FROM v_baocaonhapncc
                    ORDER BY Ngay DESC
                ");
                if (!empty($r)) return $r;
                return truyVanAnToan($pdo, "
                    SELECT DATE_FORMAT(p.NgayLap, '%d/%m/%Y') AS `Ngày`,
                           COALESCE(n.TenNguon, p.MaNguon) AS `Nhà cung cấp`,
                           p.MaPhieu AS `Mã phiếu`,
                           FORMAT(COALESCE(p.TongTien, 0), 0) AS `Tổng tiền (đ)`
                    FROM phieukho p
                    LEFT JOIN nguonhang n ON p.MaNguon = n.MaNguon
                    WHERE p.LoaiPhieu = 'Nhập' AND p.TrangThaiDuyet = 'Đã Duyệt'
                    ORDER BY p.NgayLap DESC
                ");
            })(),
        ],
        'bc-ton' => [
            'table' => 'v_tonkhotonghop',
            'rows'  => truyVanAnToan($pdo, "
                SELECT MaKho AS `Mã kho`,
                       TenKho AS `Tên kho`,
                       LoaiSanPham AS `Loại SP`,
                       MaHang AS `Mã hàng`,
                       TenHang AS `Tên hàng`,
                       MaViTri AS `Vị trí`,
                       TrangThai AS `Trạng thái`,
                       SoLuong AS `Số lượng`
                FROM v_tonkhotonghop
                ORDER BY MaKho, MaHang
            "),
        ],
        'bc-xuat-nhap-ton' => [
            'table' => 'SpBaoCaoTonKho',
            'rows'  => truyVanAnToan($pdo, "CALL SpBaoCaoTonKho('2026-01-01', '2026-12-31')"),
        ],
        'bc-tong-the' => [
            'table' => 'tong_hop_toan_he_thong',
            'rows'  => truyVanAnToan($pdo, "
                SELECT k.Makho AS `Mã kho`,
                       k.Tenkho AS `Tên kho / Chi nhánh`,
                       k.LoaiDonVi AS `Loại đơn vị`,
                       COALESCE((SELECT SUM(t.SoLuong) FROM tonkho t WHERE t.MaKho = k.Makho AND t.TrangThai = 'Bình Thường'), 0) AS `Tồn kho khả dụng`,
                       COALESCE((SELECT SUM(t.SoLuong) FROM tonkho t WHERE t.MaKho = k.Makho AND t.TrangThai = 'Bị Lỗi'), 0) AS `Hàng chờ xử lý (Lỗi)`,
                       COALESCE((SELECT COUNT(*) FROM phieukho p WHERE p.MaKho = k.Makho AND p.LoaiPhieu = 'Nhập' AND p.TrangThaiDuyet = 'Đã Duyệt'), 0) AS `Số phiếu nhập`,
                       COALESCE((SELECT COUNT(*) FROM phieukho p WHERE p.MaKho = k.Makho AND p.LoaiPhieu = 'Xuất' AND p.TrangThaiDuyet = 'Đã Duyệt'), 0) AS `Số phiếu xuất`,
                       FORMAT(COALESCE((SELECT SUM(p.TongTien) FROM phieukho p WHERE p.MaKho = k.Makho AND p.LoaiPhieu = 'Xuất' AND p.TrangThaiDuyet = 'Đã Duyệt'), 0), 0) AS `Doanh số xuất (đ)`
                FROM kho k
                ORDER BY k.Makho
            "),
        ],
        'nguon-hang' => [
            'table' => 'nguonhang',
            'rows'  => truyVanAnToan($pdo, "
                SELECT MaNguon AS `Mã nguồn`,
                       TenNguon AS `Tên nguồn`,
                       LoaiNguon AS `Loại nguồn`,
                       SoDienThoai AS `Số điện thoại`,
                       DiaChi AS `Địa chỉ`
                FROM nguonhang
                ORDER BY MaNguon
            "),
        ],
        'hang-hoa' => [
            'table' => 'hanghoa',
            'rows'  => truyVanAnToan($pdo, "
                SELECT h.MaHang AS `Mã hàng`,
                       h.TenHang AS `Tên hàng`,
                       h.MaVach AS `Mã vạch`,
                       (SELECT DATE(MAX(n.ThoiGian)) FROM nhatkyhoatdong n WHERE n.DoiTuong='HangHoa' AND n.HanhDong='Thêm sản phẩm' AND LOCATE(CONCAT('Thêm sản phẩm ',h.MaHang,' - '),n.NoiDung)=1) AS `Ngày tạo`,
                       h.LoaiSanPham AS `Loại sản phẩm`,
                       COALESCE(d.TenDVT, '-') AS `Đơn vị tính`
                FROM hanghoa h
                LEFT JOIN donvitinh d ON h.MaDVT = d.MaDVT
                ORDER BY h.MaHang
            "),
        ],
        'hop-dong' => [
            'table' => 'hopdong',
            'rows'  => truyVanAnToan($pdo, "
                SELECT hd.MaHopDong AS `Mã hợp đồng`,
                       n.TenNguon AS `Đối tác`,
                       hd.LoaiHopDong AS `Loại hợp đồng`,
                       DATE_FORMAT(hd.NgayBatDau, '%d/%m/%Y') AS `Bắt đầu`,
                       DATE_FORMAT(hd.NgayKetThuc, '%d/%m/%Y') AS `Kết thúc`,
                       hd.GhiChu AS `Ghi chú`
                FROM hopdong hd
                LEFT JOIN nguonhang n ON hd.MaNguon = n.MaNguon
                ORDER BY hd.MaHopDong
            "),
        ],
        'vi-tri-kho' => [
            'table' => 'vitriluutru',
            'rows'  => truyVanAnToan($pdo, "
                SELECT MaViTri AS `Mã vị trí`,
                       MaKho AS `Mã kho`,
                       day AS `Dãy`,
                       Ke AS `Kệ`,
                       O AS `Ô lưu trữ`
                FROM vitriluutru
                ORDER BY MaViTri
            "),
        ],
        'tai-khoan' => [
            'table' => 'users',
            'rows'  => truyVanAnToan($pdo, "
                SELECT id AS `ID`,
                       username AS `Tên đăng nhập`,
                       HoTen AS `Họ tên`,
                       role AS `Vai trò`,
                       CASE WHEN HoatDong = 1 THEN 'Đang hoạt động' ELSE 'Đã khóa' END AS `Trạng thái`
                FROM users
                ORDER BY id
            "),
        ],
        'chi-nhanh-kho' => [
            'table' => 'kho',
            'rows'  => truyVanAnToan($pdo, "
                SELECT Makho AS `Mã kho`,
                       Tenkho AS `Tên kho / Chi nhánh`,
                       LoaiDonVi AS `Loại đơn vị`,
                       SoDienThoai AS `Số điện thoại`,
                       DiaChi AS `Địa chỉ`
                FROM kho
                ORDER BY Makho
            "),
        ],
        'nhat-ky' => [
            'table' => 'nhatkyhoatdong',
            'rows'  => layDanhSachNhatKy($pdo),
        ],
    ];
}

function layCotThoiGianNhatKy(PDO $pdo): ?string
{
    $cols = truyVanAnToan($pdo, "SHOW COLUMNS FROM nhatkyhoatdong");
    foreach ($cols as $c) {
        $field = $c['Field'] ?? '';
        if (in_array(strtolower($field), ['thoigian', 'ngaytao', 'created_at', 'ngaygio'], true)) {
            return $field;
        }
    }
    return null;
}

function layDanhSachNhatKy(PDO $pdo): array
{
    $timeCol = layCotThoiGianNhatKy($pdo);
    $selectTime = $timeCol
        ? "DATE_FORMAT(nk.`{$timeCol}`, '%Y-%m-%d %H:%i') AS `Thời gian`,"
        : "'' AS `Thời gian`,";
    $orderBy = $timeCol ? "nk.`{$timeCol}` DESC, nk.id DESC" : "nk.id DESC";

    return truyVanAnToan($pdo, "
        SELECT COALESCE(u.HoTen, u.username, CONCAT('User #', nk.NguoiDung)) AS `Người thực hiện`,
               {$selectTime}
               nk.HanhDong AS `Loại thao tác`,
               nk.DoiTuong AS `Đối tượng`,
               nk.NoiDung AS `Chi tiết hoạt động`
        FROM nhatkyhoatdong nk
        LEFT JOIN users u ON nk.NguoiDung = u.id
        ORDER BY {$orderBy}
        LIMIT 200
    ");
}

function layThongBaoMoiNhat(PDO $pdo): array
{
    $items = [];

    $choDuyet = truyVanAnToan($pdo, "
        SELECT MaPhieu, LoaiPhieu, DATE_FORMAT(NgayTao, '%H:%i %d/%m/%Y') AS thoiGian
        FROM phieukho
        WHERE TrangThaiDuyet = 'Chờ Phê Duyệt'
          AND DATE(NgayTao) = CURDATE()
        ORDER BY NgayTao DESC
        LIMIT 10
    ");
    foreach ($choDuyet as $p) {
        $items[] = [
            'tieuDe'   => "Phiếu {$p['LoaiPhieu']} #{$p['MaPhieu']} đang chờ phê duyệt",
            'thoiGian' => $p['thoiGian'] ?? '',
            'hash'     => ($p['LoaiPhieu'] === 'Nhập') ? '#phieu-nhap-ncc' : '#phieu-xuat',
            'chuaDoc'  => true,
        ];
    }

    $lenhCho = truyVanAnToan($pdo, "
        SELECT MaLenh, Loai, DATE_FORMAT(NgayTao, '%H:%i %d/%m/%Y') AS thoiGian
        FROM lenhdieuchuyen
        WHERE TrangThaiDuyet = 'Chờ Phê Duyệt'
          AND DATE(NgayTao) = CURDATE()
        ORDER BY NgayTao DESC
        LIMIT 10
    ");
    foreach ($lenhCho as $l) {
        $items[] = [
            'tieuDe'   => "Lệnh {$l['Loai']} #{$l['MaLenh']} đang chờ phê duyệt",
            'thoiGian' => $l['thoiGian'] ?? '',
            'hash'     => ($l['Loai'] === 'Nhập') ? '#lenh-nhap-nb' : '#lenh-xuat-nb',
            'chuaDoc'  => true,
        ];
    }

    $kkChoDuyet = truyVanAnToan($pdo, "
        SELECT MaBienBan, DATE_FORMAT(NgayKiem, '%d/%m/%Y') AS thoiGian
        FROM kiemke
        WHERE TrangThaiDuyet = 'Chờ Phê Duyệt'
          AND DATE(NgayKiem) = CURDATE()
        ORDER BY NgayKiem DESC
        LIMIT 5
    ");
    foreach ($kkChoDuyet as $kk) {
        $items[] = [
            'tieuDe'   => "Biên bản kiểm kê #{$kk['MaBienBan']} chờ phê duyệt",
            'thoiGian' => $kk['thoiGian'] ?? '',
            'hash'     => '#kiem-ke',
            'chuaDoc'  => true,
        ];
    }

    $timeCol = layCotThoiGianNhatKy($pdo);
    if ($timeCol) {
        $nkHomNay = truyVanAnToan($pdo, "
            SELECT COALESCE(u.HoTen, u.username, CONCAT('User #', nk.NguoiDung)) AS nguoiThucHien,
                   DATE_FORMAT(nk.`{$timeCol}`, '%H:%i %d/%m/%Y') AS thoiGian,
                   nk.NoiDung AS noiDung
            FROM nhatkyhoatdong nk
            LEFT JOIN users u ON nk.NguoiDung = u.id
            WHERE DATE(nk.`{$timeCol}`) = CURDATE()
            ORDER BY nk.`{$timeCol}` DESC, nk.id DESC
            LIMIT 10
        ");
        foreach ($nkHomNay as $nk) {
            $items[] = [
                'tieuDe'   => "{$nk['nguoiThucHien']}: {$nk['noiDung']}",
                'thoiGian' => $nk['thoiGian'] ?? '',
                'hash'     => '#nhat-ky',
                'chuaDoc'  => false,
            ];
        }
    }

    return $items;
}
