<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/kho_data.php';

requireLogin();
$user = currentUser();
$canApprove = canApprove();
$danhMucKho = layDanhMucKho($pdo);
$danhMucHang = layDanhMucHang($pdo);

$bienBan = truyVanAnToan($pdo, "
    SELECT kk.MaBienBan,kk.NguoiKiem AS OwnerId,
           kk.MaKho,
           k.Tenkho AS TenKho,
           DATE_FORMAT(kk.NgayKiem, '%d/%m/%Y %H:%i') AS NgayKiem, kk.NgayKiem AS Iso,
           kk.MucDich,
           kk.TrangThaiDuyet,
           COALESCE(u.HoTen, '-') AS NguoiKiem
    FROM kiemke kk
    LEFT JOIN kho k ON kk.MaKho = k.Makho
    LEFT JOIN users u ON kk.NguoiKiem = u.id
    ORDER BY kk.NgayKiem DESC, kk.MaBienBan DESC
");

$chiTietMap = [];
foreach ($bienBan as $bb) {
    $chiTietMap[$bb['MaBienBan']] = truyVanAnToan($pdo, "
        SELECT ct.MaHang,
               h.TenHang,
               ct.DonViTinh,
               ct.SoLuongHeThong,
               ct.SoLuongKiemKe,
               ct.ChenhLech,
               ct.XuLy
        FROM kiemkechitiet ct
        LEFT JOIN hanghoa h ON ct.MaHang = h.MaHang
        WHERE ct.MaBienBan = :ma
        ORDER BY ct.id ASC
    ", [':ma' => $bb['MaBienBan']]);
}

$pageTitle = 'Quản lý kiểm kê - Hệ thống quản lý kho hàng';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="content">
    <form id="kk-filter" class="bo-loc">
    <div class="dong"><label for="kk-number">Mã biên bản</label><input id="kk-number"></div>
    <div class="dong"><label for="kk-state">Tình trạng</label><select id="kk-state">
        <option value="">Tất cả</option><option value="Chờ Phê Duyệt">Chờ duyệt</option>
        <option value="Đã Duyệt">Đã duyệt</option><option value="Từ Chối">Từ chối</option>
    </select></div>
    <div class="dong"><label for="kk-from">Từ ngày</label><input type="date" id="kk-from"></div>
    <div class="dong"><label for="kk-to">Đến ngày</label><input type="date" id="kk-to"></div>
    <div><button class="nut">Tìm kiếm ⌕</button></div>
</form>
<div class="hang-nut"><button class="nut" type="button" onclick="toggleFormKiemKe()">+ Tạo biên bản kiểm kê</button></div>

<div id="kk-alert" class="alert-banner" hidden></div>

    <!-- Form lập phiếu kiểm kê mới (UC-08 / TC-08.01, TC-08.02) -->
    <div id="form-kiem-ke-box" class="form-wrap" style="margin-bottom:18px;" hidden>
        <div class="form-tieu-de">BIÊN BẢN KIỂM KÊ</div>
        <div class="khung-tt">
            <div class="o">
                <label for="kk-kho">Kiểm kê tại kho</label>
                <div class="o-col">
                    <select id="kk-kho" onchange="taiHangTheoKhoKiemKe()">
                        <option value="">-- Chọn kho cần kiểm kê --</option>
                        <?php foreach ($danhMucKho as $k): ?>
                            <option value="<?= htmlspecialchars($k['ma']) ?>"><?= htmlspecialchars($k['ma'] . ' - ' . $k['ten']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="o">
                <label for="kk-muc-dich">Mục đích</label>
                <div class="o-col">
                    <input id="kk-muc-dich" type="text" value="Kiểm kê định kỳ kho">
                </div>
            </div>
        </div>

        <table class="bang-hang">
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Mã hàng</th>
                    <th>Tên hàng hóa</th>
                    <th>ĐVT</th>
                    <th>SL Hệ thống</th>
                    <th style="width:120px">SL Thực đếm *</th>
                    <th>Chênh lệch</th>
                    <th style="width:180px">Hướng xử lý</th>
                </tr>
            </thead>
            <tbody id="kk-ds-hang">
                <tr><td colspan="8" style="color:#777;padding:14px;">Vui lòng chọn kho để tải danh sách hàng hóa cần kiểm đếm.</td></tr>
            </tbody>
        </table>

        <div class="thanh-nut" style="margin-top:12px;">
            <button class="nut nut-phu" type="button" onclick="toggleFormKiemKe(false)">Đóng</button>
            <button class="nut" type="button" onclick="luuPhieuKiemKe()">Cập nhật vào hệ thống</button>
        </div>
    </div>

    <?php if (empty($bienBan)): ?>
        <div class="khong-co">Chưa có biên bản kiểm kê nào trong cơ sở dữ liệu.</div>
    <?php else: ?>
        <div class="scroll-table">
<table class="bang records"><thead><tr><th>STT</th><th>Mã biên bản</th><th>Mục đích</th><th><button class="sap" id="kk-sort">Thời gian ↕</button></th><th>Tình trạng</th><th>Thao tác</th></tr></thead>
<tbody id="kk-rows">
<?php foreach ($bienBan as $idx=>$item):
    $state = $item['TrangThaiDuyet'];
    [$color,$label]=['Đã Duyệt'=>['da-duyet','Đã duyệt'],'Từ Chối'=>['tu-choi','Từ chối'],'Chờ Phê Duyệt'=>['cho','Chờ duyệt']][$state]??['cho',$state];
?>
<tr data-time="<?= htmlspecialchars($item['Iso']) ?>" data-status="<?= htmlspecialchars($state) ?>">
<td><?= $idx+1 ?></td><td><?= htmlspecialchars($item['MaBienBan']) ?></td>
<td><?= htmlspecialchars($item['MucDich']??'') ?></td><td><?= htmlspecialchars($item['NgayKiem']) ?></td>
<td><span class="tag <?= $color ?>"><?= htmlspecialchars($label) ?></span></td>
<td><button class="icon-thao-tac" aria-expanded="false" aria-controls="detail-<?= $idx ?>" title="Xem chi tiết">◉</button>
<?php if($state!=='Đã Duyệt' && ($canApprove || (int)$item['OwnerId']===(int)$_SESSION['id'])): ?>
<button class="icon-thao-tac" title="Sửa" onclick="editStockCheck(<?= $idx ?>)">✎</button>
<button class="icon-thao-tac" title="Xóa" onclick="deleteStockCheck(<?= $idx ?>)">×</button>
<?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<div id="kk-none" class="khong-co" hidden>Không có biên bản phù hợp.</div>
<script>
const kkBody=document.getElementById('kk-rows'),kkRows=[...kkBody.rows];
const kkValue=id=>document.getElementById('kk-'+id).value;
let direction=1;
function filterChecks(){
    let count=0;
    for(const row of kkRows){
        const day=row.dataset.time.slice(0,10);
        row.hidden=!row.cells[1].textContent.toLowerCase().includes(kkValue('number').trim().toLowerCase())
           ||!!(kkValue('state')&&kkValue('state')!==row.dataset.status)
           ||day<kkValue('from')||!!(kkValue('to')&&day>kkValue('to'));
        if(!row.hidden)row.cells[0].textContent=++count;
        else if(row.querySelector('button').ariaExpanded==='true')row.querySelector('button').click();
    }
    document.getElementById('kk-none').hidden=count>0;
}
document.getElementById('kk-filter').oninput=filterChecks;
document.getElementById('kk-filter').onsubmit=e=>{e.preventDefault();filterChecks()};
document.getElementById('kk-sort').onclick=e=>{
    kkRows.sort((a,b)=>direction*a.dataset.time.localeCompare(b.dataset.time));
    kkBody.append(...kkRows);
    e.currentTarget.textContent='Thời gian '+(direction===1?'↑':'↓');
    direction*=-1;
    filterChecks();
};
kkBody.querySelectorAll('button[aria-controls]').forEach(btn=>btn.onclick=()=>{
    const panel=document.getElementById(btn.getAttribute('aria-controls'));
    const open=panel.hidden;
    document.querySelectorAll('.kk-detail').forEach(el=>el.hidden=true);
    kkBody.querySelectorAll('button[aria-controls]').forEach(b=>b.ariaExpanded='false');
    panel.hidden=!open;
    btn.ariaExpanded=String(open);
    if(open)panel.scrollIntoView({block:'center'});
});
document.querySelector('[data-view="kiem-ke"]')?.classList.add('active');
</script>

<?php foreach ($bienBan as $idx=>$bb): ?>
            <section class="panel kk-detail" hidden id="detail-<?= $idx ?>">
                <div class="panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                    <span>
                        Biên bản <?= htmlspecialchars($bb['MaBienBan']) ?> &bull; <?= htmlspecialchars($bb['TenKho'] ?? '') ?>
                        (<?= htmlspecialchars($bb['NgayKiem']) ?>) - <strong><?= htmlspecialchars($bb['TrangThaiDuyet']) ?></strong>
                    </span>
                    <?php if ($canApprove && $bb['TrangThaiDuyet'] === 'Chờ Phê Duyệt'): ?>
                        <span style="display:flex; gap:6px;">
                            <button class="nut nut-duyet nut-nho" type="button" onclick="xuLyDuyetKiemKe('<?= htmlspecialchars($bb['MaBienBan']) ?>', 'approve')">✓ Phê duyệt</button>
                            <button class="nut nut-tuchoi nut-nho" type="button" onclick="xuLyDuyetKiemKe('<?= htmlspecialchars($bb['MaBienBan']) ?>', 'reject')">✕ Từ chối</button>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="panel-body">
                    <p style="margin-bottom:10px; font-size:12px; color:#444;">
                        <strong>Mục đích:</strong> <?= htmlspecialchars($bb['MucDich'] ?? '') ?> &nbsp;|&nbsp;
                        <strong>Người kiểm:</strong> <?= htmlspecialchars($bb['NguoiKiem'] ?? '-') ?>
                    </p>
                    <table class="bang">
                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Mã hàng</th>
                                <th>Tên hàng hóa</th>
                                <th>ĐVT</th>
                                <th>SL Hệ thống</th>
                                <th>SL Kiểm kê</th>
                                <th>Chênh lệch</th>
                                <th>Xử lý</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $ctList = $chiTietMap[$bb['MaBienBan']] ?? []; ?>
                            <?php foreach ($ctList as $idx => $ct): ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td><?= htmlspecialchars($ct['MaHang']) ?></td>
                                    <td class="trai"><?= htmlspecialchars($ct['TenHang'] ?? $ct['MaHang']) ?></td>
                                    <td><?= htmlspecialchars($ct['DonViTinh'] ?? '') ?></td>
                                    <td class="so"><?= number_format((int)$ct['SoLuongHeThong']) ?></td>
                                    <td class="so"><?= number_format((int)$ct['SoLuongKiemKe']) ?></td>
                                    <td class="so" style="font-weight:600; color:<?= (int)$ct['ChenhLech'] !== 0 ? '#d32f2f' : '#2e9e3a' ?>">
                                        <?= (int)$ct['ChenhLech'] ?>
                                    </td>
                                    <td class="trai"><?= htmlspecialchars($ct['XuLy'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<script>
const KK_HANG_HOA = <?= json_encode($danhMucHang, JSON_UNESCAPED_UNICODE) ?>;

let editCheck='';
const savedChecks=<?= json_encode(array_values($bienBan), JSON_HEX_TAG) ?>;
const savedLines=<?= json_encode($chiTietMap, JSON_HEX_TAG) ?>;
function editStockCheck(index){
    const bb=savedChecks[index];
    editCheck=bb.MaBienBan;
    const kho=document.getElementById('kk-kho');
    kho.value=bb.MaKho;kho.disabled=true;
    document.getElementById('kk-muc-dich').value=bb.MucDich;
    const tbody=document.getElementById('kk-ds-hang');
    tbody.replaceChildren();
    savedLines[editCheck].forEach((line,i)=>{
        const row=tbody.insertRow();
        row.dataset.mahang=line.MaHang;
        row.dataset.dvt=line.DonViTinh||'';
        row.dataset.slht=line.SoLuongHeThong;
        for(const value of [i+1,line.MaHang,line.TenHang,line.DonViTinh,line.SoLuongHeThong])row.insertCell().textContent=value;
        const qty=document.createElement('input');
        qty.type='number';qty.min=0;qty.className='num kk-input-sl';qty.value=line.SoLuongKiemKe;
        row.insertCell().append(qty);
        const diff=row.insertCell();diff.className='kk-cl';diff.textContent=line.ChenhLech;
        const action=document.createElement('input');action.className='kk-xuly';action.value=line.XuLy||'';
        row.insertCell().append(action);
        qty.oninput=()=>tinhChenhLechKk(qty,Number(line.SoLuongHeThong));
    });
    toggleFormKiemKe(true);
    document.getElementById('form-kiem-ke-box').scrollIntoView({block:'center'});
}
async function deleteStockCheck(index){
    const ma=savedChecks[index].MaBienBan;
    if(!confirm('Xóa biên bản '+ma+' và các dòng hàng của biên bản này?'))return;
    const response=await fetch('api/kiem_ke.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({ma,action:'delete'})});
    const data=await response.json();
    if(data.ok)location.reload();else showKkAlert(data.message,true);
}


function toggleFormKiemKe(force) {
    if(force!==true){
        editCheck='';
        document.getElementById('kk-kho').disabled=false;
        document.getElementById('kk-kho').value='';
        document.getElementById('kk-muc-dich').value='Kiểm kê định kỳ kho';
        taiHangTheoKhoKiemKe();
    }
    const box = document.getElementById('form-kiem-ke-box');
    box.hidden = (typeof force === 'boolean') ? !force : !box.hidden;
}

function showKkAlert(msg, isError = false) {
    const el = document.getElementById('kk-alert');
    el.textContent = msg;
    el.className = 'alert-banner' + (isError ? ' alert-error' : '');
    el.hidden = false;
}

function taiHangTheoKhoKiemKe() {
    const maKho = document.getElementById('kk-kho').value;
    const tbody = document.getElementById('kk-ds-hang');
    if (!maKho) {
        tbody.innerHTML = '<tr><td colspan="8" style="color:#777;padding:14px;">Vui lòng chọn kho để tải danh sách hàng hóa.</td></tr>';
        return;
    }
    tbody.innerHTML = KK_HANG_HOA.map((h, i) => {
        const ton = (h.tonTheoKho && h.tonTheoKho[maKho] !== undefined) ? Number(h.tonTheoKho[maKho]) : 0;
        return `
            <tr data-mahang="${h.ma}" data-dvt="${h.dvt}" data-slht="${ton}">
                <td>${i + 1}</td>
                <td>${h.ma}</td>
                <td class="trai">${h.ten}</td>
                <td>${h.dvt}</td>
                <td>${ton}</td>
                <td>
                    <input type="number" min="0" class="num kk-input-sl" placeholder="Nhập SL..." oninput="tinhChenhLechKk(this, ${ton})">
                </td>
                <td class="kk-cl">0</td>
                <td><input type="text" class="kk-xuly" value="Khớp sổ sách"></td>
            </tr>
        `;
    }).join('');
}

function tinhChenhLechKk(inp, slHt) {
    inp.classList.remove('input-error');
    const tr = inp.closest('tr');
    const val = inp.value === '' ? 0 : Number(inp.value);
    const cl = val - slHt;
    const tdCl = tr.querySelector('.kk-cl');
    tdCl.textContent = cl;
    tdCl.style.color = cl !== 0 ? '#d32f2f' : '#2e9e3a';
    tr.querySelector('.kk-xuly').value = cl === 0 ? 'Khớp sổ sách' : (cl > 0 ? 'Thừa hàng - Cập nhật tăng' : 'Thiếu hàng - Lập biên bản');
}

async function luuPhieuKiemKe() {
    const maKho = document.getElementById('kk-kho').value;
    const mucDich = document.getElementById('kk-muc-dich').value.trim();
    if (!maKho) {
        showKkAlert('Vui lòng chọn kho cần kiểm kê.', true);
        return;
    }

    const rows = Array.from(document.querySelectorAll('#kk-ds-hang tr[data-mahang]'));
    let firstEmpty = null;
    const items = [];

    rows.forEach(tr => {
        const inp = tr.querySelector('.kk-input-sl');
        inp.classList.remove('input-error');
        if (inp.value === '' || inp.value === null) {
            inp.classList.add('input-error');
            if (!firstEmpty) firstEmpty = inp;
        }
        items.push({
            maHang: tr.dataset.mahang,
            dvt: tr.dataset.dvt,
            slHeThong: Number(tr.dataset.slht),
            slKiemKe: inp.value === '' ? null : Number(inp.value),
            xuLy: tr.querySelector('.kk-xuly').value.trim(),
        });
    });

    if (firstEmpty) {
        firstEmpty.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstEmpty.focus();
        showKkAlert('Có mặt hàng chưa được nhập số lượng kiểm đếm', true);
        return;
    }

    const res = await fetch('api/kiem_ke.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action:editCheck?'edit':'save',ma:editCheck, maKho, mucDich, items })
    });
    const data = await res.json();
    if (!data.ok) {
        showKkAlert(data.message, true);
        return;
    }
    alert(data.message);
    location.reload();
}

async function xuLyDuyetKiemKe(ma, action) {
    let lyDoTuChoi = '';
    if (action === 'reject') {
        lyDoTuChoi = prompt('Vui lòng nhập lý do từ chối phê duyệt:') || '';
        if (!lyDoTuChoi.trim()) {
            showKkAlert('Vui lòng nhập lý do từ chối phê duyệt', true);
            return;
        }
    } else if (!confirm(`Xác nhận phê duyệt biên bản kiểm kê ${ma} và cập nhật tồn kho?`)) {
        return;
    }

    const res = await fetch('api/kiem_ke.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, ma, lyDoTuChoi })
    });
    const data = await res.json();
    if (!data.ok) {
        showKkAlert(data.message, true);
        return;
    }
    alert(data.message);
    location.reload();
}
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
