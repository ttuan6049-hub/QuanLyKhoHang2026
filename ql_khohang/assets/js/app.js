/* ===== HỆ THỐNG QUẢN LÝ KHO (WMS) - CONTROLLER GIAO DIỆN ĐỒNG BỘ ===== */
const STATE = {
    nguonHang: window.APP_DATA?.nguonHang || [],
    danhMucKho: window.APP_DATA?.danhMucKho || [],
    danhMucHang: window.APP_DATA?.danhMucHang || [],
    phieuXuat: window.APP_DATA?.phieuXuat || [],
    phieuNhap: window.APP_EXTRA?.phieuNhap || [],
    nvbh: window.APP_EXTRA?.nvbh || [],
    lenhDieuChuyen: window.APP_EXTRA?.lenhDieuChuyen || [],
    thongKe: window.APP_DATA?.thongKe || {},
    duLieuMenu: window.APP_DATA?.duLieuMenu || {},
    canApprove: !!window.APP_EXTRA?.canApprove,
    userRole: window.APP_EXTRA?.userRole || 'NhanVienKho',
    currentView: 'tong-quan',
    formMode: 'create',
    formLoai: 'Xuất',
    formNghiepVu: 'xuat_hoan_ncc',
    formItems: []
};

const VIEW_CONFIG_PHIEU = {
    'phieu-xuat':      { title: 'Xuất - nhập với NCC > Phiếu xuất kho', loai: 'Xuất', nv: 'xuat_hoan_ncc', btn: '+ Tạo phiếu xuất kho' },
    'phieu-nhap-ncc':  { title: 'Xuất - nhập với NCC > Phiếu nhập kho', loai: 'Nhập', nv: 'nhap_ncc', btn: '+ Tạo phiếu nhập kho' },
    'phieu-xuat-nb':   { title: 'Xuất - nhập Nội bộ > Phiếu xuất kho', loai: 'Xuất', nv: 'xuat_dieu_chuyen', btn: '+ Tạo phiếu xuất nội bộ' },
    'phieu-nhap-nb':   { title: 'Xuất - nhập Nội bộ > Phiếu nhập kho', loai: 'Nhập', nv: 'nhap_dieu_chuyen', btn: '+ Tạo phiếu nhập nội bộ' },
    'phieu-xuat-nvbh': { title: 'Xuất - nhập với NVBH > Phiếu xuất kho', loai: 'Xuất', nv: 'xuat_nvbh', btn: '+ Tạo phiếu xuất NVBH' },
    'phieu-nhap-nvbh': { title: 'Xuất - nhập với NVBH > Phiếu nhập kho', loai: 'Nhập', nv: 'nhap_tra_lai_nvbh', btn: '+ Tạo phiếu thu hồi NVBH' },
};

const CRUD_VIEWS = ['nguon-hang', 'hang-hoa', 'hop-dong', 'vi-tri-kho', 'tai-khoan', 'chi-nhanh-kho'];
const LENH_VIEWS = ['lenh-xuat-nb', 'lenh-nhap-nb'];

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', () => {
    initNotifications();
    initFiltersAndSelects();
    initDashboard();
    bindFormEvents();
    window.addEventListener('hashchange', handleRoute);
    handleRoute();
});

/* ---------- 1. Thông báo Header ---------- */
function initNotifications() {
    const btn = document.getElementById('btn-thong-bao');
    const drop = document.getElementById('noti-dropdown');
    const btnDocHet = document.getElementById('btn-doc-het');
    if (btn && drop) {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            drop.hidden = !drop.hidden;
        });
        document.addEventListener('click', (e) => {
            if (!drop.contains(e.target) && e.target !== btn) drop.hidden = true;
        });
    }
    if (btnDocHet) {
        btnDocHet.addEventListener('click', () => {
            document.querySelectorAll('#noti-list li.unread').forEach(li => li.classList.remove('unread'));
            const badge = document.getElementById('noti-badge');
            if (badge) badge.hidden = true;
        });
    }
}

/* ---------- 2. Điều hướng SPA theo Hash ---------- */
function handleRoute() {
    const hash = (location.hash || '#tong-quan').replace('#', '');
    STATE.currentView = hash;

    document.querySelectorAll('.menu a').forEach(a => {
        a.classList.toggle('active', a.dataset.view === hash);
    });

    document.querySelectorAll('.content > .view').forEach(v => v.hidden = true);

    if (hash === 'tong-quan' || hash === '') {
        document.getElementById('view-tong-quan').hidden = false;
        renderDashboard(STATE.thongKe);
        return;
    }

    if (hash === 'tai-lieu') {
        document.getElementById('view-tai-lieu').hidden = false;
        return;
    }

    if (VIEW_CONFIG_PHIEU[hash]) {
        const cfg = VIEW_CONFIG_PHIEU[hash];
        document.getElementById('view-phieu-xuat').hidden = false;

        document.getElementById('phieu-breadcrumb').textContent = cfg.title;
        const nhan = cfg.loai === 'Nhập' ? 'Nguồn xuất' : 'Nguồn nhận';
        document.querySelector('label[for="loc-nguon"]').textContent = nhan;
        document.getElementById('cot-nguon').textContent = nhan;
        const ds = cfg.loai === 'Nhập' ? STATE.phieuNhap : STATE.phieuXuat;
        const loc = document.getElementById('loc-nguon');
        loc.replaceChildren(new Option('Tất cả',''));
        for (const ten of new Set(ds.filter(p => !p.nghiepVu || p.nghiepVu === cfg.nv).map(p=>p.nguon).filter(Boolean))) loc.add(new Option(ten,ten));
        for (const id of ['loc-ma','loc-tu','loc-den','loc-tinh-trang']) document.getElementById(id).value='';

        document.getElementById('btn-tao-phieu').textContent = cfg.btn;
        document.getElementById('btn-tao-phieu').onclick = () => moFormPhieu('create', cfg.loai, cfg.nv);
        renderDanhSachPhieu();
        return;
    }

    document.getElementById('view-khac').hidden = false;
    chuanBiManHinhMuc(hash);
}

/* ---------- 3. Dashboard & Biểu đồ Donut (UC-01 / TC-01.01, TC-01.02) ---------- */
function initDashboard() {
    document.querySelectorAll('.filters button').forEach(btn => {
        btn.addEventListener('click', () => {
            const group = btn.closest('.filters');
            group.querySelectorAll('button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            taiLaiThongKe(btn.dataset.range);
        });
    });
    renderDashboard(STATE.thongKe);
}

async function taiLaiThongKe(range) {
    const wrapper = document.getElementById('dashboard-wrapper');
    const alertEl = document.getElementById('dashboard-network-alert');
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 5000); // Timeout 5s theo TC-01.02

    try {
        const res = await fetch(`api/thong_ke.php?range=${encodeURIComponent(range)}`, { signal: controller.signal });
        clearTimeout(timer);
        if (!res.ok) throw new Error('Network error');
        const json = await res.json();
        if (!json.ok) throw new Error('Data error');
        STATE.thongKe = json.data;
        alertEl.hidden = true;
        wrapper.classList.remove('dashboard-dimmed');
        renderDashboard(STATE.thongKe);
    } catch (e) {
        clearTimeout(timer);
        wrapper.classList.add('dashboard-dimmed');
        alertEl.textContent = 'không thể tải dữ liệu, vui lòng kiểm tra kết nối mạng';
        alertEl.hidden = false;
    }
}

function renderDashboard(tk) {
    if (!tk) return;
    const fmt = n => Number(n || 0).toLocaleString('en-US');
    const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = fmt(v); };

    setTxt('kpi-mat-hang', tk.tongMatHang);
    setTxt('kpi-ton-nhanh', tk.tongTonKho);
    setTxt('kpi-phieu-nhanh', tk.tongPhieu);
    setTxt('kpi-sap-het', tk.sapHetHang);
    setTxt('kpi-cho-duyet', tk.choPheDuyet);
    setTxt('kpi-tong-phieu', tk.tongPhieu);
    setTxt('kpi-tong-ton', tk.tongTonKho);
    setTxt('kpi-so-phieu-xuat', tk.soPhieuXuat);
    setTxt('kpi-tong-sl-xuat', tk.tongSlXuat);

    veDonut('donut-overview', 'legend-overview', tk.overviewSlices || []);
    veDonut('donut-export', 'legend-export', tk.exportSlices || []);
}

function veDonut(svgId, legendId, slices) {
    const svg = document.getElementById(svgId);
    const legend = document.getElementById(legendId);
    if (!svg || !legend) return;

    const r = 70, cx = 100, cy = 100, C = 2 * Math.PI * r;
    let offset = 0;
    let paths = `<circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="#eee" stroke-width="36" />`;

    slices.forEach(s => {
        const val = Number(s.value || 0);
        if (val <= 0) return;
        const len = (val / 100) * C;
        paths += `
            <circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="${s.color}" stroke-width="36"
                stroke-dasharray="${len} ${C - len}" stroke-dashoffset="${-offset}"
                transform="rotate(-90 ${cx} ${cy})">
                <title>${escapeHtml(s.label)}: ${s.count} phiếu (${val}%)</title>
            </circle>`;
        offset += len;
    });
    svg.innerHTML = paths;

    legend.innerHTML = slices.map(s => `
        <div><i style="background:${s.color}"></i><span>${escapeHtml(s.label)}: <strong>${s.value}%</strong> (${s.count})</span></div>
    `).join('');
}

