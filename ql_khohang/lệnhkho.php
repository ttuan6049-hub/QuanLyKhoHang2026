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

function layCotBang(PDO $pdo, string $table): array
{
    $cols = [];
    foreach (truyVanAnToan($pdo, "SHOW COLUMNS FROM `{$table}`") as $r) {
        if (!empty($r['Field'])) {
            $cols[strtolower($r['Field'])] = $r['Field'];
        }
    }
    return $cols;
}

function coBangChiTietLenh(PDO $pdo): bool
{
    return !empty(truyVanAnToan($pdo, "SHOW TABLES LIKE 'lenhdieuchuyenchitiet'"));
}

function taoMaLenhMoi(PDO $pdo, string $loai): string
{
    $prefix = ($loai === 'Nhập') ? 'LN' : 'LX';
    $stmt = $pdo->prepare("
        SELECT COALESCE(MAX(CAST(SUBSTRING(MaLenh, 3) AS UNSIGNED)), 0) AS max_so
        FROM lenhdieuchuyen
        WHERE MaLenh REGEXP :pat
    ");
    $stmt->execute([':pat' => '^' . $prefix . '[0-9]+$']);
    $so = (int)($stmt->fetchColumn() ?: 0) + 1;
    return $prefix . str_pad((string)$so, 3, '0', STR_PAD_LEFT);
}

$cols = layCotBang($pdo, 'lenhdieuchuyen');
$hasDetailTable = coBangChiTietLenh($pdo);

if ($action === 'approve') {
    if (!canApprove()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Bạn không có quyền phê duyệt lệnh.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $ma = trim((string)($input['ma'] ?? ''));
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT TrangThaiDuyet FROM lenhdieuchuyen WHERE MaLenh = :ma FOR UPDATE");
        $stmt->execute([':ma' => $ma]);
        $tt = $stmt->fetchColumn();
        if ($tt === false) throw new RuntimeException("Không tìm thấy lệnh {$ma}.");
        if ($tt !== 'Chờ Phê Duyệt') throw new RuntimeException("Lệnh {$ma} đã được xử lý trước đó.");

        $sets = ["TrangThaiDuyet = 'Đã Duyệt'"];
        $params = [':ma' => $ma];
        if (isset($cols['trangthai'])) $sets[] = "TrangThai = 'Đã duyệt'";
        if (isset($cols['nguoiduyet'])) { $sets[] = "`{$cols['nguoiduyet']}` = :uid"; $params[':uid'] = $userId; }
        if (isset($cols['ngayduyet'])) $sets[] = "`{$cols['ngayduyet']}` = NOW()";
        if (isset($cols['lydotuchoi'])) $sets[] = "`{$cols['lydotuchoi']}` = NULL";

        $pdo->prepare("UPDATE lenhdieuchuyen SET " . implode(', ', $sets) . " WHERE MaLenh = :ma")->execute($params);
        $pdo->prepare("INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung) VALUES (:uid, 'Phê duyệt lệnh', 'LenhDieuChuyen', :nd)")
            ->execute([':uid' => $userId, ':nd' => "Phê duyệt lệnh điều chuyển {$ma}"]);
        $pdo->commit();

        echo json_encode([
            'ok'       => true,
            'message'  => "Đã phê duyệt lệnh {$ma} thành công!",
            'lenhList' => layDanhSachLenhDieuChuyen($pdo),
            'thongBao' => layThongBaoMoiNhat($pdo),
            'nhatKy'   => layDanhSachNhatKy($pdo),
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($action === 'reject') {
    if (!canApprove()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Bạn không có quyền từ chối lệnh.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $ma = trim((string)($input['ma'] ?? ''));
    $lyDoTuChoi = trim((string)($input['lyDoTuChoi'] ?? ''));
    if ($lyDoTuChoi === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Vui lòng nhập lý do từ chối phê duyệt.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT TrangThaiDuyet FROM lenhdieuchuyen WHERE MaLenh = :ma FOR UPDATE");
        $stmt->execute([':ma' => $ma]);
        $tt = $stmt->fetchColumn();
        if ($tt === false) throw new RuntimeException("Không tìm thấy lệnh {$ma}.");
        if ($tt !== 'Chờ Phê Duyệt') throw new RuntimeException("Chỉ có thể từ chối lệnh đang Chờ Phê Duyệt.");

        $sets = ["TrangThaiDuyet = 'Từ Chối'"];
        $params = [':ma' => $ma];
        if (isset($cols['nguoiduyet'])) { $sets[] = "`{$cols['nguoiduyet']}` = :uid"; $params[':uid'] = $userId; }
        if (isset($cols['ngayduyet'])) $sets[] = "`{$cols['ngayduyet']}` = NOW()";
        if (isset($cols['lydotuchoi'])) { $sets[] = "`{$cols['lydotuchoi']}` = :ld"; $params[':ld'] = $lyDoTuChoi; }

        $pdo->prepare("UPDATE lenhdieuchuyen SET " . implode(', ', $sets) . " WHERE MaLenh = :ma")->execute($params);
        $pdo->prepare("INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung) VALUES (:uid, 'Từ chối lệnh', 'LenhDieuChuyen', :nd)")
            ->execute([':uid' => $userId, ':nd' => "Từ chối lệnh {$ma}: {$lyDoTuChoi}"]);
        $pdo->commit();

        echo json_encode([
            'ok'       => true,
            'message'  => "Đã từ chối lệnh {$ma}.",
            'lenhList' => layDanhSachLenhDieuChuyen($pdo),
            'thongBao' => layThongBaoMoiNhat($pdo),
            'nhatKy'   => layDanhSachNhatKy($pdo),
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($action === 'delete') {
    $ma = trim((string)($input['ma'] ?? ''));
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT TrangThaiDuyet FROM lenhdieuchuyen WHERE MaLenh = :ma FOR UPDATE");
        $stmt->execute([':ma' => $ma]);
        $tt = $stmt->fetchColumn();
        if ($tt === false) throw new RuntimeException("Không tìm thấy lệnh {$ma}.");
        if ($tt === 'Đã Duyệt') throw new RuntimeException("Lệnh {$ma} đã duyệt, không thể xóa.");

        if ($hasDetailTable) {
            $pdo->prepare("DELETE FROM lenhdieuchuyenchitiet WHERE MaLenh = :ma")->execute([':ma' => $ma]);
        }
        $pdo->prepare("DELETE FROM lenhdieuchuyen WHERE MaLenh = :ma")->execute([':ma' => $ma]);
        $pdo->prepare("INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung) VALUES (:uid, 'Xóa lệnh điều chuyển', 'LenhDieuChuyen', :nd)")
            ->execute([':uid' => $userId, ':nd' => "Xóa lệnh {$ma}"]);
        $pdo->commit();

        echo json_encode([
            'ok'       => true,
            'message'  => "Đã xóa lệnh {$ma}.",
            'lenhList' => layDanhSachLenhDieuChuyen($pdo),
            'thongBao' => layThongBaoMoiNhat($pdo),
            'nhatKy'   => layDanhSachNhatKy($pdo),
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($action === 'save') {
    $ma        = trim((string)($input['ma'] ?? ''));
    $loai      = trim((string)($input['loai'] ?? 'Xuất'));
    $maKhoXuat = trim((string)($input['maKhoXuat'] ?? ''));
    $maKhoNhap = trim((string)($input['maKhoNhap'] ?? ''));
    $lyDo      = trim((string)($input['lyDo'] ?? ''));
    $sdt       = trim((string)($input['sdt'] ?? ''));
    $diaChi    = trim((string)($input['diaChi'] ?? ''));
    $ds        = $input['ds'] ?? [];
    $duyetNgay = !empty($input['duyetNgay']);

    if (!in_array($loai, ['Nhập', 'Xuất'], true)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Loại lệnh không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($maKhoXuat === '' || $maKhoNhap === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Vui lòng chọn đầy đủ Kho xuất và Kho nhận.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($maKhoXuat === $maKhoNhap) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Kho nhận phải khác kho xuất.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!is_array($ds) || count($ds) === 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Vui lòng thêm ít nhất một hàng hóa vào lệnh.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $tongTien = 0;
    foreach ($ds as $item) {
        $gia = max(0, (float)($item['gia'] ?? 0));
        $sl  = max(1, (int)($item['sl'] ?? 1));
        $ck  = max(0, min(100, (float)($item['ck'] ?? 0)));
        $tongTien += round($gia * $sl * (1 - $ck / 100));
    }

    if ($loai === 'Xuất') {
        $stmtTon = $pdo->prepare("SELECT COALESCE(SUM(SoLuong), 0) FROM tonkho WHERE MaKho = :kho AND MaHang = :hang AND TrangThai = 'Bình Thường'");
        foreach ($ds as $item) {
            $maHang = trim((string)($item['ma'] ?? ''));
            $sl = max(1, (int)($item['sl'] ?? 1));
            if ($maHang === '') continue;
            $stmtTon->execute([':kho' => $maKhoXuat, ':hang' => $maHang]);
            $ton = (int)$stmtTon->fetchColumn();
            if ($sl > $ton) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'message' => "Số lượng tồn kho không đủ (mã {$maHang} tại kho {$maKhoXuat} còn {$ton})."], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }

    try {
        $pdo->beginTransaction();
        $trangThaiDuyet = ($duyetNgay && canApprove()) ? 'Đã Duyệt' : 'Chờ Phê Duyệt';

        if ($ma === '') {
            $ma = taoMaLenhMoi($pdo, $loai);
            $fields = ['MaLenh', 'Loai', 'MaKhoXuat', 'MaKhoNhap', 'LyDo', 'TrangThaiDuyet'];
            $params = [
                ':ma'    => $ma,
                ':loai'  => $loai,
                ':kx'    => $maKhoXuat,
                ':kn'    => $maKhoNhap,
                ':lydo'  => $lyDo,
                ':ttd'   => $trangThaiDuyet,
            ];
            $placeholders = [':ma', ':loai', ':kx', ':kn', ':lydo', ':ttd'];

            if (isset($cols['trangthai'])) { $fields[] = 'TrangThai'; $placeholders[] = ':tt'; $params[':tt'] = 'Chưa xử lý'; }
            if (isset($cols['nguoilap'])) { $fields[] = "`{$cols['nguoilap']}`"; $placeholders[] = ':uid'; $params[':uid'] = $userId; }
            if (isset($cols['sodienthoai'])) { $fields[] = "`{$cols['sodienthoai']}`"; $placeholders[] = ':sdt'; $params[':sdt'] = $sdt; }
            if (isset($cols['diachi'])) { $fields[] = "`{$cols['diachi']}`"; $placeholders[] = ':dc'; $params[':dc'] = $diaChi; }
            if (isset($cols['tongtien'])) { $fields[] = "`{$cols['tongtien']}`"; $placeholders[] = ':tien'; $params[':tien'] = $tongTien; }
            if ($trangThaiDuyet === 'Đã Duyệt' && isset($cols['nguoiduyet'])) {
                $fields[] = "`{$cols['nguoiduyet']}`"; $placeholders[] = ':nduyet'; $params[':nduyet'] = $userId;
            }

            $sql = "INSERT INTO lenhdieuchuyen (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $pdo->prepare($sql)->execute($params);
            $hanhDong = "Lập lệnh {$loai}";
        } else {
            $stmtCur = $pdo->prepare("SELECT TrangThaiDuyet FROM lenhdieuchuyen WHERE MaLenh = :ma FOR UPDATE");
            $stmtCur->execute([':ma' => $ma]);
            $curTt = $stmtCur->fetchColumn();
            if ($curTt === false) throw new RuntimeException("Không tìm thấy lệnh {$ma}.");
            if ($curTt === 'Đã Duyệt') throw new RuntimeException("Lệnh {$ma} đã duyệt, không thể chỉnh sửa.");

            $sets = ["MaKhoXuat = :kx", "MaKhoNhap = :kn", "LyDo = :lydo", "TrangThaiDuyet = :ttd"];
            $params = [':kx' => $maKhoXuat, ':kn' => $maKhoNhap, ':lydo' => $lyDo, ':ttd' => $trangThaiDuyet, ':ma' => $ma];
            if (isset($cols['sodienthoai'])) { $sets[] = "`{$cols['sodienthoai']}` = :sdt"; $params[':sdt'] = $sdt; }
            if (isset($cols['diachi'])) { $sets[] = "`{$cols['diachi']}` = :dc"; $params[':dc'] = $diaChi; }
            if (isset($cols['tongtien'])) { $sets[] = "`{$cols['tongtien']}` = :tien"; $params[':tien'] = $tongTien; }
            if (isset($cols['lydotuchoi'])) { $sets[] = "`{$cols['lydotuchoi']}` = NULL"; }

            $pdo->prepare("UPDATE lenhdieuchuyen SET " . implode(', ', $sets) . " WHERE MaLenh = :ma")->execute($params);
            $hanhDong = "Cập nhật lệnh {$loai}";
        }

        if ($hasDetailTable) {
            $ctCols = layCotBang($pdo, 'lenhdieuchuyenchitiet');
            $pdo->prepare("DELETE FROM lenhdieuchuyenchitiet WHERE MaLenh = :ma")->execute([':ma' => $ma]);
            foreach ($ds as $item) {
                $maHang = trim((string)($item['ma'] ?? ''));
                if ($maHang === '') continue;
                $cFields = ['MaLenh', 'MaHang', 'SoLuong'];
                $cVals   = [':ml', ':mh', ':sl'];
                $cParams = [':ml' => $ma, ':mh' => $maHang, ':sl' => max(1, (int)($item['sl'] ?? 1))];
                if (isset($ctCols['donvitinh'])) { $cFields[] = 'DonViTinh'; $cVals[] = ':dvt'; $cParams[':dvt'] = (string)($item['dvt'] ?? ''); }
                if (isset($ctCols['dongia'])) { $cFields[] = 'DonGia'; $cVals[] = ':gia'; $cParams[':gia'] = max(0, (float)($item['gia'] ?? 0)); }
                if (isset($ctCols['chietkhau'])) { $cFields[] = 'ChietKhau'; $cVals[] = ':ck'; $cParams[':ck'] = max(0, (float)($item['ck'] ?? 0)); }
                $pdo->prepare("INSERT INTO lenhdieuchuyenchitiet (" . implode(', ', $cFields) . ") VALUES (" . implode(', ', $cVals) . ")")->execute($cParams);
            }
        }

        $pdo->prepare("INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung) VALUES (:uid, :hd, 'LenhDieuChuyen', :nd)")
            ->execute([':uid' => $userId, ':hd' => $hanhDong, ':nd' => "{$hanhDong} {$ma} ({$maKhoXuat} → {$maKhoNhap})"]);
        $pdo->commit();

        echo json_encode([
            'ok'       => true,
            'message'  => ($trangThaiDuyet === 'Đã Duyệt') ? "Lưu và phê duyệt lệnh {$ma} thành công!" : "Lưu lệnh {$ma} thành công!",
            'lenhList' => layDanhSachLenhDieuChuyen($pdo),
            'thongBao' => layThongBaoMoiNhat($pdo),
            'nhatKy'   => layDanhSachNhatKy($pdo),
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'message' => 'Hành động không hợp lệ.'], JSON_UNESCAPED_UNICODE);