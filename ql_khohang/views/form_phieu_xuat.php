<!-- ===== FORM TẠO / SỬA / XEM PHIẾU KHO ===== -->
<div class="view" id="view-form" hidden>
    <div class="breadcrumb" id="form-breadcrumb">Xuất - nhập với NCC &gt; Tạo mới phiếu kho</div>

    <div class="form-wrap">
        <div class="form-tieu-de" id="form-tieu-de">PHIẾU XUẤT KHO</div>
        <div id="form-trang-thai-note" class="alert-banner alert-info" hidden></div>

        <div class="khung-tt">
            <h4>Thông tin chung</h4>

            <div class="o">
                <label for="f-kho" id="lbl-f-kho">Kho xuất</label>
                <div class="o-col">
                    <select id="f-kho">
                        <option value="">-- Chọn kho --</option>
                    </select>
                    <span class="field-error" id="err-f-kho" hidden></span>
                </div>
            </div>

            <div class="o">
                <label for="f-ma">Mã phiếu</label>
                <div class="o-col">
                    <input id="f-ma" disabled value="Tự động">
                </div>
            </div>

            <div class="o">
                <label for="f-nghiepvu">Nghiệp vụ</label>
                <div class="o-col">
                    <select id="f-nghiepvu"></select>
                </div>
            </div>

            <div class="o">
                <label for="f-sdt">Số điện thoại</label>
                <div class="o-col">
                    <input id="f-sdt" placeholder="Số điện thoại liên hệ">
                </div>
            </div>

            <div class="o" id="wrap-f-nguon">
                <label for="f-nguon" id="lbl-f-nguon">Nhà cung cấp</label>
                <div class="o-col">
                    <select id="f-nguon">
                        <option value="">-- Chọn nhà cung cấp --</option>
                    </select>
                    <span class="field-error" id="err-f-nguon" hidden></span>
                </div>
            </div>

            <div class="o" id="wrap-f-manguon">
                <label for="f-manguon">Mã nguồn</label>
                <div class="o-col">
                    <select id="f-manguon">
                        <option value="">-- Chọn mã nguồn --</option>
                    </select>
                </div>
            </div>

            <!-- Dành riêng cho Xuất điều chuyển nội bộ (UC-04 / TC-04.02) -->
            <div class="o" id="wrap-f-khonhan" hidden>
                <label for="f-khonhan">Kho nhận</label>
                <div class="o-col">
                    <select id="f-khonhan">
                        <option value="">-- Chọn kho / chi nhánh nhận --</option>
                    </select>
                    <span class="field-error" id="err-f-khonhan" hidden></span>
                </div>
            </div>

            <!-- Dành riêng cho Nhập điều chuyển nội bộ (UC-05 / TC-05.02) -->
            <div class="o" id="wrap-f-lenh" hidden>
                <label for="f-lenh">Mã lệnh xuất gốc</label>
                <div class="o-col">
                    <select id="f-lenh">
                        <option value="">-- Chọn lệnh điều chuyển --</option>
                    </select>
                </div>
            </div>

            <!-- Dành riêng cho Xuất / Thu hồi NVBH (UC-06, UC-07 / TC-06.02) -->
            <div class="o" id="wrap-f-nvbh" hidden>
                <label for="f-nvbh">NV bán hàng</label>
                <div class="o-col">
                    <input id="f-nvbh-search" list="dl-nvbh" placeholder="Nhập tên hoặc mã NVBH...">
                    <datalist id="dl-nvbh"></datalist>
                    <input type="hidden" id="f-nvbh">
                    <span class="field-error" id="err-f-nvbh-search" hidden></span>
                </div>
            </div>

            <div class="o">
                <label for="f-diachi">Địa chỉ</label>
                <div class="o-col">
                    <textarea id="f-diachi" rows="2"></textarea>
                </div>
            </div>

            <div class="o">
                <label for="f-lydo" id="lbl-f-lydo">Lý do</label>
                <div class="o-col">
                    <textarea id="f-lydo" rows="2"></textarea>
                </div>
            </div>
        </div>

        <div class="khung-hang">
            <!-- Thanh quét mã vạch & chọn hàng từ hệ thống (UC-02, UC-03, UC-06, UC-07) -->
            <div class="hang-form" id="bar-them-hang">
                <input id="scan-barcode" type="text" placeholder="Quét hoặc nhập mã vạch / mã hàng + Enter...">
                <button class="nut nut-phu" type="button" onclick="themHangTuMaVach()">Quét mã</button>
                <select id="chon-hang">
                    <option value="">-- Hoặc chọn hàng hóa từ danh mục --</option>
                </select>
                <button class="nut" type="button" onclick="themHangTuChon()">+ Thêm hàng</button>
            </div>
            <span class="field-error" id="err-scan-barcode" hidden style="margin-bottom:6px;"></span>

            <div style="overflow-x:auto;">
                <table class="bang-hang">
                    <thead>
                        <tr>
                            <th style="width:38px">STT</th>
                            <th>Tên hàng hóa</th>
                            <th style="width:75px">Mã hàng</th>
                            <th style="width:70px">Đơn vị tính</th>
                            <th style="width:110px">Trạng thái SP</th>
                            <th style="width:105px">Đơn giá</th>
                            <th style="width:75px" id="th-sl-goc" hidden>SL Xuất gốc</th>
                            <th style="width:85px">Số lượng</th>
                            <th style="width:75px">Chiết khấu</th>
                            <th style="width:120px">Thành tiền</th>
                            <th style="width:130px" id="th-ghi-chu" hidden>Ghi chú thiếu hàng</th>
                            <th style="width:45px">Xóa</th>
                        </tr>
                    </thead>
                    <tbody id="ds-hang-form"></tbody>
                    <tfoot>
                        <tr>
                            <td colspan="9" id="td-tong-colspan" style="text-align:right">Tổng</td>
                            <td id="tong-tien" style="text-align:right">0</td>
                            <td id="td-tong-extra" colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="thanh-nut" style="margin-top:14px">
            <button class="nut nut-phu" type="button" onclick="quayVePhieu()">Quay lại</button>
            <button class="nut" type="button" id="btn-luu-phieu" onclick="luuPhieu(false)">Lưu &amp; Gửi phê duyệt</button>
            <button class="nut nut-duyet" type="button" id="btn-luu-duyet" onclick="luuPhieu(true)" hidden>✓ Lưu &amp; Phê duyệt ngay</button>
        </div>
    </div>
</div>