/* ---------- 4. Danh sách & Form Phiếu Kho (UC-02 -> UC-07, UC-09) ---------- */
function initFiltersAndSelects() {
    const selNguonLoc = document.getElementById('loc-nguon');
    if (selNguonLoc) {
        const listNguon = STATE.nguonHang.length
            ? STATE.nguonHang
            : (STATE.duLieuMenu['nguon-hang']?.rows || []).map(r => ({ ma: r['Mã nguồn'], ten: r['Tên nguồn'] }));
        listNguon.forEach(n => {
            if (n.ten) selNguonLoc.insertAdjacentHTML('beforeend', `<option value="${escapeHtml(n.ten)}">${escapeHtml(n.ten)}</option>`);
        });
    }
    document.getElementById('btn-tim')?.addEventListener('click', renderDanhSachPhieu);

    const selKho = document.getElementById('f-kho');
    const selKhoNhan = document.getElementById('f-khonhan');
    STATE.danhMucKho.forEach(k => {
        const opt = `<option value="${escapeHtml(k.ma)}">${escapeHtml(k.ma)} - ${escapeHtml(k.ten)}</option>`;
        selKho?.insertAdjacentHTML('beforeend', opt);
        selKhoNhan?.insertAdjacentHTML('beforeend', opt);
    });

    const selNguon = document.getElementById('f-nguon');
    const selMaNguon = document.getElementById('f-manguon');
    STATE.nguonHang.forEach(n => {
        selNguon?.insertAdjacentHTML('beforeend', `<option value="${escapeHtml(n.ma)}">${escapeHtml(n.ten)}</option>`);
        selMaNguon?.insertAdjacentHTML('beforeend', `<option value="${escapeHtml(n.ma)}">${escapeHtml(n.ma)}</option>`);
    });

    const dlNvbh = document.getElementById('dl-nvbh');
    STATE.nvbh.forEach(nv => {
        dlNvbh?.insertAdjacentHTML('beforeend', `<option value="${escapeHtml(nv.ma)} - ${escapeHtml(nv.ten)}">`);
    });

    const selLenh = document.getElementById('f-lenh');
    STATE.lenhDieuChuyen.filter(l => l.loai === 'Xuất').forEach(l => {
        selLenh?.insertAdjacentHTML('beforeend', `<option value="${escapeHtml(l.ma)}">${escapeHtml(l.ma)} (${escapeHtml(l.tenKhoXuat)} → ${escapeHtml(l.tenKhoNhap)})</option>`);
    });

    const selHang = document.getElementById('chon-hang');
    STATE.danhMucHang.forEach(h => {
        selHang?.insertAdjacentHTML('beforeend', `<option value="${escapeHtml(h.ma)}">${escapeHtml(h.ma)} - ${escapeHtml(h.ten)} (${escapeHtml(h.dvt)})</option>`);
    });
}


let sapXep = {cot:'', chieu:1};
function giaTriPhieu(p) {
    return (p.ds || []).reduce((s, it) => s + Math.round(it.gia * it.sl * (1 - (it.ck || 0) / 100)), 0);
}
function renderDanhSachPhieu() {
    const cfg = VIEW_CONFIG_PHIEU[STATE.currentView];
    if (!cfg) return;
    const sourceList = (cfg.loai === 'Nhập') ? STATE.phieuNhap : STATE.phieuXuat;

    const ma = (document.getElementById('loc-ma').value || '').trim().toLowerCase();
    const nguon = document.getElementById('loc-nguon').value;
    const tt = document.getElementById('loc-tinh-trang').value;
    const tu = document.getElementById('loc-tu').value;
    const den = document.getElementById('loc-den').value;

    const filtered = sourceList.filter(p => {
        if (p.nghiepVu && p.nghiepVu !== cfg.nv) return false;
        if (ma && !p.ma.toLowerCase().includes(ma)) return false;
        if (nguon && p.nguon !== nguon) return false;
        if (tt && p.tinhTrang !== tt) return false;
        if (tu && p.thoiGian.slice(0, 10) < tu) return false;
        if (den && p.thoiGian.slice(0, 10) > den) return false;
        return true;
    });


    document.querySelectorAll('.sap').forEach(btn=>{
        const cot = btn.dataset.sort;
        btn.textContent = (cot==='gia'?'Giá trị ':'Thời gian ') + (sapXep.cot!==cot?'↕':sapXep.chieu===1?'↑':'↓');
        btn.onclick=()=>{
            sapXep={cot,chieu:sapXep.cot===cot?-sapXep.chieu:1};
            renderDanhSachPhieu();
        };
    });
    if(sapXep.cot) filtered.sort((a,b)=>sapXep.chieu*(sapXep.cot==='gia'?giaTriPhieu(a)-giaTriPhieu(b):String(a.thoiGian||'').localeCompare(String(b.thoiGian||''))));
    const tbody = document.getElementById('ds-phieu');
    const emptyEl = document.getElementById('khong-co');

    if (!filtered.length) {
        tbody.innerHTML = '';
        emptyEl.hidden = false;
        return;
    }
    emptyEl.hidden = true;

    tbody.innerHTML = filtered.map((p, idx) => {
        const tong = giaTriPhieu(p);
        const tagCls = p.tinhTrang === 'Đã Duyệt' ? 'da-duyet' : (p.tinhTrang === 'Từ Chối' ? 'tu-choi' : 'cho');
        const duyetBtns = (STATE.canApprove && p.tinhTrang === 'Chờ Phê Duyệt')
            ? `<button class="icon-thao-tac" title="Phê duyệt" onclick="duyetHoacTuChoiPhieu('${escapeHtml(p.ma)}', 'approve')">✅</button>
               <button class="icon-thao-tac" title="Từ chối" onclick="duyetHoacTuChoiPhieu('${escapeHtml(p.ma)}', 'reject')">❌</button>`
            : '';
        const editBtns = (p.tinhTrang !== 'Đã Duyệt')
            ? `<button class="icon-thao-tac" title="Sửa" onclick="moFormPhieu('edit', '${cfg.loai}', '${cfg.nv}', '${escapeHtml(p.ma)}')">✏️</button>
               <button class="icon-thao-tac" title="Xóa" onclick="xoaPhieu('${escapeHtml(p.ma)}')">🗑️</button>`
            : `<button class="icon-thao-tac" title="Xem chi tiết" onclick="moFormPhieu('view', '${cfg.loai}', '${cfg.nv}', '${escapeHtml(p.ma)}')">👁️</button>`;

        return `
            <tr>
                <td>${idx + 1}</td>
                <td title="${escapeHtml(p.tenKho || p.maKho || '')}"><strong>${escapeHtml(p.ma)}</strong></td>

                <td class="trai">${escapeHtml(p.nguon || '-')}</td>
                <td class="so">${tong.toLocaleString('en-US')} đ</td>
                <td>${escapeHtml((p.thoiGian || '').replace('T', ' '))}</td>
                <td><span class="tag ${tagCls}">${escapeHtml(p.tinhTrang)}</span></td>
                <td>${duyetBtns}${editBtns}</td>
            </tr>
        `;
    }).join('');
}

