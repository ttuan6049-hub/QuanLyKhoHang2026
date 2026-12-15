<?php
$tenHienThi = $user['HoTen'] ?: $user['username'] ?: 'Quản Lý Kho';
$vaiTro = $user['role'] ?? '';
$thongBaoList = (isset($pdo) && function_exists('layThongBaoMoiNhat')) ? layThongBaoMoiNhat($pdo) : [];
$soChuaDoc = count(array_filter($thongBaoList, fn($tb) => !empty($tb['chuaDoc'])));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Hệ thống quản lý kho hàng') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="topbar">
   <div class="brand">☆ Công ty ABC &bull; Quản lý kho hàng</div>
    <div class="top-icons">
        <span class="top-user"><?= htmlspecialchars($tenHienThi) ?> (<?= htmlspecialchars($vaiTro) ?>)</span>

        <div class="noti-wrap">
            <button class="icon-btn" type="button" id="btn-thong-bao" title="Thông báo hệ thống">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <span class="noti-badge" id="noti-badge" <?= $soChuaDoc > 0 ? '' : 'hidden' ?>><?= $soChuaDoc ?></span>
            </button>

            <div class="noti-dropdown" id="noti-dropdown" hidden>
                <div class="noti-head">
                    <span>Thông báo hệ thống</span>
                    <button type="button" id="btn-doc-het">Đánh dấu đã đọc</button>
                </div>
                <ul class="noti-list" id="noti-list">
                    <?php if (empty($thongBaoList)): ?>
                        <li class="noti-empty">Không có thông báo mới trong ngày.</li>
                    <?php else: ?>
                        <?php foreach ($thongBaoList as $tb): ?>
                            <li class="<?= !empty($tb['chuaDoc']) ? 'unread' : '' ?>"
                                onclick="location.hash='<?= htmlspecialchars($tb['hash']) ?>'; document.getElementById('noti-dropdown').hidden=true;">
                                <div class="noti-title"><?= htmlspecialchars($tb['tieuDe']) ?></div>
                                <div class="noti-time"><?= htmlspecialchars($tb['thoiGian']) ?></div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <a class="icon-btn" href="logout.php" title="Đăng xuất" onclick="return confirm('Bạn có chắc chắn muốn đăng xuất không?');">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </a>
    </div>
</div>
<div class="app-body">