<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/kho_data.php';

requireLoginApi();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Dữ liệu gửi lên không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$action = trim((string)($input['action'] ?? ''));
$userId = (int)($_SESSION['id'] ?? 0);

function taoMaPhieuMoi(PDO $pdo, string $loaiPhieu): string
{
    $prefix = ($loaiPhieu === 'Nhập') ? 'PN' : 'PX';
    $stmt = $pdo->prepare("
        SELECT COALESCE(MAX(CAST(SUBSTRING(MaPhieu, 3) AS UNSIGNED)), 0) AS max_so
        FROM phieukho
        WHERE MaPhieu REGEXP :pat
    ");
    $stmt->execute([':pat' => '^' . $prefix . '[0-9]+$']);
    $so = (int)($stmt->fetchColumn() ?: 0) + 1;
    return $prefix . str_pad((string)$so, 3, '0', STR_PAD_LEFT);
}

function kiemTraDuTonKho(PDO $pdo, string $maKho, array $ds): void
{
    $stmtTon = $pdo->prepare("
        SELECT COALESCE(SUM(SoLuong), 0)
        FROM tonkho
        WHERE MaKho = :kho AND MaHang = :hang AND TrangThai = 'Bình Thường'
    ");
    foreach ($ds as $item) {
        $maHang = trim((string)($item['ma'] ?? ''));
        $sl = max(1, (int)($item['sl'] ?? 1));
        if ($maHang === '') {
            continue;
        }
        $stmtTon->execute([':kho' => $maKho, ':hang' => $maHang]);
        $ton = (int)$stmtTon->fetchColumn();
        if ($sl > $ton) {
            throw new RuntimeException("Số lượng tồn kho không đủ để thực hiện xuất trả (Mã hàng {$maHang} tại kho {$maKho} hiện còn {$ton}).");
        }
    }
}

function capNhatTonKhoKhiDuyet(PDO $pdo, array $phieu): void
{
    $stmtCt = $pdo->prepare("
        SELECT MaHang, SoLuong, COALESCE(TrangThai, 'Bình Thường') AS TrangThai
        FROM phieukhochitiet
        WHERE MaPhieu = :ma
    ");
    $stmtCt->execute([':ma' => $phieu['MaPhieu']]);
    $items = $stmtCt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($items)) {
        throw new RuntimeException("Phiếu {$phieu['MaPhieu']} chưa có hàng hóa chi tiết.");
    }

    $maKho = $phieu['MaKho'];
    $loaiPhieu = $phieu['LoaiPhieu'];

    if ($loaiPhieu === 'Nhập') {
        $stmtFind = $pdo->prepare("
            SELECT id FROM tonkho
            WHERE MaKho = :kho AND MaHang = :hang AND TrangThai = :tt
            ORDER BY id ASC
            LIMIT 1
            FOR UPDATE
        ");
        $stmtUpd = $pdo->prepare("UPDATE tonkho SET SoLuong = SoLuong + :sl WHERE id = :id");
        $stmtIns = $pdo->prepare("
            INSERT INTO tonkho (MaKho, MaHang, MaViTri, TrangThai, SoLuong)
            VALUES (:kho, :hang, NULL, :tt, :sl)
        ");

        foreach ($items as $it) {
            $sl = (int)$it['SoLuong'];
            if ($sl <= 0) {
                continue;
            }
            $tt = ($it['TrangThai'] === 'Bị Lỗi') ? 'Bị Lỗi' : 'Bình Thường';
            $stmtFind->execute([':kho' => $maKho, ':hang' => $it['MaHang'], ':tt' => $tt]);
            $rowId = $stmtFind->fetchColumn();
            if ($rowId) {
                $stmtUpd->execute([':sl' => $sl, ':id' => (int)$rowId]);
            } else {
                $stmtIns->execute([':kho' => $maKho, ':hang' => $it['MaHang'], ':tt' => $tt, ':sl' => $sl]);
            }
        }
        return;
    }

    $stmtSelect = $pdo->prepare("
        SELECT id, SoLuong FROM tonkho
        WHERE MaKho = :kho AND MaHang = :hang AND TrangThai = :tt AND SoLuong > 0
        ORDER BY id ASC
        FOR UPDATE
    ");
    $stmtSub = $pdo->prepare("UPDATE tonkho SET SoLuong = SoLuong - :tru WHERE id = :id");

    foreach ($items as $it) {
        $canXuat = (int)$it['SoLuong'];
        if ($canXuat <= 0) {
            continue;
        }
        $tt = ($it['TrangThai'] === 'Bị Lỗi') ? 'Bị Lỗi' : 'Bình Thường';
        $stmtSelect->execute([':kho' => $maKho, ':hang' => $it['MaHang'], ':tt' => $tt]);
        $rows = $stmtSelect->fetchAll(PDO::FETCH_ASSOC);

        $tongCon = 0;
        foreach ($rows as $r) {
            $tongCon += (int)$r['SoLuong'];
        }
        if ($tongCon < $canXuat) {
            throw new RuntimeException(
                "Số lượng tồn kho không đủ để thực hiện xuất trả (mã {$it['MaHang']} tại kho {$maKho}: cần {$canXuat}, còn {$tongCon})."
            );
        }

        $conLai = $canXuat;
        foreach ($rows as $r) {
            if ($conLai <= 0) {
                break;
            }
            $coSan = (int)$r['SoLuong'];
            $tru = min($conLai, $coSan);
            $stmtSub->execute([':tru' => $tru, ':id' => (int)$r['id']]);
            $conLai -= $tru;
        }
    }
}

function pheDuyetTrongGiaoDich(PDO $pdo, string $maPhieu, int $userId): void
{
    $stmtLock = $pdo->prepare("SELECT * FROM phieukho WHERE MaPhieu = :ma FOR UPDATE");
    $stmtLock->execute([':ma' => $maPhieu]);
    $phieu = $stmtLock->fetch(PDO::FETCH_ASSOC);

    if (!$phieu) {
        throw new RuntimeException("Không tìm thấy phiếu {$maPhieu}.");
    }
    if ($phieu['TrangThaiDuyet'] !== 'Chờ Phê Duyệt') {
        throw new RuntimeException("Chứng từ đã được xử lý bởi người dùng khác. Vui lòng tải lại danh sách");
    }

    capNhatTonKhoKhiDuyet($pdo, $phieu);

    $pdo->prepare("
        UPDATE phieukho
        SET TrangThaiDuyet = 'Đã Duyệt',
            NguoiDuyet = :uid,
            NgayDuyet = NOW(),
            LyDoTuChoi = NULL
        WHERE MaPhieu = :ma
    ")->execute([':uid' => $userId, ':ma' => $maPhieu]);

    $pdo->prepare("
        INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung)
        VALUES (:uid, 'Phê duyệt phiếu', 'PhieuKho', :nd)
    ")->execute([
        ':uid' => $userId,
        ':nd'  => "Duyệt phiếu {$maPhieu} và cập nhật tồn kho {$phieu['MaKho']}",
    ]);
}

if ($action === 'approve') {
    if (!canApprove()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Bạn không có quyền phê duyệt phiếu (chỉ Quản trị viên hoặc Quản lý kho).'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $ma = trim((string)($input['ma'] ?? ''));
    if ($ma === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Thiếu mã phiếu cần phê duyệt.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        $pdo->beginTransaction();
        pheDuyetTrongGiaoDich($pdo, $ma, $userId);
        $pdo->commit();

        $saved = layMotPhieuKho($pdo, $ma);
        echo json_encode([
            'ok'      => true,
            'message' => "Phê duyệt thành công",
            'phieu'   => $saved,
            'thongKe'     => layThongKeTongQuan($pdo, 'thang'),
            'danhMucHang' => layDanhMucHang($pdo),
            'duLieuMenu'  => layDuLieuMenu($pdo),
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($action === 'reject') {
    if (!canApprove()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Bạn không có quyền từ chối phiếu.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $ma = trim((string)($input['ma'] ?? ''));
    $lyDoTuChoi = trim((string)($input['lyDoTuChoi'] ?? ''));

    if ($lyDoTuChoi === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Vui lòng nhập lý do từ chối phê duyệt'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        $pdo->beginTransaction();
        $stmtLock = $pdo->prepare("SELECT TrangThaiDuyet FROM phieukho WHERE MaPhieu = :ma FOR UPDATE");
        $stmtLock->execute([':ma' => $ma]);
        $trangThai = $stmtLock->fetchColumn();

        if ($trangThai === false) {
            throw new RuntimeException("Không tìm thấy phiếu {$ma}.");
        }
        if ($trangThai !== 'Chờ Phê Duyệt') {
            throw new RuntimeException("Chứng từ đã được xử lý bởi người dùng khác. Vui lòng tải lại danh sách");
        }

        $pdo->prepare("
            UPDATE phieukho
            SET TrangThaiDuyet = 'Từ Chối',
                NguoiDuyet = :uid,
                NgayDuyet = NOW(),
                LyDoTuChoi = :lydo
            WHERE MaPhieu = :ma
        ")->execute([
            ':uid'  => $userId,
            ':lydo' => $lyDoTuChoi,
            ':ma'   => $ma,
        ]);

        $pdo->prepare("
            INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung)
            VALUES (:uid, 'Từ chối phiếu', 'PhieuKho', :nd)
        ")->execute([
            ':uid' => $userId,
            ':nd'  => "Từ chối phiếu {$ma}: {$lyDoTuChoi}",
        ]);

        $pdo->commit();

        $saved = layMotPhieuKho($pdo, $ma);
        echo json_encode([
            'ok'      => true,
            'message' => "Đã từ chối phiếu {$ma}.",
            'phieu'   => $saved,
            'thongKe'     => layThongKeTongQuan($pdo, 'thang'),
            'danhMucHang' => layDanhMucHang($pdo),
            'duLieuMenu'  => layDuLieuMenu($pdo),
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($action === 'delete') {
    $ma = trim((string)($input['ma'] ?? ''));
    if ($ma === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Thiếu mã phiếu cần xóa.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        $pdo->beginTransaction();
        $stmtCheck = $pdo->prepare("SELECT TrangThaiDuyet FROM phieukho WHERE MaPhieu = :ma FOR UPDATE");
        $stmtCheck->execute([':ma' => $ma]);
        $tt = $stmtCheck->fetchColumn();

        if ($tt === false) {
            throw new RuntimeException("Không tìm thấy phiếu {$ma}.");
        }
        if ($tt === 'Đã Duyệt') {
            throw new RuntimeException("Phiếu {$ma} đã được duyệt, không thể xóa.");
        }

        $pdo->prepare("DELETE FROM phieukho WHERE MaPhieu = :ma")->execute([':ma' => $ma]);
        $pdo->prepare("
            INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung)
            VALUES (:uid, 'Xóa phiếu kho', 'PhieuKho', :nd)
        ")->execute([':uid' => $userId, ':nd' => "Xóa phiếu {$ma}"]);

        $pdo->commit();
        echo json_encode([
            'ok'      => true,
            'message' => "Đã xóa phiếu {$ma}.",
            'thongKe'     => layThongKeTongQuan($pdo, 'thang'),
            'danhMucHang' => layDanhMucHang($pdo),
            'duLieuMenu'  => layDuLieuMenu($pdo),
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($action === 'save') {
    $ma        = trim((string)($input['ma'] ?? ''));
    $loaiPhieu = trim((string)($input['loaiPhieu'] ?? 'Xuất'));
    $maKho     = trim((string)($input['maKho'] ?? ''));
    $maKhoNhan = trim((string)($input['maKhoNhan'] ?? ''));
    $nghiepVu  = trim((string)($input['nghiepVu'] ?? ''));
    $maNguon   = trim((string)($input['maNguon'] ?? ''));
    $maNvbh    = trim((string)($input['maNvbh'] ?? ''));
    $maLenh    = trim((string)($input['maLenh'] ?? ''));
    $sdt       = trim((string)($input['sdt'] ?? ''));
    $diaChi    = trim((string)($input['diaChi'] ?? ''));
    $lyDo      = trim((string)($input['lyDo'] ?? ''));
    $ds        = $input['ds'] ?? [];
    $duyetNgay = !empty($input['duyetNgay']);

    if (!in_array($loaiPhieu, ['Nhập', 'Xuất'], true)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Loại phiếu phải là Nhập hoặc Xuất.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $nghiepVuHopLe = ($loaiPhieu === 'Nhập')
        ? ['nhap_ncc', 'nhap_dieu_chuyen', 'nhap_tra_lai_nvbh']
        : ['xuat_hoan_ncc', 'xuat_dieu_chuyen', 'xuat_nvbh'];

    if ($nghiepVu === '') {
        $nghiepVu = $nghiepVuHopLe[0];
    }
    if (!in_array($nghiepVu, $nghiepVuHopLe, true)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Nghiệp vụ không khớp với loại phiếu.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($maKho === '' || !is_array($ds) || count($ds) === 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Vui lòng chọn kho và thêm ít nhất một hàng hóa.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (in_array($nghiepVu, ['nhap_ncc', 'xuat_hoan_ncc'], true) && $maNguon === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Vui lòng chọn nhà cung cấp'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($nghiepVu === 'xuat_dieu_chuyen') {
        if ($maKhoNhan === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Vui lòng chọn kho nhận điều chuyển.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($maKhoNhan === $maKho) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Kho nhận phải khác kho xuất'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($lyDo === '') {
            $lyDo = "Điều chuyển sang kho {$maKhoNhan}";
        } elseif (strpos($lyDo, $maKhoNhan) === false) {
            $lyDo .= " (Kho nhận: {$maKhoNhan})";
        }
    }

    if (in_array($nghiepVu, ['xuat_nvbh', 'nhap_tra_lai_nvbh'], true)) {
        if ($maNvbh === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Nhân viên không tồn tại hoặc đã ngừng hoạt động trong danh mục'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $chkNv = $pdo->prepare("SELECT COUNT(*) FROM nhanvienbanhang WHERE MaNvbh = :nv");
        $chkNv->execute([':nv' => $maNvbh]);
        if ((int)$chkNv->fetchColumn() === 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Nhân viên không tồn tại hoặc đã ngừng hoạt động trong danh mục'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $coNhapThieu = false;
    foreach ($ds as $item) {
        $slGoc = isset($item['slGoc']) ? (int)$item['slGoc'] : null;
        $sl = max(1, (int)($item['sl'] ?? 1));
        if ($slGoc !== null && $sl < $slGoc) {
            $coNhapThieu = true;
            if (trim((string)($item['ghiChu'] ?? '')) === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'message' => 'Vui lòng nhập ghi chú cho mặt hàng giao thiếu (VD: Giao thiếu).'], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }
    if ($coNhapThieu && strpos($lyDo, '[Nhập thiếu]') === false) {
        $lyDo = trim("[Nhập thiếu] " . $lyDo);
    }

    if ($duyetNgay && !canApprove()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Chỉ Quản trị viên hoặc Quản lý kho mới có quyền phê duyệt ngay.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $maNguonParam = $maNguon !== '' ? $maNguon : null;
    $maNvbhParam  = $maNvbh !== '' ? $maNvbh : null;
    $maLenhParam  = $maLenh !== '' ? $maLenh : null;

    try {
        if ($loaiPhieu === 'Xuất') {
            kiemTraDuTonKho($pdo, $maKho, $ds);
        }

        $pdo->beginTransaction();

        if ($ma === '') {
            $ma = taoMaPhieuMoi($pdo, $loaiPhieu);
            $pdo->prepare("
                INSERT INTO phieukho
                    (MaPhieu, LoaiPhieu, NghiepVu, MaKho, MaNguon, MaNvbh, MaLenh, SoDienThoai, DiaChi, LyDo, TongTien, TrangThaiDuyet, NguoiLap)
                VALUES
                    (:ma, :loai, :nv, :kho, :nguon, :nvbh, :lenh, :sdt, :diachi, :lydo, 0, 'Chờ Phê Duyệt', :uid)
            ")->execute([
                ':ma'     => $ma,
                ':loai'   => $loaiPhieu,
                ':nv'     => $nghiepVu,
                ':kho'    => $maKho,
                ':nguon'  => $maNguonParam,
                ':nvbh'   => $maNvbhParam,
                ':lenh'   => $maLenhParam,
                ':sdt'    => $sdt,
                ':diachi' => $diaChi,
                ':lydo'   => $lyDo,
                ':uid'    => $userId,
            ]);
            $hanhDong = ($loaiPhieu === 'Nhập') ? 'Lập phiếu nhập' : 'Lập phiếu xuất';
        } else {
            $stmtCur = $pdo->prepare("SELECT LoaiPhieu, TrangThaiDuyet FROM phieukho WHERE MaPhieu = :ma FOR UPDATE");
            $stmtCur->execute([':ma' => $ma]);
            $cur = $stmtCur->fetch(PDO::FETCH_ASSOC);
            if (!$cur) {
                throw new RuntimeException("Không tìm thấy phiếu {$ma}.");
            }
            if ($cur['TrangThaiDuyet'] === 'Đã Duyệt') {
                throw new RuntimeException("Phiếu {$ma} đã được phê duyệt, không thể chỉnh sửa.");
            }
            $loaiPhieu = $cur['LoaiPhieu'];

            $pdo->prepare("
                UPDATE phieukho
                SET NghiepVu = :nv,
                    MaKho = :kho,
                    MaNguon = :nguon,
                    MaNvbh = :nvbh,
                    MaLenh = :lenh,
                    SoDienThoai = :sdt,
                    DiaChi = :diachi,
                    LyDo = :lydo,
                    TrangThaiDuyet = 'Chờ Phê Duyệt',
                    LyDoTuChoi = NULL
                WHERE MaPhieu = :ma
            ")->execute([
                ':nv'     => $nghiepVu,
                ':kho'    => $maKho,
                ':nguon'  => $maNguonParam,
                ':nvbh'   => $maNvbhParam,
                ':lenh'   => $maLenhParam,
                ':sdt'    => $sdt,
                ':diachi' => $diaChi,
                ':lydo'   => $lyDo,
                ':ma'     => $ma,
            ]);

            $pdo->prepare("DELETE FROM phieukhochitiet WHERE MaPhieu = :ma")->execute([':ma' => $ma]);
            $hanhDong = ($loaiPhieu === 'Nhập') ? 'Cập nhật phiếu nhập' : 'Cập nhật phiếu xuất';
        }

        $stmtCt = $pdo->prepare("
            INSERT INTO phieukhochitiet (MaPhieu, MaHang, DonViTinh, TrangThai, DonGia, SoLuong, ChietKhau)
            VALUES (:maPhieu, :maHang, :dvt, :tt, :gia, :sl, :ck)
        ");

        foreach ($ds as $item) {
            $maHang = trim((string)($item['ma'] ?? ''));
            if ($maHang === '') {
                continue;
            }
            $dvt = trim((string)($item['dvt'] ?? ''));
            $tt  = (($item['trangThai'] ?? '') === 'Bị Lỗi') ? 'Bị Lỗi' : 'Bình Thường';
            $gia = max(0, (float)($item['gia'] ?? 0));
            $sl  = max(1, (int)($item['sl'] ?? 1));
            $ck  = max(0, min(100, (float)($item['ck'] ?? 0)));

            $stmtCt->execute([
                ':maPhieu' => $ma,
                ':maHang'  => $maHang,
                ':dvt'     => $dvt,
                ':tt'      => $tt,
                ':gia'     => $gia,
                ':sl'      => $sl,
                ':ck'      => $ck,
            ]);
        }

        $pdo->prepare("
            UPDATE phieukho p
            SET p.TongTien = COALESCE((SELECT SUM(ct.ThanhTien) FROM phieukhochitiet ct WHERE ct.MaPhieu = p.MaPhieu), 0)
            WHERE p.MaPhieu = :ma
        ")->execute([':ma' => $ma]);

        $pdo->prepare("
            INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung)
            VALUES (:uid, :hd, 'PhieuKho', :nd)
        ")->execute([
            ':uid' => $userId,
            ':hd'  => $hanhDong,
            ':nd'  => "{$hanhDong} {$ma}" . ($coNhapThieu ? ' (Nhập thiếu)' : ''),
        ]);

        if ($duyetNgay && canApprove()) {
            pheDuyetTrongGiaoDich($pdo, $ma, $userId);
        }

        $pdo->commit();

        $saved = layMotPhieuKho($pdo, $ma);
        $msgMap = [
            'xuat_hoan_ncc'     => "Phiếu xuất kho đã được gửi và đang chờ phê duyệt ({$ma})",
            'nhap_ncc'          => "Tạo phiếu nhập kho thành công ({$ma})",
            'xuat_dieu_chuyen'  => "Tạo phiếu xuất kho nội bộ thành công ({$ma})",
            'nhap_dieu_chuyen'  => "Tạo phiếu nhập kho nội bộ thành công ({$ma})",
            'xuat_nvbh'         => "Tạo phiếu xuất kho thành công ({$ma})",
            'nhap_tra_lai_nvbh' => "Thu hồi hàng hóa thành công ({$ma})",
        ];
        $msg = $duyetNgay
            ? "Lưu và phê duyệt phiếu {$ma} thành công!"
            : ($msgMap[$nghiepVu] ?? "Phiếu kho {$ma} đã được gửi và đang chờ phê duyệt");

        echo json_encode([
            'ok'      => true,
            'message' => $msg,
            'phieu'   => $saved,
            'thongKe'     => layThongKeTongQuan($pdo, 'thang'),
            'danhMucHang' => layDanhMucHang($pdo),
            'duLieuMenu'  => layDuLieuMenu($pdo),
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'message' => 'Hành động không được hỗ trợ.'], JSON_UNESCAPED_UNICODE);