function bindFormEvents() {
    const fNguon = document.getElementById('f-nguon');
    const fMaNguon = document.getElementById('f-manguon');

    fNguon?.addEventListener('change', () => {
        fMaNguon.value = fNguon.value;
        const n = STATE.nguonHang.find(x => x.ma === fNguon.value);
        if (n) {
            document.getElementById('f-sdt').value = n.sdt || '';
            document.getElementById('f-diachi').value = n.diaChi || '';
        }
        clearFieldError('f-nguon');
    });

    fMaNguon?.addEventListener('change', () => {
        fNguon.value = fMaNguon.value;
        fNguon.dispatchEvent(new Event('change'));
    });

    const checkKhoTrung = () => {
        clearFieldError('f-khonhan');
        if (STATE.formNghiepVu === 'xuat_dieu_chuyen') {
            const kx = document.getElementById('f-kho').value;
            const kn = document.getElementById('f-khonhan').value;
            if (kx && kn && kx === kn) {
                setFieldError('f-khonhan', 'Kho nhận phải khác kho xuất');
                document.getElementById('btn-luu-phieu').disabled = true;
                return;
            }
        }
        document.getElementById('btn-luu-phieu').disabled = false;
    };
    document.getElementById('f-kho')?.addEventListener('change', () => {
        checkKhoTrung();
        renderBangHangForm();
    });
    document.getElementById('f-khonhan')?.addEventListener('change', checkKhoTrung);

    document.getElementById('f-lenh')?.addEventListener('change', (e) => {
        const lenh = STATE.lenhDieuChuyen.find(l => l.ma === e.target.value);
        if (!lenh) return;
        document.getElementById('f-kho').value = lenh.maKhoNhap || '';
        STATE.formItems = (lenh.ds || []).map(it => ({
            ma: it.ma, ten: it.ten, dvt: it.dvt, trangThai: 'Bình Thường',
            gia: Number(it.gia || 0), slGoc: Number(it.sl || 0), sl: Number(it.sl || 0), ck: Number(it.ck || 0), ghiChu: ''
        }));
        renderBangHangForm();
    });

    document.getElementById('f-nvbh-search')?.addEventListener('change', (e) => {
        clearFieldError('f-nvbh-search');
        const val = e.target.value.trim();
        const found = STATE.nvbh.find(nv => `${nv.ma} - ${nv.ten}`.toLowerCase() === val.toLowerCase() || nv.ma.toLowerCase() === val.toLowerCase() || nv.ten.toLowerCase() === val.toLowerCase());
        if (!found) {
            document.getElementById('f-nvbh').value = '';
            setFieldError('f-nvbh-search', 'Nhân viên không tồn tại hoặc đã ngừng hoạt động trong danh mục');
        } else {
            document.getElementById('f-nvbh').value = found.ma;
            document.getElementById('f-sdt').value = found.sdt || '';
        }
    });

    document.getElementById('scan-barcode')?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            themHangTuMaVach();
        }
    });
}

function moFormPhieu(mode, loai, nghiepVu, maPhieu = '') {
    STATE.formMode = mode;
    STATE.formLoai = loai;
    STATE.formNghiepVu = nghiepVu;
    STATE.formItems = [];

    document.querySelectorAll('.content > .view').forEach(v => v.hidden = true);
    document.getElementById('view-form').hidden = false;

    document.querySelectorAll('.field-error').forEach(el => el.hidden = true);
    document.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));

    const isNcc = ['nhap_ncc', 'xuat_hoan_ncc'].includes(nghiepVu);
    const isXuatNb = nghiepVu === 'xuat_dieu_chuyen';
    const isNhapNb = nghiepVu === 'nhap_dieu_chuyen';
    const isNvbh = ['xuat_nvbh', 'nhap_tra_lai_nvbh'].includes(nghiepVu);

    document.getElementById('wrap-f-nguon').hidden = !isNcc;
    document.getElementById('wrap-f-manguon').hidden = !isNcc;
    document.getElementById('wrap-f-khonhan').hidden = !isXuatNb;
    document.getElementById('wrap-f-lenh').hidden = !isNhapNb;
    document.getElementById('wrap-f-nvbh').hidden = !isNvbh;

    document.getElementById('th-sl-goc').hidden = !isNhapNb;
    document.getElementById('th-ghi-chu').hidden = !isNhapNb;
    document.getElementById('td-tong-colspan').colSpan = isNhapNb ? 10 : 9;

    document.getElementById('lbl-f-kho').textContent = (loai === 'Nhập') ? 'Nhập tại kho' : 'Xuất tại kho';
    document.getElementById('form-tieu-de').textContent = (loai === 'Nhập') ? 'PHIẾU NHẬP KHO' : 'PHIẾU XUẤT KHO';
    document.getElementById('btn-luu-phieu').textContent = (nghiepVu === 'nhap_tra_lai_nvbh') ? 'Xác nhận thu hồi' : 'Lưu & Gửi phê duyệt';

    const selNv = document.getElementById('f-nghiepvu');
    selNv.innerHTML = `<option value="${nghiepVu}">${nghiepVu}</option>`;

    document.getElementById('f-ma').value = 'Tự động';
    document.getElementById('f-kho').value = STATE.danhMucKho[0]?.ma || '';
    document.getElementById('f-nguon').value = '';
    document.getElementById('f-manguon').value = '';
    document.getElementById('f-khonhan').value = '';
    document.getElementById('f-lenh').value = '';
    document.getElementById('f-nvbh').value = '';
    document.getElementById('f-nvbh-search').value = '';
    document.getElementById('f-sdt').value = '';
    document.getElementById('f-diachi').value = '';
    document.getElementById('f-lydo').value = '';

    const noteEl = document.getElementById('form-trang-thai-note');
    noteEl.hidden = true;

    if (maPhieu) {
        const list = (loai === 'Nhập') ? STATE.phieuNhap : STATE.phieuXuat;
        const p = list.find(x => x.ma === maPhieu);
        if (p) {
            document.getElementById('f-ma').value = p.ma;
            document.getElementById('f-kho').value = p.maKho;
            document.getElementById('f-nguon').value = p.maNguon || '';
            document.getElementById('f-manguon').value = p.maNguon || '';
            document.getElementById('f-nvbh').value = p.maNvbh || '';
            const nvObj = STATE.nvbh.find(n => n.ma === p.maNvbh);
            if (nvObj) document.getElementById('f-nvbh-search').value = `${nvObj.ma} - ${nvObj.ten}`;
            document.getElementById('f-sdt').value = p.sdt || '';
            document.getElementById('f-diachi').value = p.diaChi || '';
            document.getElementById('f-lydo').value = p.lyDo || '';
            STATE.formItems = JSON.parse(JSON.stringify(p.ds || []));

            if (p.lyDoTuChoi) {
                noteEl.textContent = `Phiếu bị từ chối với lý do: ${p.lyDoTuChoi}`;
                noteEl.className = 'alert-banner alert-error';
                noteEl.hidden = false;
            }
        }
    }

    const readOnly = (mode === 'view');
    document.getElementById('bar-them-hang').hidden = readOnly;
    document.getElementById('btn-luu-phieu').hidden = readOnly;
    document.getElementById('btn-luu-duyet').hidden = readOnly || !STATE.canApprove;
    renderBangHangForm();
}

function quayVePhieu() {
    handleRoute();
}

function themHangTuMaVach() {
    const inp = document.getElementById('scan-barcode');
    const code = inp.value.trim();
    clearFieldError('scan-barcode');
    if (!code) return;

    const sp = STATE.danhMucHang.find(h =>
        (h.maVach && h.maVach.toLowerCase() === code.toLowerCase()) ||
        h.ma.toLowerCase() === code.toLowerCase()
    );

    if (!sp) {
        setFieldError('scan-barcode', 'Sản phẩm chưa có trong danh mục hệ thống');
        alert('Sản phẩm chưa có trong danh mục hệ thống');
        return;
    }

    themSanPhamVaoBang(sp);
    inp.value = '';
    inp.focus();
}

function themHangTuChon() {
    const ma = document.getElementById('chon-hang').value;
    if (!ma) return;
    const sp = STATE.danhMucHang.find(h => h.ma === ma);
    if (sp) themSanPhamVaoBang(sp);
}

function themSanPhamVaoBang(sp) {
    const exist = STATE.formItems.find(x => x.ma === sp.ma && (x.trangThai || 'Bình Thường') === 'Bình Thường');
    if (exist) {
        exist.sl += 1;
    } else {
        STATE.formItems.push({
            ma: sp.ma,
            ten: sp.ten,
            dvt: sp.dvt,
            trangThai: 'Bình Thường',
            gia: Number(sp.gia || 0),
            sl: 1,
            ck: 0,
            ghiChu: ''
        });
    }
    renderBangHangForm();
}

