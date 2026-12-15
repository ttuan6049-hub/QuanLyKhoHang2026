<!-- ===== TRANG HIỂN THỊ DỮ LIỆU CÁC MỤC MENU ===== -->
<div class="view" id="view-khac" hidden>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; gap:10px; flex-wrap:wrap;">
        <div class="breadcrumb" id="ten-trang-khac" style="margin-bottom:0"></div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button class="nut" type="button" id="btn-them-muc" hidden onclick="moModalThemMuc()">+ Thêm mới</button>
            <button class="nut nut-duyet" type="button" id="btn-xuat-bao-cao" hidden onclick="xuatBaoCaoXls()">⬇ Xuất báo cáo (.xls)</button>
            <a class="nut nut-phu" href="#tong-quan">← Tổng quan</a>
        </div>
    </div>

    <div id="thong-bao-muc" class="alert-banner" hidden></div>

    <!-- Thanh bộ lọc động theo từng loại màn hình (Danh mục / Báo cáo / Nhật ký) -->
    <div class="bo-loc" id="bo-loc-muc">
        <div class="dong" id="wrap-loc-tu-khoa">
            <label for="tim-muc">Từ khóa</label>
            <input id="tim-muc" type="text" placeholder="Nhập từ khóa tìm kiếm..." oninput="veBangMucDangChon()">
        </div>

        <div class="dong" id="wrap-loc-ngay-tu" hidden>
            <label for="muc-tu-ngay">Từ ngày</label>
            <input id="muc-tu-ngay" type="date">
        </div>

        <div class="dong" id="wrap-loc-ngay-den" hidden>
            <label for="muc-den-ngay">Đến ngày</label>
            <input id="muc-den-ngay" type="date">
        </div>

        <div class="dong" id="wrap-loc-ncc" hidden>
            <label for="muc-ncc">Nhà cung cấp</label>
            <select id="muc-ncc"><option value="">-- Tất cả NCC --</option></select>
        </div>

        <div class="dong" id="wrap-loc-ton" hidden>
            <label for="muc-tieu-chi-ton">Tiêu chí lọc</label>
            <select id="muc-tieu-chi-ton"><option value="">-- Chọn kho / loại SP --</option></select>
        </div>

        <div class="dong" id="wrap-loc-ky" hidden>
            <label for="muc-ky-bc">Kỳ báo cáo</label>
            <select id="muc-ky-bc">
                <option value="">-- Chọn kỳ báo cáo --</option>
                <option value="thang">Tháng hiện tại</option>
                <option value="quy">Quý hiện tại</option>
                <option value="nam">Năm 2026</option>
            </select>
        </div>

        <div class="dong" id="wrap-loc-user" hidden>
            <label for="muc-user">Người dùng</label>
            <input id="muc-user" type="text" placeholder="Tên người thực hiện...">
        </div>

        <div class="dong" id="wrap-loc-action" hidden>
            <label for="muc-action">Loại thao tác</label>
            <select id="muc-action">
                <option value="">Tất cả</option>
                <option value="Thêm">Thêm / Lập mới</option>
                <option value="Cập nhật">Sửa / Cập nhật</option>
                <option value="Xóa">Xóa</option>
                <option value="Phê duyệt">Phê duyệt</option>
                <option value="Từ chối">Từ chối</option>
            </select>
        </div>

        <div>
            <button class="nut" type="button" id="btn-loc-muc" onclick="thucHienLocMuc()">Xem dữ liệu 🔍</button>
        </div>
    </div>

    <div style="margin-bottom:8px; font-size:12px; color:#555;" id="thong-tin-bang"></div>

    <div style="overflow-x:auto;">
        <table class="bang" id="bang-muc-dong">
            <thead id="thead-muc-dong"></thead>
            <tbody id="tbody-muc-dong"></tbody>
        </table>
    </div>
    <div class="khong-co" id="khong-co-muc" hidden>Không có dữ liệu phù hợp trong bảng này.</div>
</div>

<!-- Modal Thêm / Sửa Danh mục & Từ chối phiếu -->
<div class="modal-backdrop" id="modal-chung" hidden>
    <div class="modal-box">
        <div class="modal-head">
            <span id="modal-title">Biểu mẫu</span>
            <button type="button" style="background:none;border:none;color:#fff;font-size:18px;cursor:pointer;" onclick="dongModalChung()">×</button>
        </div>
        <div class="modal-body" id="modal-body"></div>
        <div class="modal-foot">
            <button class="nut nut-phu" type="button" onclick="dongModalChung()">Hủy</button>
            <button class="nut" type="button" id="modal-submit-btn">Lưu lại</button>
        </div>
    </div>
</div>
