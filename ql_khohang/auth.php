<?php
/** ===: Toán tử so sánh bằng tuyệt đối (so sánh cả giá trị lẫn kiểu dữ liệu). Ở đây kiểm tra xem trạng thái có đúng là PHP_SESSION_NONE hay không.
 * Quản lý phiên đăng nhập và phân quyền cơ bản
 *///PHP_SESSION_NONE: Session được hỗ trợ, nhưng chưa được khởi tạo (session_start() chưa chạy).
if (session_status() === PHP_SESSION_NONE) {//ession_status(): Hàm của PHP dùng để kiểm tra trạng thái hiện tại của session
    session_start(); //Bắt đầu một phiên làm việc mới hoặc khôi phục phiên làm việc hiện có, giúp bạn đọc/ghi được dữ liệu trong biến $_SESSION (như $_SESSION['username'], $_SESSION['role'] ở hàm trước).
}

function isLoggedIn(): bool//kiểm tra xem người dùng có đăng nhập hay chưa 
{
    return !empty($_SESSION['id']);//ktr session id  nếu có mã người dùng thì trả về true còn không có thì trả về false
}

function requireLogin(): void//Yêu cầu người dùng phải đăng nhập trước khi truy cập trang.//Bảo vệ các trang quản lý kho khỏi người chưa đăng nhập.
{
    if (!isLoggedIn()) {
        header('Location: login.php');//Kiểm tra trạng thái đăng nhập.//Nếu chưa đăng nhập thì chuyển về trang login.php.
        exit;
    }
}

function requireLoginApi(): void//Kiểm tra đăng nhập khi người dùng gọi API.//Chức năng: Bảo vệ các API, không cho người chưa đăng nhập thực hiện yêu cầu.
{
    if (!isLoggedIn()) {//Kiểm tra người dùng đã đăng nhập chưa.
        http_response_code(401);//Nếu chưa đăng nhập, trả về mã HTTP 401.
        header('Content-Type: application/json; charset=utf-8');//Thiết lập kiểu dữ liệu trả về là JSON.
        echo json_encode([
            'ok' => false,
            'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.'//Gửi thông báo phiên đăng nhập đã hết hạn.
        ], JSON_UNESCAPED_UNICODE);
        exit;//Dừng chương trình.
    }
}

function currentUser(): array //Lấy thông tin tài khoản đang đăng nhập.//Chức năng: Cung cấp thông tin người dùng cho các chức năng khác trong hệ thống.
{
    return [
        'id'       => $_SESSION['id'] ?? null,//Lấy id trong session; nếu chưa có thì trả về null.
        'username' => $_SESSION['username'] ?? '',//Lấy username; nếu chưa có thì trả về chuỗi rỗng ''.
        'HoTen'    => $_SESSION['HoTen'] ?? 'Quản Lý Kho',//Cách hoạt động: Lấy mã tài khoản, tên đăng nhập, họ tên và vai trò từ Session.
        'role'     => $_SESSION['role'] ?? 'NhanVienKho',//; nếu chưa có thì mặc định là 'NhanVienKho'.
    ];
}

function canApprove(): bool
{
    return in_array($_SESSION['role'] ?? '', ['QuanTri', 'QuanLyKho'], true);//Kiểm tra quyền phê duyệt phiếu của người dùng.
    //Sử dụng in_array() để kiểm tra vai trò có nằm trong danh sách được phép hay không.
    //Nếu là QuanTri hoặc QuanLyKho thì trả về true.
   // Các vai trò khác trả về false.
}