function renderBangHangForm() {
    const tbody = document.getElementById('ds-hang-form');
    const maKho = document.getElementById('f-kho').value;
    const isNhapNb = STATE.formNghiepVu === 'nhap_dieu_chuyen';
    const isThuHoiNvbh = STATE.formNghiepVu === 'nhap_tra_lai_nvbh';
    const isXuat = STATE.formLoai === 'Xuất';

    let tongTien = 0;
    let coLoiTonKho = false;

    tbody.innerHTML = STATE.formItems.map((it, idx) => {
        const sp = STATE.danhMucHang.find(h => h.ma === it.ma);
        const ton = (sp && sp.tonTheoKho && sp.tonTheoKho[maKho] !== undefined) ? Number(sp.tonTheoKho[maKho]) : 0;
        const vuotTon = isXuat && (it.sl > ton);
        if (vuotTon) coLoiTonKho = true;

        const thieuHang = isNhapNb && (it.slGoc !== undefined) && (it.sl < it.slGoc);
        const biLoi = it.trangThai === 'Bị Lỗi';
        const thanhTien = Math.round(it.gia * it.sl * (1 - (it.ck || 0) / 100));
        tongTien += thanhTien;

        const rowClass = thieuHang ? 'row-warning' : (biLoi ? 'row-faulty' : '');

        return `
            <tr class="${rowClass}">
                <td>${idx + 1}</td>
                <td class="trai">${escapeHtml(it.ten)}</td>
                <td>${escapeHtml(it.ma)}</td>
                <td><input class="dvt" value="${escapeHtml(it.dvt || '')}" onchange="STATE.formItems[${idx}].dvt=this.value"></td>
                <td>
                    ${isThuHoiNvbh
                        ? `<select onchange="STATE.formItems[${idx}].trangThai=this.value; renderBangHangForm();">
                               <option value="Bình Thường" ${!biLoi ? 'selected' : ''}>Bình Thường</option>
                               <option value="Bị Lỗi" ${biLoi ? 'selected' : ''}>Hàng lỗi (Faulty)</option>
                           </select>`
                        : `<span class="tag ${biLoi ? 'faulty' : 'da-duyet'}">${escapeHtml(it.trangThai || 'Bình Thường')}</span>`
                    }
                </td>
                <td><input type="number" class="num" min="0" value="${it.gia}" onchange="STATE.formItems[${idx}].gia=Number(this.value); renderBangHangForm();"></td>
                ${isNhapNb ? `<td><strong>${it.slGoc ?? it.sl}</strong></td>` : ''}
                <td>
                    <input type="number" class="num ${vuotTon ? 'input-error' : ''}" min="1" value="${it.sl}"
                        onchange="STATE.formItems[${idx}].sl=Math.max(1, Number(this.value)); renderBangHangForm();">
                    ${vuotTon ? `<span class="field-error">Số lượng tồn kho không đủ để thực hiện xuất trả (Tồn: ${ton})</span>` : ''}
                </td>
                <td><input type="number" class="num" min="0" max="100" value="${it.ck || 0}" onchange="STATE.formItems[${idx}].ck=Number(this.value); renderBangHangForm();"></td>
                <td class="so">${thanhTien.toLocaleString('en-US')}</td>
                ${isNhapNb
                    ? `<td><input type="text" id="ghi-chu-thieu-${idx}" placeholder="${thieuHang ? 'Bắt buộc ghi chú (VD: Giao thiếu)...' : ''}"
                           class="${thieuHang && !(it.ghiChu || '').trim() ? 'input-error' : ''}"
                           value="${escapeHtml(it.ghiChu || '')}" onchange="STATE.formItems[${idx}].ghiChu=this.value"></td>`
                    : ''
                }
                <td><button type="button" class="nut-xoa" onclick="STATE.formItems.splice(${idx},1); renderBangHangForm();">🗑️</button></td>
            </tr>
        `;
    }).join('');

    document.getElementById('tong-tien').textContent = tongTien.toLocaleString('en-US');
    document.getElementById('btn-luu-phieu').disabled = coLoiTonKho;
    document.getElementById('btn-luu-duyet').disabled = coLoiTonKho;
}

async function luuPhieu(duyetNgay) {
    const ma = document.getElementById('f-ma').value;
    const maKho = document.getElementById('f-kho').value;
    const maKhoNhan = document.getElementById('f-khonhan').value;
    const maNguon = document.getElementById('f-nguon').value;
    const maNvbh = document.getElementById('f-nvbh').value;
    const maLenh = document.getElementById('f-lenh').value;

    if (['nhap_ncc', 'xuat_hoan_ncc'].includes(STATE.formNghiepVu) && !maNguon) {
        setFieldError('f-nguon', 'Vui lòng chọn nhà cung cấp');
        document.getElementById('f-nguon').scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    if (STATE.formNghiepVu === 'xuat_dieu_chuyen' && maKho === maKhoNhan) {
        setFieldError('f-khonhan', 'Kho nhận phải khác kho xuất');
        return;
    }

    if (['xuat_nvbh', 'nhap_tra_lai_nvbh'].includes(STATE.formNghiepVu) && !maNvbh) {
        setFieldError('f-nvbh-search', 'Nhân viên không tồn tại hoặc đã ngừng hoạt động trong danh mục');
        return;
    }

    // TC-05.02: Bắt buộc nhập ghi chú khi số lượng thực nhận < số lượng xuất gốc
    if (STATE.formNghiepVu === 'nhap_dieu_chuyen') {
        for (let i = 0; i < STATE.formItems.length; i++) {
            const it = STATE.formItems[i];
            if (it.slGoc !== undefined && it.sl < it.slGoc && !(it.ghiChu || '').trim()) {
                const gcEl = document.getElementById(`ghi-chu-thieu-${i}`);
                if (gcEl) {
                    gcEl.classList.add('input-error');
                    gcEl.focus();
                }
                alert('Vui lòng nhập ghi chú cho mặt hàng giao thiếu (VD: Giao thiếu).');
                return;
            }
        }
    }

    const payload = {
        action: 'save',
        ma: ma === 'Tự động' ? '' : ma,
        loaiPhieu: STATE.formLoai,
        nghiepVu: STATE.formNghiepVu,
        maKho,
        maKhoNhan,
        maNguon,
        maNvbh,
        maLenh,
        sdt: document.getElementById('f-sdt').value.trim(),
        diaChi: document.getElementById('f-diachi').value.trim(),
        lyDo: document.getElementById('f-lydo').value.trim(),
        ds: STATE.formItems,
        duyetNgay
    };

    const res = await fetch('api/phieu_kho.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!data.ok) {
        alert(data.message);
        return;
    }

    capNhatDanhSachPhieuLocal(data.phieu);
    dongBoDuLieuTonKho(data);
    alert(data.message);
    quayVePhieu();
}

function capNhatDanhSachPhieuLocal(phieu) {
    if (!phieu) return;
    const key = phieu.loaiPhieu === 'Nhập' ? 'phieuNhap' : 'phieuXuat';
    const idx = STATE[key].findIndex(x => x.ma === phieu.ma);
    if (idx >= 0) STATE[key][idx] = phieu;
    else STATE[key].unshift(phieu);
}

function dongBoDuLieuTonKho(data) {
    if (!data) return;
    dongBoDuLieuTonKho(data);
    if (data.danhMucHang) STATE.danhMucHang = data.danhMucHang;
    if (data.duLieuMenu) {
        STATE.duLieuMenu = data.duLieuMenu;
        if (Array.isArray(data.duLieuMenu['nguon-hang']?.rows)) {
            STATE.nguonHang = data.duLieuMenu['nguon-hang'].rows.map(r => ({
                ma: r['Mã nguồn'] || '',
                ten: r['Tên nguồn'] || '',
                loai: r['Loại nguồn'] || '',
                sdt: r['Số điện thoại'] || '',
                diaChi: r['Địa chỉ'] || ''
            }));
        }
    }
}

/* ---------- Modal Từ chối phê duyệt (TC-09.02 & TC-09.04) ---------- */
function moModalTuChoi(onSubmit) {
    const body = document.getElementById('modal-body');
    const title = document.getElementById('modal-title');
    title.textContent = 'Từ chối phê duyệt';
    body.innerHTML = `
        <div class="o" style="flex-direction:column; gap:6px;">
            <label for="m-lydo-tuchoi" style="width:auto; text-align:left; font-weight:600;">Lý do từ chối *</label>
            <textarea id="m-lydo-tuchoi" rows="3" placeholder="Nhập lý do từ chối phê duyệt..."></textarea>
            <span class="field-error" id="err-m-lydo-tuchoi" hidden>Vui lòng nhập lý do từ chối phê duyệt</span>
        </div>
    `;
    const btn = document.getElementById('modal-submit-btn');
    btn.textContent = 'Xác nhận từ chối';
    btn.onclick = () => {
        const inp = document.getElementById('m-lydo-tuchoi');
        const err = document.getElementById('err-m-lydo-tuchoi');
        const val = (inp.value || '').trim();
        if (!val) {
            inp.classList.add('input-error');
            err.hidden = false;
            inp.focus();
            return;
        }
        dongModalChung();
        btn.textContent = 'Lưu lại';
        onSubmit(val);
    };
    document.getElementById('modal-chung').hidden = false;
}

async function duyetHoacTuChoiPhieu(ma, action) {
    if (action === 'reject') {
        moModalTuChoi(async (lyDoTuChoi) => {
            const res = await fetch('api/phieu_kho.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'reject', ma, lyDoTuChoi })
            });
            const data = await res.json();
            if (!data.ok) {
                alert(data.message);
                return;
            }
            capNhatDanhSachPhieuLocal(data.phieu);
            dongBoDuLieuTonKho(data);
            alert(data.message);
            renderDanhSachPhieu();
        });
        return;
    }

    if (!confirm(`Xác nhận phê duyệt phiếu ${ma}?`)) return;
    const res = await fetch('api/phieu_kho.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'approve', ma })
    });
    const data = await res.json();
    if (!data.ok) {
        alert(data.message);
        return;
    }
    capNhatDanhSachPhieuLocal(data.phieu);
    dongBoDuLieuTonKho(data);
    alert(data.message);
    renderDanhSachPhieu();
}

