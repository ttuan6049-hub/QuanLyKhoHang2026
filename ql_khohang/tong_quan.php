<!-- ===== TỔNG QUAN (WMS-IF-003 / UC-01) ===== -->
<div class="view" id="view-tong-quan">
    <div id="dashboard-network-alert" class="alert-banner alert-error dashboard-alert-overlay" hidden>
        không thể tải dữ liệu, vui lòng kiểm tra kết nối mạng
    </div>

    <div id="dashboard-wrapper">
        <div class="kpi-strip">
            <div class="kpi-mini" onclick="location.hash='#hang-hoa'" title="Xem danh mục hàng hóa">
                <div class="lbl">Tổng số mặt hàng</div>
                <div class="val" id="kpi-mat-hang">0</div>
            </div>
            <div class="kpi-mini" onclick="location.hash='#bc-ton'" title="Xem báo cáo tồn kho">
                <div class="lbl">Tổng lượng tồn kho</div>
                <div class="val" id="kpi-ton-nhanh">0</div>
            </div>
            <div class="kpi-mini" onclick="location.hash='#phieu-xuat'" title="Xem danh sách phiếu kho">
                <div class="lbl">Phiếu xuất / nhập trong kỳ</div>
                <div class="val" id="kpi-phieu-nhanh">0</div>
            </div>
            <div class="kpi-mini warn" onclick="location.hash='#bc-ton'" title="Xem hàng hóa tồn thấp">
                <div class="lbl">Mặt hàng sắp hết (≤ 10)</div>
                <div class="val" id="kpi-sap-het">0</div>
            </div>
            <div class="kpi-mini pending" onclick="location.hash='#phieu-xuat'" title="Xem phiếu chờ phê duyệt">
                <div class="lbl">Phiếu / Kiểm kê chờ duyệt</div>
                <div class="val" id="kpi-cho-duyet">0</div>
            </div>
        </div>

        <section class="panel">
            <div class="panel-head">TỔNG QUAN</div>
            <div class="panel-body">
                <div class="panel-sub">
                    <div class="title">Tỉ lệ xuất - nhập kho</div>
                    <div class="filters" data-chart="overview">
                        <button type="button" data-range="ngay">Ngày</button>
                        <button type="button" data-range="tuan">Tuần</button>
                        <button type="button" data-range="thang" class="active">Tháng</button>
                        <button type="button" data-range="nam">Năm</button>
                    </div>
                </div>
                <div class="chart-row">
                    <svg class="donut" id="donut-overview" viewBox="0 0 200 200"></svg>
                    <div class="legend" id="legend-overview">
                        <div><i style="background:var(--amber)"></i> Xuất kho (<span id="lbl-xuat-count">0</span>)</div>
                        <div><i style="background:var(--green)"></i> Nhập kho (<span id="lbl-nhap-count">0</span>)</div>
                    </div>
                    <div class="kpis">
                        <div class="kpi" onclick="location.hash='#phieu-xuat'" title="Mở danh sách chứng từ xuất/nhập">
                            <div class="ico">📋</div>
                            <div>
                                <div class="label">Tổng số phiếu</div>
                                <div class="value" id="kpi-tong-phieu">0</div>
                            </div>
                        </div>
                        <div class="kpi" onclick="location.hash='#bc-ton'" title="Mở danh sách tồn kho hàng hóa">
                            <div class="ico">📦</div>
                            <div>
                                <div class="label">Tổng lượng tồn kho</div>
                                <div class="value" id="kpi-tong-ton">0</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">XUẤT KHO</div>
            <div class="panel-body">
                <div class="panel-sub">
                    <div class="title">Tỉ lệ xuất kho theo nguồn nhận</div>
                    <div class="filters" data-chart="export">
                        <button type="button" data-range="ngay">Ngày</button>
                        <button type="button" data-range="tuan">Tuần</button>
                        <button type="button" data-range="thang" class="active">Tháng</button>
                        <button type="button" data-range="nam">Năm</button>
                    </div>
                </div>
                <div class="chart-row">
                    <svg class="donut" id="donut-export" viewBox="0 0 200 200"></svg>
                    <div class="legend" id="legend-export">
                        <div><i style="background:var(--amber)"></i> Xuất cho NCC (<span id="lbl-xuat-ncc">0</span>)</div>
                        <div><i style="background:var(--amber-light)"></i> Xuất điều chuyển (<span id="lbl-xuat-dc">0</span>)</div>
                        <div><i style="background:var(--amber-pale)"></i> Xuất cho NVBH (<span id="lbl-xuat-nvbh">0</span>)</div>
                    </div>
                    <div class="kpis">
                        <div class="kpi" onclick="location.hash='#phieu-xuat'" title="Mở danh sách phiếu xuất kho">
                            <div class="ico">📋</div>
                            <div>
                                <div class="label">Số phiếu xuất kho</div>
                                <div class="value" id="kpi-so-phieu-xuat">0</div>
                            </div>
                        </div>
                        <div class="kpi" onclick="location.hash='#phieu-xuat'" title="Mở danh sách chi tiết xuất kho">
                            <div class="ico">📦</div>
                            <div>
                                <div class="label">Tổng lượng xuất kho</div>
                                <div class="value" id="kpi-tong-sl-xuat">0</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
