<?php
$extraPhieuNhap = layDanhSachPhieuNhap($pdo);
$extraNvbh = layNhanVienBanHang($pdo);
$extraLenh = layDanhSachLenhDieuChuyen($pdo);
$extraCanApprove = canApprove();
?>
<script>
window.APP_EXTRA = <?= json_encode([
    'phieuNhap'      => $extraPhieuNhap,
    'nvbh'           => $extraNvbh,
    'lenhDieuChuyen' => $extraLenh,
    'canApprove'     => $extraCanApprove,
    'userRole'       => $user['role'] ?? 'NhanVienKho',
], JSON_UNESCAPED_UNICODE) ?>;
</script>

<!-- ===== DANH SÁCH PHIẾU KHO (NHẬP / XUẤT) ===== -->
<div class="view" id="view-phieu-xuat" hidden>
    <div class="breadcrumb" id="phieu-breadcrumb">Xuất - nhập với NCC &gt; Phiếu xuất kho</div>

    <div id="thong-bao-phieu" class="alert-banner" hidden></div>

    <div class="bo-loc">
        <div class="dong">
            <label for="loc-ma">Mã phiếu</label>
            <input id="loc-ma" type="text" placeholder="VD: PN001 / PX001">
        </div>
        <div class="dong">
            <label for="loc-nguon">Nguồn / Đối tác</label>
            <select id="loc-nguon">
                <option value="">Tất cả</option>
            </select>
        </div>
        <div class="dong">
            <label for="loc-tinh-trang">Tình trạng</label>
            <select id="loc-tinh-trang">
                <option value="">Tất cả</option>
                <option value="Chờ Phê Duyệt">Chờ Phê Duyệt</option>
                <option value="Đã Duyệt">Đã Duyệt</option>
                <option value="Từ Chối">Từ Chối</option>
            </select>
        </div>
        <div class="dong">
            <label for="loc-tu">Từ ngày</label>
            <input id="loc-tu" type="date">
        </div>
        <div class="dong">
            <label for="loc-den">Đến ngày</label>
            <input id="loc-den" type="date">
        </div>
        <div>
            <button class="nut" type="button" id="btn-tim">Tìm kiếm 🔍</button>
        </div>
    </div>

    <div class="hang-nut">
        <button class="nut" type="button" id="btn-tao-phieu">+ Tạo phiếu xuất kho</button>
    </div>

    <table class="bang">
        <thead>
            <tr>
                <th style="width:45px">STT</th>
                <th>Mã phiếu</th>

                <th id="cot-nguon">Nguồn nhận</th>
                <th><button class="sap" data-sort="gia">Giá trị ↕</button></th>
                <th><button class="sap" data-sort="ngay">Thời gian ↕</button></th>
                <th>Tình trạng</th>
                <th style="width:140px">Thao tác</th>
            </tr>
        </thead>
        <tbody id="ds-phieu"></tbody>
    </table>
    <div class="khong-co" id="khong-co" hidden>Không tìm thấy phiếu nào phù hợp.</div>
</div>