async function xoaPhieu(ma) {
    if (!confirm(`Bạn có chắc muốn xóa phiếu ${ma}?`)) return;
    const res = await fetch('api/phieu_kho.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', ma })
    });
    const data = await res.json();
    if (!data.ok) {
        alert(data.message);
        return;
    }
    STATE.phieuXuat = STATE.phieuXuat.filter(x => x.ma !== ma);
    STATE.phieuNhap = STATE.phieuNhap.filter(x => x.ma !== ma);
    dongBoDuLieuTonKho(data);
    alert(data.message);
    renderDanhSachPhieu();
}

/* ---------- 5. Danh mục CRUD (UC-13..UC-18), Báo cáo (UC-10..UC-12, UC-20), Lệnh & Nhật ký ---------- */
function chuanBiManHinhMuc(hash) {
    const titles = {
        'lenh-xuat-nb': 'Xuất - nhập Nội bộ > Lệnh xuất kho',
        'lenh-nhap-nb': 'Xuất - nhập Nội bộ > Lệnh nhập kho',
        'bc-nhap': 'Báo cáo thống kê > Báo cáo nhập kho',
        'bc-ton': 'Báo cáo thống kê > Báo cáo tồn kho',
        'bc-xuat-nhap-ton': 'Báo cáo thống kê > Báo cáo xuất nhập tồn',
        'bc-tong-the': 'Báo cáo thống kê > Báo cáo tổng thể toàn hệ thống',
        'nguon-hang': 'Danh mục > Nguồn hàng xuất - nhập',
        'hang-hoa': 'Danh mục > Danh mục hàng hóa',
        'hop-dong': 'Danh mục > Hợp đồng',
        'vi-tri-kho': 'Danh mục > Sơ đồ vị trí kho',
        'tai-khoan': 'Quản trị hệ thống > Tài khoản người dùng',
        'chi-nhanh-kho': 'Quản trị hệ thống > Chi nhánh / Kho hàng',
        'nhat-ky': 'Quản trị hệ thống > Nhật ký hoạt động',
    };
    document.getElementById('ten-trang-khac').textContent = titles[hash] || hash;
    document.getElementById('thong-bao-muc').hidden = true;

    document.querySelectorAll('#bo-loc-muc .input-error').forEach(el => el.classList.remove('input-error'));

    const isCrud = CRUD_VIEWS.includes(hash);
    const isLenh = LENH_VIEWS.includes(hash);
    const isBaoCao = ['bc-nhap', 'bc-ton', 'bc-xuat-nhap-ton', 'bc-tong-the'].includes(hash);

    document.getElementById('btn-them-muc').hidden = !(isCrud || isLenh);
    const btnXuat = document.getElementById('btn-xuat-bao-cao');
    btnXuat.hidden = !isBaoCao;
    btnXuat.textContent = (hash === 'bc-xuat-nhap-ton') ? '⬇ Tải báo cáo (.xls)' : '⬇ Xuất báo cáo (.xls)';


    const fields = {
        'hang-hoa':['Mã hàng','Tên hàng'],
        'nguon-hang':['Mã nguồn','Tên nguồn','Loại nguồn','Số điện thoại'],
        'lenh-xuat-nb':['Mã lệnh','Kho nhập','Phê duyệt','Từ ngày','Đến ngày'],
        'lenh-nhap-nb':['Mã lệnh','Kho xuất','Phê duyệt','Từ ngày','Đến ngày']
    }[hash] || [];
    document.getElementById('tim-muc').value='';
    const box=document.getElementById('loc-rieng');
    box.replaceChildren();
    for(const field of fields){
        const label=document.createElement('label');
        label.className='dong';
        label.textContent=({'Kho nhập':'Nguồn nhận','Kho xuất':'Nguồn xuất','Phê duyệt':'Tình trạng','Mã hàng':'Mã hàng hóa','Tên hàng':'Tên hàng hóa'})[field]||field;
        const choose=['Loại nguồn','Kho nhập','Kho xuất','Phê duyệt'].includes(field);
        const el=document.createElement(choose?'select':'input');
        if(choose){
            el.add(new Option('Tất cả',''));
            for(const v of new Set((STATE.duLieuMenu[hash]?.rows||[]).map(r=>r[field]).filter(Boolean))) el.add(new Option(v,v));
        }else el.type=field.endsWith('ngày')?'date':'text';
        el.dataset.field=field;
        el.oninput=veBangMucDangChon;
        label.append(el);
        box.append(label);
    }
    document.getElementById('btn-them-muc').textContent=({'hang-hoa':'+ Thêm hàng hóa','nguon-hang':'+ Thêm mới nguồn','lenh-nhap-nb':'+ Tạo lệnh nhập','lenh-xuat-nb':'+ Tạo lệnh xuất'})[hash]||'+ Thêm mới';
    document.getElementById('wrap-loc-tu-khoa').hidden = fields.length>0 || isBaoCao || hash === 'nhat-ky';
    document.getElementById('wrap-loc-ngay-tu').hidden = !['bc-nhap', 'nhat-ky'].includes(hash);
    document.getElementById('wrap-loc-ngay-den').hidden = !['bc-nhap', 'nhat-ky'].includes(hash);
    document.getElementById('wrap-loc-ncc').hidden = hash !== 'bc-nhap';
    document.getElementById('wrap-loc-ton').hidden = hash !== 'bc-ton';
    document.getElementById('wrap-loc-ky').hidden = hash !== 'bc-xuat-nhap-ton';
    document.getElementById('wrap-loc-user').hidden = hash !== 'nhat-ky';
    document.getElementById('wrap-loc-action').hidden = hash !== 'nhat-ky';

    if (hash === 'bc-nhap') {
        const s = document.getElementById('muc-ncc');
        const menuNcc = (STATE.duLieuMenu['nguon-hang']?.rows || []).map(r => ({
            ma: r['Mã nguồn'] || '',
            ten: r['Tên nguồn'] || '',
            loai: r['Loại nguồn'] || ''
        })).filter(x => x.ten);
        const bcNcc = (STATE.duLieuMenu['bc-nhap']?.rows || []).map(r => ({
            ma: '',
            ten: (r['Nhà cung cấp'] || '').trim(),
            loai: ''
        })).filter(x => x.ten);

        const baseList = STATE.nguonHang.length ? STATE.nguonHang : menuNcc;
        const nccOnly = baseList.filter(n => !n.loai || /nhà cung cấp|ncc/i.test(n.loai));
        const nguonList = nccOnly.length ? nccOnly : baseList;

        const seen = new Set();
        const options = [];
        [...nguonList, ...bcNcc].forEach(n => {
            const ten = (n.ten || '').trim();
            if (!ten || seen.has(ten)) return;
            seen.add(ten);
            options.push(`<option value="${escapeHtml(ten)}">${escapeHtml(ten)}</option>`);
        });
        s.innerHTML = '<option value="">-- Tất cả NCC --</option>' + options.join('');
    }
    if (hash === 'bc-ton') {
        const s = document.getElementById('muc-tieu-chi-ton');
        const loaiList = [...new Set(STATE.danhMucHang.map(h => h.loaiSp).filter(Boolean))];
        s.innerHTML = '<option value="">-- Chọn kho / loại SP --</option>' +
            STATE.danhMucKho.map(k => `<option value="kho:${escapeHtml(k.ma)}">Kho: ${escapeHtml(k.ten)}</option>`).join('') +
            loaiList.map(l => `<option value="loai:${escapeHtml(l)}">Loại SP: ${escapeHtml(l)}</option>`).join('');
    }

    veBangMucDangChon();
}

function parseVnDateToIso(str) {
    const m = String(str || '').match(/^(\d{2})\/(\d{2})\/(\d{4})/);
    return m ? `${m[3]}-${m[2]}-${m[1]}` : String(str || '').slice(0, 10);
}

