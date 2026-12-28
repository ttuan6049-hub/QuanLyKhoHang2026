<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/kho_data.php';

requireLoginApi();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD']==='GET' && isset($_GET['photo'])) {
    if(!canApprove()){http_response_code(403);exit;}
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    if($pdo->query("SHOW TABLES LIKE 'anhhanghoa'")->fetchColumn()){
        $stmt=$pdo->prepare("SELECT Anh FROM anhhanghoa WHERE MaHang=?");
        $stmt->execute([(string)$_GET['photo']]);
        $image=$stmt->fetchColumn();
        if($image!==false){header('Content-Type: image/jpeg');echo $image;exit;}
    }
    http_response_code(204);exit;
}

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

$entity = trim((string)($input['entity'] ?? ''));
$action = trim((string)($input['action'] ?? ''));
$userId = (int)($_SESSION['id'] ?? 0);

function ghiNhatKy(PDO $pdo, int $uid, string $hanhDong, string $doiTuong, string $noiDung): void
{
    $pdo->prepare("
        INSERT INTO nhatkyhoatdong (NguoiDung, HanhDong, DoiTuong, NoiDung)
        VALUES (:uid, :hd, :dt, :nd)
    ")->execute([':uid' => $uid, ':hd' => $hanhDong, ':dt' => $doiTuong, ':nd' => $noiDung]);
}

function kiemTraSdtHopLe(string $sdt): bool
{
    return $sdt === '' || (bool)preg_match('/^0[0-9]{8,10}$/', $sdt);
}

function kiemTraEmailHopLe(string $email): bool
{
    return $email === '' || (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
}

try {
    // 1. Báo cáo Xuất - Nhập - Tồn động theo kỳ (UC-12)
    if ($entity === 'bc-xuat-nhap-ton' && $action === 'filter') {
        $ky = trim((string)($input['ky'] ?? ''));
        if ($ky === '') {
            throw new RuntimeException('Vui lòng chọn kỳ báo cáo cần xem');
        }
        $nam = date('Y');
        $thang = date('m');
        if ($ky === 'thang') {
            $tu = "{$nam}-{$thang}-01";
            $den = date('Y-m-t');
        } elseif ($ky === 'quy') {
            $q = (int)ceil((int)$thang / 3);
            $mStart = str_pad((string)(($q - 1) * 3 + 1), 2, '0', STR_PAD_LEFT);
            $mEnd   = str_pad((string)($q * 3), 2, '0', STR_PAD_LEFT);
            $tu  = "{$nam}-{$mStart}-01";
            $den = date('Y-m-t', strtotime("{$nam}-{$mEnd}-01"));
        } else {
            $tu  = "{$nam}-01-01";
            $den = "{$nam}-12-31";
        }
        $rows = truyVanAnToan($pdo, "CALL SpBaoCaoTonKho(:tu, :den)", [':tu' => $tu, ':den' => $den]);
        echo json_encode(['ok' => true, 'rows' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. UC-13: Quản lý Nguồn hàng xuất-nhập
    if ($entity === 'nguon-hang') {
        if ($action === 'save') {
            $isEdit = !empty($input['isEdit']);
            $ma     = trim((string)($input['ma'] ?? ''));
            $ten    = trim((string)($input['ten'] ?? ''));
            $loai   = trim((string)($input['loai'] ?? 'Nhà cung cấp'));
            $sdt    = trim((string)($input['sdt'] ?? ''));
            $email  = trim((string)($input['email'] ?? ''));
            $dc     = trim((string)($input['diaChi'] ?? ''));

            if ($ma === '' || $ten === '') {
                throw new RuntimeException('Vui lòng nhập đầy đủ thông tin bắt buộc');
            }
            if (!kiemTraSdtHopLe($sdt)) {
                throw new RuntimeException('Số điện thoại không đúng định dạng');
            }
            if (!kiemTraEmailHopLe($email)) {
                throw new RuntimeException('Email không đúng định dạng');
            }

            if (!$isEdit) {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM nguonhang WHERE MaNguon = :ma");
                $chk->execute([':ma' => $ma]);
                if ((int)$chk->fetchColumn() > 0) {
                    throw new RuntimeException('Mã nguồn hàng đã tồn tại. Vui lòng nhập mã khác');
                }
                $pdo->prepare("INSERT INTO nguonhang (MaNguon, TenNguon, LoaiNguon, SoDienThoai, DiaChi) VALUES (:ma, :ten, :loai, :sdt, :dc)")
                    ->execute([':ma' => $ma, ':ten' => $ten, ':loai' => $loai, ':sdt' => $sdt, ':dc' => $dc]);
                ghiNhatKy($pdo, $userId, 'Thêm nguồn hàng', 'NguonHang', "Thêm nguồn hàng {$ma} - {$ten}");
                $msg = 'Thêm nguồn hàng thành công';
            } else {
                $pdo->prepare("UPDATE nguonhang SET TenNguon = :ten, LoaiNguon = :loai, SoDienThoai = :sdt, DiaChi = :dc WHERE MaNguon = :ma")
                    ->execute([':ma' => $ma, ':ten' => $ten, ':loai' => $loai, ':sdt' => $sdt, ':dc' => $dc]);
                ghiNhatKy($pdo, $userId, 'Cập nhật nguồn hàng', 'NguonHang', "Cập nhật nguồn hàng {$ma}");
                $msg = 'Cập nhật nguồn hàng thành công';
            }
            echo json_encode(['ok' => true, 'message' => $msg, 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'delete') {
            $ma = trim((string)($input['id'] ?? ''));
            $used1 = (int)$pdo->query("SELECT COUNT(*) FROM phieukho WHERE MaNguon = " . $pdo->quote($ma))->fetchColumn();
            $used2 = (int)$pdo->query("SELECT COUNT(*) FROM hopdong WHERE MaNguon = " . $pdo->quote($ma))->fetchColumn();
            if ($used1 > 0 || $used2 > 0) {
                throw new RuntimeException('Không thể xóa nguồn hàng đang được sử dụng trong chứng từ');
            }
            $pdo->prepare("DELETE FROM nguonhang WHERE MaNguon = :ma")->execute([':ma' => $ma]);
            ghiNhatKy($pdo, $userId, 'Xóa nguồn hàng', 'NguonHang', "Xóa nguồn hàng {$ma}");
            echo json_encode(['ok' => true, 'message' => "Đã xóa nguồn hàng {$ma}.", 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // 3. UC-14: Quản lý Danh mục hàng hóa
    if ($entity === 'hang-hoa') {
        if(!canApprove()) throw new RuntimeException('Không đủ quyền quản lý hàng hóa.');
        if ($action === 'save') {
            $photo=null;
            if(isset($input['photo'])){
                $photo=base64_decode((string)$input['photo'],true);
                $info=$photo ? @getimagesizefromstring($photo) : false;
                if(!$info || strlen($photo)>1500000 || $info[2]!==IMAGETYPE_JPEG || max($info[0],$info[1])>900)
                    throw new RuntimeException('Ảnh sản phẩm không hợp lệ.');
                $pdo->exec("CREATE TABLE IF NOT EXISTS anhhanghoa (MaHang VARCHAR(20) PRIMARY KEY, Anh MEDIUMBLOB NOT NULL, FOREIGN KEY (MaHang) REFERENCES hanghoa(MaHang) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            }
            $pdo->beginTransaction();
            $isEdit = !empty($input['isEdit']);
            $ma     = trim((string)($input['ma'] ?? ''));
            $ten    = trim((string)($input['ten'] ?? ''));
            $maVach = trim((string)($input['maVach'] ?? ''));
            $loai   = trim((string)($input['loai'] ?? ''));
            $dvtTen = trim((string)($input['dvt'] ?? ''));

            if ($ma === '' || $ten === '' || $loai === '' || $dvtTen === '') {
                throw new RuntimeException('Vui lòng nhập đầy đủ thông tin sản phẩm');
            }

            $stmtDvt = $pdo->prepare("SELECT MaDVT FROM donvitinh WHERE TenDVT = :ten LIMIT 1");
            $stmtDvt->execute([':ten' => $dvtTen]);
            $maDvt = $stmtDvt->fetchColumn();
            if (!$maDvt) {
                $maDvt = 'DVT' . rand(100, 999);
                $pdo->prepare("INSERT INTO donvitinh (MaDVT, TenDVT) VALUES (:m, :t)")->execute([':m' => $maDvt, ':t' => $dvtTen]);
            }

            if (!$isEdit) {
                if ($maVach !== '') {
                    $chkMv = $pdo->prepare("SELECT COUNT(*) FROM hanghoa WHERE MaVach = :mv");
                    $chkMv->execute([':mv' => $maVach]);
                    if ((int)$chkMv->fetchColumn() > 0) {
                        throw new RuntimeException('Mã vạch sản phẩm đã tồn tại. Vui lòng kiểm tra lại');
                    }
                }
                $pdo->prepare("INSERT INTO hanghoa (MaHang, TenHang, MaVach, LoaiSanPham, MaDVT) VALUES (:ma, :ten, :mv, :loai, :dvt)")
                    ->execute([':ma' => $ma, ':ten' => $ten, ':mv' => $maVach, ':loai' => $loai, ':dvt' => $maDvt]);
                ghiNhatKy($pdo, $userId, 'Thêm sản phẩm', 'HangHoa', "Thêm sản phẩm {$ma} - {$ten}");
                $msg = 'Thêm sản phẩm thành công';
            } else {
                $chkExist = $pdo->prepare("SELECT COUNT(*) FROM hanghoa WHERE MaHang = :ma");
                $chkExist->execute([':ma' => $ma]);
                if ((int)$chkExist->fetchColumn() === 0) {
                    throw new RuntimeException('Sản phẩm không tồn tại hoặc đã bị xóa');
                }
                if ($maVach !== '') {
                    $chkMv = $pdo->prepare("SELECT COUNT(*) FROM hanghoa WHERE MaVach = :mv AND MaHang <> :ma");
                    $chkMv->execute([':mv' => $maVach, ':ma' => $ma]);
                    if ((int)$chkMv->fetchColumn() > 0) {
                        throw new RuntimeException('Mã vạch sản phẩm đã tồn tại. Vui lòng kiểm tra lại');
                    }
                }
                $pdo->prepare("UPDATE hanghoa SET TenHang = :ten, MaVach = :mv, LoaiSanPham = :loai, MaDVT = :dvt WHERE MaHang = :ma")
                    ->execute([':ma' => $ma, ':ten' => $ten, ':mv' => $maVach, ':loai' => $loai, ':dvt' => $maDvt]);
                ghiNhatKy($pdo, $userId, 'Cập nhật sản phẩm', 'HangHoa', "Cập nhật sản phẩm {$ma}");
                $msg = 'Cập nhật sản phẩm thành công';
            }
            if($photo!==null){
                $pdo->prepare("INSERT INTO anhhanghoa(MaHang,Anh) VALUES(?,?) ON DUPLICATE KEY UPDATE Anh=VALUES(Anh)")->execute([$ma,$photo]);
            }
            $pdo->commit();
            echo json_encode(['ok' => true, 'message' => $msg, 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'delete') {
            $ma = trim((string)($input['id'] ?? ''));
            $used = (int)$pdo->query("SELECT COUNT(*) FROM phieukhochitiet WHERE MaHang = " . $pdo->quote($ma))->fetchColumn();
            if ($used > 0) {
                throw new RuntimeException('Không thể xóa sản phẩm đang được sử dụng trong chứng từ');
            }
            $pdo->prepare("DELETE FROM hanghoa WHERE MaHang = :ma")->execute([':ma' => $ma]);
            ghiNhatKy($pdo, $userId, 'Xóa sản phẩm', 'HangHoa', "Xóa sản phẩm {$ma}");
            echo json_encode(['ok' => true, 'message' => "Đã xóa sản phẩm {$ma}.", 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // 4. UC-15: Quản lý danh mục Hợp đồng
    if ($entity === 'hop-dong') {
        if ($action === 'save') {
            $isEdit  = !empty($input['isEdit']);
            $maHd    = trim((string)($input['ma'] ?? ''));
            $maNguon = trim((string)($input['maNguon'] ?? ''));
            $loaiHd  = trim((string)($input['loai'] ?? 'Cung ứng'));
            $ngayKy  = trim((string)($input['ngayBatDau'] ?? ''));
            $hetHan  = trim((string)($input['ngayKetThuc'] ?? ''));
            $maHang  = trim((string)($input['maHangCamKet'] ?? ''));
            $ghiChu  = trim((string)($input['ghiChu'] ?? ''));

            if ($maHd === '' || $maNguon === '' || $ngayKy === '' || $hetHan === '') {
                throw new RuntimeException('Vui lòng nhập đầy đủ thông tin hợp đồng');
            }
            if ($hetHan < $ngayKy) {
                throw new RuntimeException('Thời hạn hợp đồng không hợp lệ. Ngày kết thúc phải sau ngày ký');
            }
            if (!$isEdit && $maHang === '') {
                throw new RuntimeException('Vui lòng chọn danh mục hàng hóa cam kết');
            }

            if (!$isEdit) {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM hopdong WHERE MaHopDong = :ma");
                $chk->execute([':ma' => $maHd]);
                if ((int)$chk->fetchColumn() > 0) {
                    throw new RuntimeException('Số hợp đồng đã tồn tại. Vui lòng kiểm tra lại');
                }
                $pdo->prepare("INSERT INTO hopdong (MaHopDong, MaNguon, LoaiHopDong, NgayBatDau, NgayKetThuc, GhiChu) VALUES (:ma, :ng, :loai, :bd, :kt, :gc)")
                    ->execute([':ma' => $maHd, ':ng' => $maNguon, ':loai' => $loaiHd, ':bd' => $ngayKy, ':kt' => $hetHan, ':gc' => $ghiChu]);
                if ($maHang !== '') {
                    $pdo->prepare("INSERT INTO hopdongchitiet (MaHopDong, MaHang, GiaThoaThuan) VALUES (:hd, :mh, 0)")
                        ->execute([':hd' => $maHd, ':mh' => $maHang]);
                }
                ghiNhatKy($pdo, $userId, 'Thêm hợp đồng', 'HopDong', "Thêm hợp đồng {$maHd}");
                $msg = 'Thêm hợp đồng thành công';
            } else {
                $pdo->prepare("UPDATE hopdong SET MaNguon = :ng, LoaiHopDong = :loai, NgayBatDau = :bd, NgayKetThuc = :kt, GhiChu = :gc WHERE MaHopDong = :ma")
                    ->execute([':ma' => $maHd, ':ng' => $maNguon, ':loai' => $loaiHd, ':bd' => $ngayKy, ':kt' => $hetHan, ':gc' => $ghiChu]);
                ghiNhatKy($pdo, $userId, 'Cập nhật hợp đồng', 'HopDong', "Cập nhật hợp đồng {$maHd}");
                $msg = 'Cập nhật hợp đồng thành công';
            }
            echo json_encode(['ok' => true, 'message' => $msg, 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'delete') {
            $ma = trim((string)($input['id'] ?? ''));
            $pdo->prepare("DELETE FROM hopdongchitiet WHERE MaHopDong = :ma")->execute([':ma' => $ma]);
            $pdo->prepare("DELETE FROM hopdong WHERE MaHopDong = :ma")->execute([':ma' => $ma]);
            ghiNhatKy($pdo, $userId, 'Xóa hợp đồng', 'HopDong', "Xóa hợp đồng {$ma}");
            echo json_encode(['ok' => true, 'message' => "Đã xóa hợp đồng {$ma}.", 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // 5. UC-16: Quản lý sơ đồ vị trí kho
    if ($entity === 'vi-tri-kho') {
        $cols = array_column(truyVanAnToan($pdo, "SHOW COLUMNS FROM vitriluutru"), 'Field');
        $pkCol = $cols[0] ?? 'MaViTri';
        if ($action === 'save') {
            $isEdit = !empty($input['isEdit']);
            $maVt  = trim((string)($input['maViTri'] ?? ''));
            $maKho = trim((string)($input['maKho'] ?? ''));
            $day   = trim((string)($input['day'] ?? ''));
            $ke    = trim((string)($input['ke'] ?? ''));
            $o     = trim((string)($input['o'] ?? ''));

            if ($maVt === '' || $maKho === '' || $day === '' || $ke === '' || $o === '') {
                throw new RuntimeException('Vui lòng nhập đầy đủ thông tin vị trí kho');
            }

            if (!$isEdit) {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM vitriluutru WHERE `{$pkCol}` = :ma");
                $chk->execute([':ma' => $maVt]);
                if ((int)$chk->fetchColumn() > 0) {
                    throw new RuntimeException('Mã vị trí kho đã tồn tại. Vui lòng kiểm tra lại');
                }
                $pdo->prepare("INSERT INTO vitriluutru (`{$pkCol}`, MaKho, day, Ke, O) VALUES (:ma, :kho, :day, :ke, :o)")
                    ->execute([':ma' => $maVt, ':kho' => $maKho, ':day' => $day, ':ke' => $ke, ':o' => $o]);
                ghiNhatKy($pdo, $userId, 'Thêm vị trí kho', 'ViTriLuuTru', "Thêm vị trí {$maVt}");
                $msg = 'Cập nhật sơ đồ kho thành công';
            } else {
                $pdo->prepare("UPDATE vitriluutru SET MaKho = :kho, day = :day, Ke = :ke, O = :o WHERE `{$pkCol}` = :ma")
                    ->execute([':ma' => $maVt, ':kho' => $maKho, ':day' => $day, ':ke' => $ke, ':o' => $o]);
                ghiNhatKy($pdo, $userId, 'Cập nhật vị trí kho', 'ViTriLuuTru', "Cập nhật vị trí {$maVt}");
                $msg = 'Cập nhật sơ đồ kho thành công';
            }
            echo json_encode(['ok' => true, 'message' => $msg, 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'delete') {
            $ma = trim((string)($input['id'] ?? ''));
            $pdo->prepare("DELETE FROM vitriluutru WHERE `{$pkCol}` = :ma")->execute([':ma' => $ma]);
            ghiNhatKy($pdo, $userId, 'Xóa vị trí kho', 'ViTriLuuTru', "Xóa vị trí {$ma}");
            echo json_encode(['ok' => true, 'message' => "Đã xóa vị trí {$ma}.", 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // 6. UC-17: Quản lý tài khoản người dùng (Chỉ Admin)
    if ($entity === 'tai-khoan') {
        if (($_SESSION['role'] ?? '') !== 'QuanTri') {
            throw new RuntimeException('Chỉ Người quản trị mới có quyền thực hiện chức năng này.');
        }
        if ($action === 'save') {
            $isEdit   = !empty($input['isEdit']);
            $id       = (int)($input['id'] ?? 0);
            $username = trim((string)($input['username'] ?? ''));
            $hoTen    = trim((string)($input['hoTen'] ?? ''));
            $role     = trim((string)($input['role'] ?? ''));
            $password = (string)($input['password'] ?? '');
            $hoatDong = isset($input['hoatDong']) ? (int)$input['hoatDong'] : 1;

            if ($username === '' || $hoTen === '') {
                throw new RuntimeException('Vui lòng nhập đầy đủ thông tin tài khoản');
            }
            if ($role === '') {
                throw new RuntimeException('Vui lòng chọn vai trò cho tài khoản');
            }

            if (!$isEdit) {
                if ($password === '') {
                    throw new RuntimeException('Vui lòng nhập đầy đủ thông tin tài khoản');
                }
                $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :u");
                $chk->execute([':u' => $username]);
                if ((int)$chk->fetchColumn() > 0) {
                    throw new RuntimeException('Tên đăng nhập đã tồn tại. Vui lòng chọn tên đăng nhập khác');
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (username, password_hash, HoTen, role, HoatDong) VALUES (:u, :p, :ht, :r, :hd)")
                    ->execute([':u' => $username, ':p' => $hash, ':ht' => $hoTen, ':r' => $role, ':hd' => $hoatDong]);
                ghiNhatKy($pdo, $userId, 'Thêm tài khoản', 'Users', "Thêm tài khoản {$username} ({$role})");
            } else {
                $chkExist = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = :id");
                $chkExist->execute([':id' => $id]);
                if ((int)$chkExist->fetchColumn() === 0) {
                    throw new RuntimeException('Tài khoản không tồn tại hoặc đã bị xóa');
                }
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET HoTen = :ht, role = :r, HoatDong = :hd, password_hash = :p WHERE id = :id")
                        ->execute([':ht' => $hoTen, ':r' => $role, ':hd' => $hoatDong, ':p' => $hash, ':id' => $id]);
                } else {
                    $pdo->prepare("UPDATE users SET HoTen = :ht, role = :r, HoatDong = :hd WHERE id = :id")
                        ->execute([':ht' => $hoTen, ':r' => $role, ':hd' => $hoatDong, ':id' => $id]);
                }
                ghiNhatKy($pdo, $userId, 'Cập nhật tài khoản', 'Users', "Cập nhật tài khoản {$username} ({$role})");
            }
            echo json_encode(['ok' => true, 'message' => 'Cập nhật tài khoản thành công', 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'delete') {
            $id = (int)($input['id'] ?? 0);
            if ($id === $userId) {
                throw new RuntimeException('Không thể xóa tài khoản đang đăng nhập.');
            }
            $pdo->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $id]);
            ghiNhatKy($pdo, $userId, 'Xóa tài khoản', 'Users', "Xóa tài khoản ID #{$id}");
            echo json_encode(['ok' => true, 'message' => 'Đã xóa tài khoản.', 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // 7. UC-18: Quản lý danh sách chi nhánh - kho
    if ($entity === 'chi-nhanh-kho') {
        if ($action === 'save') {
            $isEdit = !empty($input['isEdit']);
            $ma   = trim((string)($input['ma'] ?? ''));
            $ten  = trim((string)($input['ten'] ?? ''));
            $loai = trim((string)($input['loai'] ?? 'Chi nhánh'));
            $sdt  = trim((string)($input['sdt'] ?? ''));
            $dc   = trim((string)($input['diaChi'] ?? ''));

            if ($ma === '' || $ten === '' || $dc === '') {
                throw new RuntimeException('Vui lòng nhập đầy đủ thông tin chi nhánh – kho');
            }
            if (!kiemTraSdtHopLe($sdt)) {
                throw new RuntimeException('Số điện thoại không hợp lệ. Vui lòng kiểm tra lại');
            }

            if (!$isEdit) {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM kho WHERE Makho = :ma OR Tenkho = :ten");
                $chk->execute([':ma' => $ma, ':ten' => $ten]);
                if ((int)$chk->fetchColumn() > 0) {
                    throw new RuntimeException('Tên kho/chi nhánh đã tồn tại. Vui lòng kiểm tra lại');
                }
                $pdo->prepare("INSERT INTO kho (Makho, Tenkho, LoaiDonVi, SoDienThoai, DiaChi) VALUES (:ma, :ten, :loai, :sdt, :dc)")
                    ->execute([':ma' => $ma, ':ten' => $ten, ':loai' => $loai, ':sdt' => $sdt, ':dc' => $dc]);
                ghiNhatKy($pdo, $userId, 'Thêm chi nhánh - kho', 'Kho', "Thêm kho {$ma} - {$ten}");
                $msg = 'Thêm chi nhánh – kho thành công';
            } else {
                $pdo->prepare("UPDATE kho SET Tenkho = :ten, LoaiDonVi = :loai, SoDienThoai = :sdt, DiaChi = :dc WHERE Makho = :ma")
                    ->execute([':ma' => $ma, ':ten' => $ten, ':loai' => $loai, ':sdt' => $sdt, ':dc' => $dc]);
                ghiNhatKy($pdo, $userId, 'Cập nhật chi nhánh - kho', 'Kho', "Cập nhật kho {$ma}");
                $msg = 'Cập nhật chi nhánh – kho thành công';
            }
            echo json_encode(['ok' => true, 'message' => $msg, 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'delete') {
            $ma = trim((string)($input['id'] ?? ''));
            $used = (int)$pdo->query("SELECT COUNT(*) FROM phieukho WHERE MaKho = " . $pdo->quote($ma))->fetchColumn();
            if ($used > 0) {
                throw new RuntimeException('Không thể xóa chi nhánh/kho đã phát sinh chứng từ.');
            }
            $pdo->prepare("DELETE FROM kho WHERE Makho = :ma")->execute([':ma' => $ma]);
            ghiNhatKy($pdo, $userId, 'Xóa chi nhánh - kho', 'Kho', "Xóa kho {$ma}");
            echo json_encode(['ok' => true, 'message' => "Đã xóa kho {$ma}.", 'duLieuMenu' => layDuLieuMenu($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    throw new RuntimeException('Yêu cầu không được hỗ trợ.');
} catch (Throwable $e) {
    if($pdo->inTransaction())$pdo->rollBack();
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
