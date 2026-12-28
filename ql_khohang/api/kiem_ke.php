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
    echo json_encode(['ok' => false, 'message' => 'Dữ liệu không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$action = trim((string)($input['action'] ?? ''));
$userId = (int)($_SESSION['id'] ?? 0);

function taoMaBienBanMoi(PDO $pdo): string
{
    $stmt = $pdo->prepare("
        SELECT COALESCE(MAX(CAST(SUBSTRING(MaBienBan, 3) AS UNSIGNED)), 0) AS max_so
        FROM kiemke
        WHERE MaBienBan REGEXP '^KK[0-9]+$'
    ");
    $stmt->execute();
    $so = (int)($stmt->fetchColumn() ?: 0) + 1;
    return 'KK' . str_pad((string)$so, 3, '0', STR_PAD_LEFT);
}

try {
    if (in_array($action,['edit','delete'],true)) {
        $ma=trim((string)($input['ma']??''));
        $pdo->beginTransaction();
        $q=$pdo->prepare('SELECT NguoiKiem,TrangThaiDuyet FROM kiemke WHERE MaBienBan=? FOR UPDATE');
        $q->execute([$ma]);
        $record=$q->fetch(PDO::FETCH_ASSOC);
        if (!$record || $record['TrangThaiDuyet']==='Đã Duyệt' || (!canApprove() && (int)$record['NguoiKiem']!==$userId)) {
            throw new RuntimeException('Không thể thay đổi biên bản này.');
        }
        if($action==='delete'){
            $pdo->prepare('DELETE FROM kiemkechitiet WHERE MaBienBan=?')->execute([$ma]);
            $pdo->prepare('DELETE FROM kiemke WHERE MaBienBan=?')->execute([$ma]);
            $label='Xóa biên bản kiểm kê';
        }else{
            $reason=trim((string)($input['mucDich']??''));
            if($reason==='')throw new RuntimeException('Vui lòng nhập mục đích.');
            $q=$pdo->prepare('SELECT MaHang FROM kiemkechitiet WHERE MaBienBan=? FOR UPDATE');
            $q->execute([$ma]);
            $expected=array_fill_keys($q->fetchAll(PDO::FETCH_COLUMN),true);
            $update=$pdo->prepare('UPDATE kiemkechitiet SET SoLuongKiemKe=?,XuLy=? WHERE MaBienBan=? AND MaHang=?');
            foreach(($input['items']??[]) as $it){
                $code=$it['maHang']??'';
                $qty=filter_var($it['slKiemKe']??null,FILTER_VALIDATE_INT);
                if(!isset($expected[$code])||$qty===false||$qty<0)throw new RuntimeException('Dữ liệu kiểm kê không hợp lệ.');
                unset($expected[$code]);
                $update->execute([$qty,$it['xuLy']??'',$ma,$code]);
            }
            if($expected)throw new RuntimeException('Thiếu chi tiết kiểm kê.');
            $pdo->prepare("UPDATE kiemke SET MucDich=?,TrangThaiDuyet='Chờ Phê Duyệt',NguoiDuyet=NULL,Ngay_duyet=NULL,LyDoTuChoi=NULL WHERE MaBienBan=?")->execute([$reason,$ma]);
            $label='Sửa biên bản kiểm kê';
        }
        $pdo->prepare("INSERT INTO nhatkyhoatdong(NguoiDung,HanhDong,DoiTuong,NoiDung) VALUES(?,?,'KiemKe',?)")->execute([$userId,$label,$label.' '.$ma]);
        $pdo->commit();
        echo json_encode(['ok'=>true,'message'=>$label.' thành công.']);
        exit;
    }


    // UC-08 / TC-08.01 & TC-08.02: Lưu phiếu kiểm kê
    if ($action === 'save') {
        $maKho   = trim((string)($input['maKho'] ?? ''));
        $mucDich = trim((string)($input['mucDich'] ?? 'Kiểm kê định kỳ kho'));
        $items   = $input['items'] ?? [];

        if ($maKho === '') {
            throw new RuntimeException('Vui lòng chọn kho cần kiểm kê.');
        }
        if (!is_array($items) || count($items) === 0) {
            throw new RuntimeException('Không có mặt hàng nào để kiểm kê.');
        }

        foreach ($items as $it) {
            if (!isset($it['slKiemKe']) || $it['slKiemKe'] === null || $it['slKiemKe'] === '') {
                throw new RuntimeException('Có mặt hàng chưa được nhập số lượng kiểm đếm');
            }
        }

        $pdo->beginTransaction();
        $maBienBan = taoMaBienBanMoi($pdo);

        $pdo->prepare("
            INSERT INTO kiemke (MaBienBan, MaKho, NgayKiem, MucDich, TrangThaiDuyet, NguoiKiem)
            VALUES (:ma, :kho, CURDATE(), :md, 'Chờ Phê Duyệt', :uid)
        ")->execute([
            ':ma'  => $maBienBan,
            ':kho' => $maKho,
            ':md'  => $mucDich !== '' ? $mucDich : 'Kiểm kê định kỳ kho',
            ':uid' => $userId,
        ]);

        $stmtCt = $pdo->prepare("
            INSERT INTO kiemkechitiet (MaBienBan, MaHang, DonViTinh, DonGia, SoLuongHeThong, SoLuongKiemKe, XuLy)
            VALUES (:bb, :mh, :dvt, 0, :slht, :slkk, :xl)
        ");

        foreach ($items as $it) {
            $maHang = trim((string)($it['maHang'] ?? ''));
            if ($maHang === '') {
                continue;
            }
            $slHt = (int)($it['slHeThong'] ?? 0);
            $slKk = max(0, (int)$it['slKiemKe']);
            $cl   = $slKk - $slHt;
            $xl   = trim((string)($it['xuLy'] ?? ($cl === 0 ? 'Khớp sổ sách' : 'Điều chỉnh tồn kho')));

            $stmtCt->execute([
                ':bb'   => $maBienBan,
                ':mh'   => $maHang,
                ':dvt'  => trim((string)($it['dvt'] ?? '')),
                ':slht' => $slHt,
                ':slkk' => $slKk,
                ':xl'   => $xl,
            ]);
        }

        $pdo->prepare("
            INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung)
            VALUES (:uid, 'Lập phiếu kiểm kê', 'KiemKe', :nd)
        ")->execute([
            ':uid' => $userId,
            ':nd'  => "Lập biên bản kiểm kê {$maBienBan} tại kho {$maKho}",
        ]);

        $pdo->commit();
        echo json_encode([
            'ok'      => true,
            'message' => "Đã lưu biên bản kiểm kê {$maBienBan} ở trạng thái Chờ Phê Duyệt.",
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // UC-09 / TC-09.01 & TC-09.03: Phê duyệt kiểm kê -> cập nhật tồn kho theo số thực đếm
    if ($action === 'approve') {
        if (!canApprove()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Bạn không có quyền phê duyệt kiểm kê.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $ma = trim((string)($input['ma'] ?? ''));

        $pdo->beginTransaction();
        $stmtLock = $pdo->prepare("SELECT MaKho, TrangThaiDuyet FROM kiemke WHERE MaBienBan = :ma FOR UPDATE");
        $stmtLock->execute([':ma' => $ma]);
        $kk = $stmtLock->fetch(PDO::FETCH_ASSOC);

        if (!$kk) {
            throw new RuntimeException("Không tìm thấy biên bản {$ma}.");
        }
        if ($kk['TrangThaiDuyet'] !== 'Chờ Phê Duyệt') {
            throw new RuntimeException("Chứng từ đã được xử lý bởi người dùng khác. Vui lòng tải lại danh sách");
        }

        $maKho = $kk['MaKho'];
        $stmtItems = $pdo->prepare("SELECT MaHang, SoLuongKiemKe FROM kiemkechitiet WHERE MaBienBan = :ma");
        $stmtItems->execute([':ma' => $ma]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        $stmtFind = $pdo->prepare("
            SELECT id FROM tonkho
            WHERE MaKho = :kho AND MaHang = :hang AND TrangThai = 'Bình Thường'
            ORDER BY id ASC
            LIMIT 1
            FOR UPDATE
        ");
        $stmtUpd = $pdo->prepare("UPDATE tonkho SET SoLuong = :sl WHERE id = :id");
        $stmtZeroRest = $pdo->prepare("
            UPDATE tonkho SET SoLuong = 0
            WHERE MaKho = :kho AND MaHang = :hang AND TrangThai = 'Bình Thường' AND id <> :id
        ");
        $stmtIns = $pdo->prepare("
            INSERT INTO tonkho (MaKho, MaHang, MaViTri, TrangThai, SoLuong)
            VALUES (:kho, :hang, NULL, 'Bình Thường', :sl)
        ");

        foreach ($items as $it) {
            $slKk = max(0, (int)$it['SoLuongKiemKe']);
            $stmtFind->execute([':kho' => $maKho, ':hang' => $it['MaHang']]);
            $rowId = $stmtFind->fetchColumn();
            if ($rowId) {
                $stmtUpd->execute([':sl' => $slKk, ':id' => (int)$rowId]);
                $stmtZeroRest->execute([':kho' => $maKho, ':hang' => $it['MaHang'], ':id' => (int)$rowId]);
            } else {
                $stmtIns->execute([':kho' => $maKho, ':hang' => $it['MaHang'], ':sl' => $slKk]);
            }
        }

        $pdo->prepare("
            UPDATE kiemke
            SET TrangThaiDuyet = 'Đã Duyệt',
                NguoiDuyet = :uid,
                Ngay_duyet = NOW(),
                LyDoTuChoi = NULL
            WHERE MaBienBan = :ma
        ")->execute([':uid' => $userId, ':ma' => $ma]);

        $pdo->prepare("
            INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung)
            VALUES (:uid, 'Phê duyệt kiểm kê', 'KiemKe', :nd)
        ")->execute([
            ':uid' => $userId,
            ':nd'  => "Phê duyệt biên bản kiểm kê {$ma} và điều chỉnh tồn kho {$maKho}",
        ]);

        $pdo->commit();
        echo json_encode(['ok' => true, 'message' => "Phê duyệt thành công biên bản {$ma}!"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // UC-09 / TC-09.02 & TC-09.04: Từ chối kiểm kê
    if ($action === 'reject') {
        if (!canApprove()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Bạn không có quyền từ chối kiểm kê.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $ma = trim((string)($input['ma'] ?? ''));
        $lyDoTuChoi = trim((string)($input['lyDoTuChoi'] ?? ''));
        if ($lyDoTuChoi === '') {
            throw new RuntimeException('Vui lòng nhập lý do từ chối phê duyệt');
        }

        $pdo->beginTransaction();
        $stmtLock = $pdo->prepare("SELECT TrangThaiDuyet FROM kiemke WHERE MaBienBan = :ma FOR UPDATE");
        $stmtLock->execute([':ma' => $ma]);
        $tt = $stmtLock->fetchColumn();

        if ($tt === false) {
            throw new RuntimeException("Không tìm thấy biên bản {$ma}.");
        }
        if ($tt !== 'Chờ Phê Duyệt') {
            throw new RuntimeException("Chứng từ đã được xử lý bởi người dùng khác. Vui lòng tải lại danh sách");
        }

        $pdo->prepare("
            UPDATE kiemke
            SET TrangThaiDuyet = 'Từ Chối',
                NguoiDuyet = :uid,
                Ngay_duyet = NOW(),
                LyDoTuChoi = :ld
            WHERE MaBienBan = :ma
        ")->execute([':uid' => $userId, ':ld' => $lyDoTuChoi, ':ma' => $ma]);

        $pdo->prepare("
            INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung)
            VALUES (:uid, 'Từ chối kiểm kê', 'KiemKe', :nd)
        ")->execute([
            ':uid' => $userId,
            ':nd'  => "Từ chối biên bản {$ma}: {$lyDoTuChoi}",
        ]);

        $pdo->commit();
        echo json_encode(['ok' => true, 'message' => "Đã từ chối biên bản {$ma}."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new RuntimeException('Hành động không được hỗ trợ.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