async function thucHienLocMuc() {
    const hash = STATE.currentView;
    const alertEl = document.getElementById('thong-bao-muc');
    alertEl.hidden = true;
    document.querySelectorAll('#bo-loc-muc .input-error').forEach(el => el.classList.remove('input-error'));

    // TC-10.03 & TC-10.04: Báo cáo nhập kho
    if (hash === 'bc-nhap') {
        const elTu = document.getElementById('muc-tu-ngay');
        const elDen = document.getElementById('muc-den-ngay');
        const tu = elTu.value;
        const den = elDen.value;
        if (!tu || !den) {
            if (!tu) elTu.classList.add('input-error');
            if (!den) elDen.classList.add('input-error');
            alertEl.textContent = 'Vui lòng chọn đầy đủ khoảng thời gian thống kê';
            alertEl.className = 'alert-banner alert-error';
            alertEl.hidden = false;
            return;
        }
        if (tu > den) {
            elTu.classList.add('input-error');
            elDen.classList.add('input-error');
            alertEl.textContent = 'Ngày bắt đầu không được lớn hơn ngày kết thúc';
            alertEl.className = 'alert-banner alert-error';
            alertEl.hidden = false;
            return;
        }
    }

    // TC-11.02: Báo cáo tồn kho
    if (hash === 'bc-ton') {
        const elTc = document.getElementById('muc-tieu-chi-ton');
        if (!elTc.value) {
            elTc.classList.add('input-error');
            alertEl.textContent = 'Vui lòng chọn tiêu chí lọc để xem báo cáo';
            alertEl.className = 'alert-banner alert-error';
            alertEl.hidden = false;
            return;
        }
    }

    // TC-12.02 & TC-12.04: Báo cáo xuất nhập tồn
    if (hash === 'bc-xuat-nhap-ton') {
        const elKy = document.getElementById('muc-ky-bc');
        const ky = elKy.value;
        if (!ky) {
            elKy.classList.add('input-error');
            alertEl.textContent = 'Vui lòng chọn kỳ báo cáo cần xem';
            alertEl.className = 'alert-banner alert-error';
            alertEl.hidden = false;
            return;
        }
        try {
            const res = await fetch('api/danh_muc.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ entity: 'bc-xuat-nhap-ton', action: 'filter', ky })
            });
            const data = await res.json();
            if (!data.ok) throw new Error(data.message || 'Error');
            STATE.duLieuMenu['bc-xuat-nhap-ton'].rows = data.rows || [];
        } catch (e) {
            alertEl.textContent = 'Không thể tải dữ liệu báo cáo. Vui lòng thử lại sau';
            alertEl.className = 'alert-banner alert-error';
            alertEl.hidden = false;
            return;
        }
    }

    // TC-19.03: Nhật ký hoạt động
    if (hash === 'nhat-ky') {
        const elTu = document.getElementById('muc-tu-ngay');
        const elDen = document.getElementById('muc-den-ngay');
        const tu = elTu.value;
        const den = elDen.value;
        if (tu && den && tu > den) {
            elTu.classList.add('input-error');
            elDen.classList.add('input-error');
            alertEl.textContent = 'Khoảng thời gian không hợp lệ. Vui lòng kiểm tra lại';
            alertEl.className = 'alert-banner alert-error';
            alertEl.hidden = false;
            return;
        }
    }

    veBangMucDangChon();
}

function layDuLieuMucDaLoc() {
    const hash = STATE.currentView;
    const entry = STATE.duLieuMenu[hash] || { rows: [] };
    let rows = entry.rows || [];


    for(const el of document.querySelectorAll('#loc-rieng [data-field]')){
        const f=el.dataset.field, v=el.value.trim().toLowerCase();
        if(!v) continue;
        rows=rows.filter(r=>{
            if(f==='Từ ngày') return parseVnDateToIso(r['Ngày tạo'])>=v;
            if(f==='Đến ngày') return parseVnDateToIso(r['Ngày tạo'])<=v;
            const val=String(r[f]??'').toLowerCase();
            return el.tagName==='SELECT'?val===v:val.includes(v);
        });
    }
    const kw = (document.getElementById('tim-muc')?.value || '').trim().toLowerCase();
    if (kw) {
        rows = rows.filter(r => Object.values(r).some(v => String(v ?? '').toLowerCase().includes(kw)));
    }

    if (hash === 'bc-nhap') {
        const ncc = document.getElementById('muc-ncc').value;
        const tu = document.getElementById('muc-tu-ngay').value;
        const den = document.getElementById('muc-den-ngay').value;
        rows = rows.filter(r => {
            if (ncc && String(r['Nhà cung cấp'] || '').trim().toLowerCase() !== ncc.trim().toLowerCase() && !String(r['Nhà cung cấp'] || '').toLowerCase().includes(ncc.trim().toLowerCase())) return false;
            const d = parseVnDateToIso(r['Ngày']);
            if (tu && d < tu) return false;
            if (den && d > den) return false;
            return true;
        });
    }
    if (hash === 'bc-ton') {
        const tc = document.getElementById('muc-tieu-chi-ton').value;
        if (tc.startsWith('kho:')) {
            const kho = tc.slice(4);
            rows = rows.filter(r => String(r['Mã kho'] || '') === kho);
        } else if (tc.startsWith('loai:')) {
            const loai = tc.slice(5);
            rows = rows.filter(r => String(r['Loại SP'] || '') === loai);
        }
    }
    if (hash === 'nhat-ky') {
        const u = document.getElementById('muc-user').value.trim().toLowerCase();
        const act = document.getElementById('muc-action').value.toLowerCase();
        const tu = document.getElementById('muc-tu-ngay').value;
        const den = document.getElementById('muc-den-ngay').value;
        rows = rows.filter(r => {
            if (u && !String(r['Người thực hiện'] || '').toLowerCase().includes(u)) return false;
            if (act && !String(r['Loại thao tác'] || '').toLowerCase().includes(act)) return false;
            const d = String(r['Thời gian'] || '').slice(0, 10);
            if (tu && d && d < tu) return false;
            if (den && d && d > den) return false;
            return true;
        });
    }
    return rows;
}

function veBangMucDangChon() {
    const hash = STATE.currentView;
    const rows = layDuLieuMucDaLoc();

    const isCrud = CRUD_VIEWS.includes(hash);
    const isLenh = LENH_VIEWS.includes(hash);
    const thead = document.getElementById('thead-muc-dong');
    const tbody = document.getElementById('tbody-muc-dong');
    const emptyEl = document.getElementById('khong-co-muc');
    document.getElementById('thong-tin-bang').textContent = `Tổng số bản ghi: ${rows.length}`;

    if (!rows.length) {
        thead.innerHTML = '';
        tbody.innerHTML = '';
        const emptyMsgs = {
            'bc-nhap': 'Không tìm thấy dữ liệu nhập kho phù hợp với điều kiện tìm kiếm',
            'bc-ton': 'Không tìm thấy dữ liệu tồn kho phù hợp với điều kiện tìm kiếm',
            'bc-xuat-nhap-ton': 'Không tìm thấy dữ liệu xuất nhập tồn trong kỳ báo cáo đã chọn',
            'nhat-ky': 'Không tìm thấy nhật ký hoạt động phù hợp với điều kiện tìm kiếm',
        };
        emptyEl.textContent = emptyMsgs[hash] || 'Không có dữ liệu phù hợp trong bảng này.';
        emptyEl.hidden = false;
        return;
    }

    emptyEl.hidden = true;
    const cols = ({
        'hang-hoa':['Tên hàng','Mã hàng','Loại sản phẩm','Đơn vị tính','Mã vạch'],
        'nguon-hang':['Tên nguồn','Loại nguồn','Mã nguồn','Số điện thoại','Địa chỉ']
    })[hash] || Object.keys(rows[0]);
    const hasActionCol = isCrud || isLenh;
    thead.innerHTML = `<tr><th>STT</th>${cols.map(c => `<th>${escapeHtml(c)}</th>`).join('')}${hasActionCol ? '<th>Thao tác</th>' : ''}</tr>`;

    tbody.innerHTML = rows.map((r, i) => {
        const pk = hash==='hang-hoa'?r['Mã hàng']:hash==='nguon-hang'?r['Mã nguồn']:r[cols[0]];
        const rowJson = encodeURIComponent(JSON.stringify(r));
        let actions = '';
        if (isCrud) {
            actions = `<td>
                <button class="icon-thao-tac" title="Sửa" onclick="moModalSuaMuc('${rowJson}')">✏️</button>
                <button class="icon-thao-tac" title="Xóa" onclick="xoaBanGhiMuc('${escapeHtml(pk)}')">🗑️</button>
            </td>`;
        } else if (isLenh) {
            const tt = r['Phê duyệt'] || '';
            const duyetBtns = (STATE.canApprove && tt === 'Chờ Phê Duyệt')
                ? `<button class="icon-thao-tac" title="Phê duyệt" onclick="xuLyLenh('${escapeHtml(pk)}', 'approve')">✅</button>
                   <button class="icon-thao-tac" title="Từ chối" onclick="xuLyLenh('${escapeHtml(pk)}', 'reject')">❌</button>`
                : '';
            const delBtn = (tt !== 'Đã Duyệt')
                ? `<button class="icon-thao-tac" title="Xóa" onclick="xuLyLenh('${escapeHtml(pk)}', 'delete')">🗑️</button>`
                : '';
            actions = `<td>${duyetBtns}${delBtn}</td>`;
        }
        return `<tr><td>${i + 1}</td>${cols.map(c => `<td>${escapeHtml(r[c] ?? '')}</td>`).join('')}${actions}</tr>`;
    }).join('');
}

/* ---------- Modal Thêm / Sửa cho UC-13..UC-18 & Lệnh điều chuyển ---------- */
function moModalThemMuc() {
    if (LENH_VIEWS.includes(STATE.currentView)) {
        moModalThemLenh();
        return;
    }
    moModalFormMuc(false, {});
}
function moModalSuaMuc(encoded) {
    moModalFormMuc(true, JSON.parse(decodeURIComponent(encoded)));
}
function dongModalChung() {
    document.getElementById('modal-chung').hidden = true;
}

function moModalThemLenh() {
    const loai = (STATE.currentView === 'lenh-nhap-nb') ? 'Nhập' : 'Xuất';
    const body = document.getElementById('modal-body');
    document.getElementById('modal-title').textContent = `Thêm mới Lệnh ${loai} nội bộ`;
    const optKho = STATE.danhMucKho.map(k => `<option value="${escapeHtml(k.ma)}">${escapeHtml(k.ma)} - ${escapeHtml(k.ten)}</option>`).join('');
    const optSp  = STATE.danhMucHang.map(h => `<option value="${escapeHtml(h.ma)}">${escapeHtml(h.ma)} - ${escapeHtml(h.ten)}</option>`).join('');
    body.innerHTML = `
        <div id="modal-err" class="alert-banner alert-error" hidden></div>
        <div class="o"><label>Kho xuất *</label><div class="o-col"><select id="l-kx">${optKho}</select></div></div>
        <div class="o"><label>Kho nhận *</label><div class="o-col"><select id="l-kn">${optKho}</select></div></div>
        <div class="o"><label>Hàng hóa *</label><div class="o-col"><select id="l-sp">${optSp}</select></div></div>
        <div class="o"><label>Số lượng *</label><div class="o-col"><input id="l-sl" type="number" min="1" value="1"></div></div>
        <div class="o"><label>Lý do</label><div class="o-col"><input id="l-lydo" type="text" value="Điều chuyển nội bộ"></div></div>
    `;
    const btn = document.getElementById('modal-submit-btn');
    btn.textContent = 'Lưu lệnh';
    btn.onclick = async () => {
        const kx = document.getElementById('l-kx').value;
        const kn = document.getElementById('l-kn').value;
        const spMa = document.getElementById('l-sp').value;
        const sl = Math.max(1, Number(document.getElementById('l-sl').value || 1));
        const sp = STATE.danhMucHang.find(h => h.ma === spMa);
        const res = await fetch('api/lenh_kho.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'save', loai, maKhoXuat: kx, maKhoNhap: kn,
                lyDo: document.getElementById('l-lydo').value.trim(),
                ds: [{ ma: spMa, dvt: sp?.dvt || '', gia: sp?.gia || 0, sl, ck: 0 }]
            })
        });
        const data = await res.json();
        if (!data.ok) {
            const err = document.getElementById('modal-err');
            err.textContent = data.message;
            err.hidden = false;
            return;
        }
        if (data.lenhList) STATE.lenhDieuChuyen = data.lenhList;
        if (data.duLieuMenu) {
        STATE.duLieuMenu = data.duLieuMenu;
        if (Array.isArray(data.duLieuMenu['nguon-hang']?.rows)) {
            STATE.nguonHang = data.duLieuMenu['nguon-hang'].rows.map(r => ({
                ma: r['Mã nguồn'] || '',
                ten: r['Tên nguồn'] || '',
                loai: r['Loại nguồn'] || '',
                sdt: r['Số điện thoại'] || '',
                diaChi: r['Địa chỉ'] || ''
            }));
        }
    }
        dongModalChung();
        alert(data.message);
        veBangMucDangChon();
    };
    document.getElementById('modal-chung').hidden = false;
}

async function xuLyLenh(ma, action) {
    if (action === 'reject') {
        moModalTuChoi(async (lyDoTuChoi) => {
            const res = await fetch('api/lenh_kho.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'reject', ma, lyDoTuChoi })
            });
            const data = await res.json();
            if (!data.ok) { alert(data.message); return; }
            if (data.lenhList) STATE.lenhDieuChuyen = data.lenhList;
            if (data.duLieuMenu) {
        STATE.duLieuMenu = data.duLieuMenu;
        if (Array.isArray(data.duLieuMenu['nguon-hang']?.rows)) {
            STATE.nguonHang = data.duLieuMenu['nguon-hang'].rows.map(r => ({
                ma: r['Mã nguồn'] || '',
                ten: r['Tên nguồn'] || '',
                loai: r['Loại nguồn'] || '',
                sdt: r['Số điện thoại'] || '',
                diaChi: r['Địa chỉ'] || ''
            }));
        }
    }
            alert(data.message);
            veBangMucDangChon();
        });
        return;
    }
    const msg = action === 'approve' ? `Xác nhận phê duyệt lệnh ${ma}?` : `Bạn có chắc muốn xóa lệnh ${ma}?`;
    if (!confirm(msg)) return;
    const res = await fetch('api/lenh_kho.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, ma })
    });
    const data = await res.json();
    if (!data.ok) { alert(data.message); return; }
    if (data.lenhList) STATE.lenhDieuChuyen = data.lenhList;
    if (data.duLieuMenu) {
        STATE.duLieuMenu = data.duLieuMenu;
        if (Array.isArray(data.duLieuMenu['nguon-hang']?.rows)) {
            STATE.nguonHang = data.duLieuMenu['nguon-hang'].rows.map(r => ({
                ma: r['Mã nguồn'] || '',
                ten: r['Tên nguồn'] || '',
                loai: r['Loại nguồn'] || '',
                sdt: r['Số điện thoại'] || '',
                diaChi: r['Địa chỉ'] || ''
            }));
        }
    }
    alert(data.message);
    veBangMucDangChon();
}

function moModalFormMuc(isEdit, row) {
    const hash = STATE.currentView;
    const body = document.getElementById('modal-body');
    const title = document.getElementById('modal-title');
    title.textContent = (isEdit ? 'Chỉnh sửa: ' : 'Thêm mới: ') + hash;

    const fieldHtml = (id, label, val = '', type = 'text', disabled = false) => `
        <div class="o">
            <label for="${id}">${label}</label>
            <div class="o-col"><input id="${id}" type="${type}" value="${escapeHtml(val ?? '')}" ${disabled ? 'disabled' : ''}></div>
        </div>`;

    const errBox = `<div id="modal-err" class="alert-banner alert-error" hidden></div>`;

    if (hash === 'nguon-hang') {
        body.innerHTML = errBox +
            fieldHtml('m-ma', 'Mã nguồn hàng *', row['Mã nguồn'] || '', 'text', isEdit) +
            fieldHtml('m-ten', 'Tên đơn vị *', row['Tên nguồn'] || '') +
            fieldHtml('m-loai', 'Loại nguồn', row['Loại nguồn'] || 'Nhà cung cấp') +
            fieldHtml('m-sdt', 'Số điện thoại', row['Số điện thoại'] || '') +
            fieldHtml('m-email', 'Email', row['Email'] || '') +
            fieldHtml('m-dc', 'Địa chỉ', row['Địa chỉ'] || '');
    } else if (hash === 'hang-hoa') {
        body.innerHTML = errBox +
            fieldHtml('m-ma', 'Mã hàng *', row['Mã hàng'] || '', 'text', isEdit) +
            fieldHtml('m-ten', 'Tên sản phẩm *', row['Tên hàng'] || '') +
            fieldHtml('m-mv', 'Mã vạch', row['Mã vạch'] || '') +
            fieldHtml('m-loai', 'Loại hàng *', row['Loại sản phẩm'] || '') +
            fieldHtml('m-dvt', 'Đơn vị tính *', row['Đơn vị tính'] || 'Cái');
    } else if (hash === 'hop-dong') {
        const optNcc = STATE.nguonHang.map(n => `<option value="${escapeHtml(n.ma)}">${escapeHtml(n.ten)}</option>`).join('');
        const optSp  = STATE.danhMucHang.map(h => `<option value="${escapeHtml(h.ma)}">${escapeHtml(h.ma)} - ${escapeHtml(h.ten)}</option>`).join('');
        body.innerHTML = errBox +
            fieldHtml('m-ma', 'Số hợp đồng *', row['Mã hợp đồng'] || '', 'text', isEdit) +
            `<div class="o"><label>Đối tác *</label><div class="o-col"><select id="m-nguon">${optNcc}</select></div></div>` +
            fieldHtml('m-loai', 'Loại hợp đồng', row['Loại hợp đồng'] || 'Cung ứng') +
            fieldHtml('m-bd', 'Ngày ký *', '', 'date') +
            fieldHtml('m-kt', 'Thời hạn đến *', '', 'date') +
            `<div class="o"><label>Hàng cam kết *</label><div class="o-col"><select id="m-sp"><option value="">-- Chọn sản phẩm --</option>${optSp}</select></div></div>` +
            fieldHtml('m-gc', 'Ghi chú', row['Ghi chú'] || '');
    } else if (hash === 'vi-tri-kho') {
        const vals = Object.values(row);
        const optKho = STATE.danhMucKho.map(k => `<option value="${escapeHtml(k.ma)}">${escapeHtml(k.ma)} - ${escapeHtml(k.ten)}</option>`).join('');
        body.innerHTML = errBox +
            fieldHtml('m-ma', 'Mã vị trí *', vals[0] || '', 'text', isEdit) +
            `<div class="o"><label>Kho *</label><div class="o-col"><select id="m-kho">${optKho}</select></div></div>` +
            fieldHtml('m-day', 'Dãy *', vals[2] || '') +
            fieldHtml('m-ke', 'Kệ *', vals[3] || '') +
            fieldHtml('m-o', 'Ô lưu trữ *', vals[4] || '');
    } else if (hash === 'tai-khoan') {
        body.innerHTML = errBox +
            `<input type="hidden" id="m-id" value="${escapeHtml(row['ID'] || '')}">` +
            fieldHtml('m-user', 'Tên đăng nhập *', row['Tên đăng nhập'] || '', 'text', isEdit) +
            fieldHtml('m-pass', isEdit ? 'Mật khẩu mới' : 'Mật khẩu *', '', 'password') +
            fieldHtml('m-hoten', 'Họ tên *', row['Họ tên'] || '') +
            `<div class="o"><label>Vai trò *</label><div class="o-col">
                <select id="m-role">
                    <option value="">-- Chọn vai trò --</option>
                    <option value="NhanVienKho" ${row['Vai trò'] === 'NhanVienKho' ? 'selected' : ''}>Nhân viên kho</option>
                    <option value="QuanLyKho" ${row['Vai trò'] === 'QuanLyKho' ? 'selected' : ''}>Quản lý kho</option>
                    <option value="QuanTri" ${row['Vai trò'] === 'QuanTri' ? 'selected' : ''}>Người quản trị</option>
                </select>
            </div></div>`;
    } else if (hash === 'chi-nhanh-kho') {
        body.innerHTML = errBox +
            fieldHtml('m-ma', 'Mã kho *', row['Mã kho'] || '', 'text', isEdit) +
            fieldHtml('m-ten', 'Tên kho / CN *', row['Tên kho / Chi nhánh'] || '') +
            fieldHtml('m-loai', 'Loại đơn vị', row['Loại đơn vị'] || 'Chi nhánh') +
            fieldHtml('m-sdt', 'Số điện thoại', row['Số điện thoại'] || '') +
            fieldHtml('m-dc', 'Địa chỉ *', row['Địa chỉ'] || '');
    }

    const btn = document.getElementById('modal-submit-btn');
    btn.textContent = 'Lưu lại';
    btn.onclick = () => luuBanGhiMuc(isEdit);
    document.getElementById('modal-chung').hidden = false;
}

async function luuBanGhiMuc(isEdit) {
    const hash = STATE.currentView;
    let payload = { entity: hash, action: 'save', isEdit };

    if (hash === 'nguon-hang') {
        Object.assign(payload, {
            ma: document.getElementById('m-ma').value,
            ten: document.getElementById('m-ten').value,
            loai: document.getElementById('m-loai').value,
            sdt: document.getElementById('m-sdt').value,
            email: document.getElementById('m-email').value,
            diaChi: document.getElementById('m-dc').value,
        });
    } else if (hash === 'hang-hoa') {
        Object.assign(payload, {
            ma: document.getElementById('m-ma').value,
            ten: document.getElementById('m-ten').value,
            maVach: document.getElementById('m-mv').value,
            loai: document.getElementById('m-loai').value,
            dvt: document.getElementById('m-dvt').value,
        });
    } else if (hash === 'hop-dong') {
        Object.assign(payload, {
            ma: document.getElementById('m-ma').value,
            maNguon: document.getElementById('m-nguon').value,
            loai: document.getElementById('m-loai').value,
            ngayBatDau: document.getElementById('m-bd').value,
            ngayKetThuc: document.getElementById('m-kt').value,
            maHangCamKet: document.getElementById('m-sp').value,
            ghiChu: document.getElementById('m-gc').value,
        });
    } else if (hash === 'vi-tri-kho') {
        Object.assign(payload, {
            maViTri: document.getElementById('m-ma').value,
            maKho: document.getElementById('m-kho').value,
            day: document.getElementById('m-day').value,
            ke: document.getElementById('m-ke').value,
            o: document.getElementById('m-o').value,
        });
    } else if (hash === 'tai-khoan') {
        Object.assign(payload, {
            id: document.getElementById('m-id').value,
            username: document.getElementById('m-user').value,
            password: document.getElementById('m-pass').value,
            hoTen: document.getElementById('m-hoten').value,
            role: document.getElementById('m-role').value,
        });
    } else if (hash === 'chi-nhanh-kho') {
        Object.assign(payload, {
            ma: document.getElementById('m-ma').value,
            ten: document.getElementById('m-ten').value,
            loai: document.getElementById('m-loai').value,
            sdt: document.getElementById('m-sdt').value,
            diaChi: document.getElementById('m-dc').value,
        });
    }

    const res = await fetch('api/danh_muc.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!data.ok) {
        const err = document.getElementById('modal-err');
        if (err) {
            err.textContent = data.message;
            err.hidden = false;
        } else {
            alert(data.message);
        }
        return;
    }
    if (data.duLieuMenu) {
        STATE.duLieuMenu = data.duLieuMenu;
        if (Array.isArray(data.duLieuMenu['nguon-hang']?.rows)) {
            STATE.nguonHang = data.duLieuMenu['nguon-hang'].rows.map(r => ({
                ma: r['Mã nguồn'] || '',
                ten: r['Tên nguồn'] || '',
                loai: r['Loại nguồn'] || '',
                sdt: r['Số điện thoại'] || '',
                diaChi: r['Địa chỉ'] || ''
            }));
        }
    }
    dongModalChung();
    alert(data.message);
    veBangMucDangChon();
}

async function xoaBanGhiMuc(id) {
    if (!confirm(`Xác nhận xóa bản ghi "${id}"?`)) return;
    const res = await fetch('api/danh_muc.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ entity: STATE.currentView, action: 'delete', id })
    });
    const data = await res.json();
    if (!data.ok) {
        alert(data.message);
        return;
    }
    if (data.duLieuMenu) {
        STATE.duLieuMenu = data.duLieuMenu;
        if (Array.isArray(data.duLieuMenu['nguon-hang']?.rows)) {
            STATE.nguonHang = data.duLieuMenu['nguon-hang'].rows.map(r => ({
                ma: r['Mã nguồn'] || '',
                ten: r['Tên nguồn'] || '',
                loai: r['Loại nguồn'] || '',
                sdt: r['Số điện thoại'] || '',
                diaChi: r['Địa chỉ'] || ''
            }));
        }
    }
    alert(data.message);
    veBangMucDangChon();
}

/* ---------- 6. Xuất báo cáo ra file Excel (.xls) ---------- */
function xuatBaoCaoXls() {
    try {
        const rows = layDuLieuMucDaLoc();
        if (!rows.length) {
            alert('Không có dữ liệu để xuất báo cáo.');
            return;
        }
        const cols = Object.keys(rows[0]);
        const headerHtml = `<tr><th>STT</th>${cols.map(c => `<th style="background:#1410a8;color:#ffffff;">${escapeHtml(c)}</th>`).join('')}</tr>`;
        const bodyHtml = rows.map((r, idx) =>
            `<tr><td>${idx + 1}</td>${cols.map(c => `<td>${escapeHtml(r[c] ?? '')}</td>`).join('')}</tr>`
        ).join('');

        const excelHtml = `
            <html xmlns:o="urn:schemas-microsoft-com:office:office"
                  xmlns:x="urn:schemas-microsoft-com:office:excel"
                  xmlns="http://www.w3.org/TR/REC-html40">
            <head><meta charset="utf-8"></head>
            <body>
                <table border="1" cellspacing="0" cellpadding="4">
                    <thead>${headerHtml}</thead>
                    <tbody>${bodyHtml}</tbody>
                </table>
            </body>
            </html>
        `;

        const blob = new Blob(['\uFEFF' + excelHtml], { type: 'application/vnd.ms-excel;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${STATE.currentView}_${new Date().toISOString().slice(0, 10)}.xls`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    } catch (e) {
        const alertEl = document.getElementById('thong-bao-muc');
        if (alertEl) {
            alertEl.textContent = 'Tải báo cáo thất bại. Vui lòng thử lại';
            alertEl.className = 'alert-banner alert-error';
            alertEl.hidden = false;
        } else {
            alert('Tải báo cáo thất bại. Vui lòng thử lại');
        }
    }
}

/* ---------- Helper hiển thị lỗi từng ô ---------- */
function setFieldError(inputId, message) {
    const inp = document.getElementById(inputId);
    const err = document.getElementById('err-' + inputId);
    if (inp) inp.classList.add('input-error');
    if (err) {
        err.textContent = message;
        err.hidden = false;
    }
}
function clearFieldError(inputId) {
    const inp = document.getElementById(inputId);
    const err = document.getElementById('err-' + inputId);
    if (inp) inp.classList.remove('input-error');
    if (err) err.hidden = true;
}
