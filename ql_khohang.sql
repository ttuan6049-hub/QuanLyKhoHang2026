-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2026 at 01:04 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ql_khohang`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `SpBaoCaoTonKho` (IN `p_tu` DATE, IN `p_den` DATE)   BEGIN
  SELECT
    T.MaKho,
    T.MaHang,
    T.TenHang,
    T.TonDauKy,
    T.TongNhap,
    T.TongXuat,
    (T.TonDauKy + T.TongNhap - T.TongXuat) AS TonCuoiKy
  FROM (
    SELECT
      P.MaKho,
      H.MaHang,
      H.TenHang,
      COALESCE(SUM(
        CASE
          WHEN P.NgayTao < p_tu
          THEN
            CASE
              WHEN P.LoaiPhieu = 'Nhập' THEN D.SoLuong
              ELSE -D.SoLuong
            END
          ELSE 0
        END
      ), 0) AS TonDauKy,
      COALESCE(SUM(
        CASE
          WHEN P.NgayTao >= p_tu
           AND P.NgayTao < DATE_ADD(p_den, INTERVAL 1 DAY)
           AND P.LoaiPhieu = 'Nhập'
          THEN D.SoLuong
          ELSE 0
        END
      ), 0) AS TongNhap,
      COALESCE(SUM(
        CASE
          WHEN P.NgayTao >= p_tu
           AND P.NgayTao < DATE_ADD(p_den, INTERVAL 1 DAY)
           AND P.LoaiPhieu = 'Xuất'
          THEN D.SoLuong
          ELSE 0
        END
      ), 0) AS TongXuat
    FROM PhieuKho P
    JOIN PhieuKhoChiTiet D
      ON D.MaPhieu = P.MaPhieu
    JOIN hanghoa H
      ON H.MaHang = D.MaHang
    WHERE P.TrangThaiDuyet = 'Đã Duyệt'
      AND P.NgayTao < DATE_ADD(p_den, INTERVAL 1 DAY)
    GROUP BY
      P.MaKho,
      H.MaHang,
      H.TenHang
  ) T
  ORDER BY T.MaKho, T.MaHang;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `donvitinh`
--

CREATE TABLE `donvitinh` (
  `MaDVT` varchar(20) NOT NULL,
  `TenDVT` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `donvitinh`
--

INSERT INTO `donvitinh` (`MaDVT`, `TenDVT`) VALUES
('DVT01', 'Cái'),
('DVT02', 'Chiếc'),
('DVT03', 'Hộp'),
('DVT04', 'Thùng'),
('DVT05', 'Bộ'),
('DVT06', 'Chai'),
('DVT07', 'Gói'),
('DVT08', 'Cuộn'),
('DVT09', 'Ram'),
('DVT10', 'Kg');

-- --------------------------------------------------------

--
-- Table structure for table `hanghoa`
--

CREATE TABLE `hanghoa` (
  `MaHang` varchar(20) NOT NULL,
  `TenHang` varchar(150) NOT NULL,
  `MaVach` varchar(50) DEFAULT NULL,
  `LoaiSanPham` varchar(100) DEFAULT NULL,
  `MaDVT` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hanghoa`
--

INSERT INTO `hanghoa` (`MaHang`, `TenHang`, `MaVach`, `LoaiSanPham`, `MaDVT`) VALUES
('HH001', 'Chuột không dây Logitech M331', '8935001000018', 'Thiết bị điện tử', 'DVT01'),
('HH002', 'Bàn phím cơ DareU EK87', '8935001000025', 'Thiết bị điện tử', 'DVT02'),
('HH003', 'Tai nghe chụp tai Sony WH-CH520', '8935001000032', 'Thiết bị điện tử', 'DVT02'),
('HH004', 'Cáp sạc nhanh Type-C Anker 1.8m', '8935001000049', 'Phụ kiện điện tử', 'DVT01'),
('HH005', 'Củ sạc nhanh 20W Ugreen', '8935001000056', 'Phụ kiện điện tử', 'DVT01'),
('HH006', 'Pin sạc dự phòng Xiaomi 10000mAh', '8935001000063', 'Phụ kiện điện tử', 'DVT01'),
('HH007', 'Ổ cứng SSD Kingston 500GB NVMe', '8935001000070', 'Linh kiện máy tính', 'DVT01'),
('HH008', 'USB Kingston DataTraveler 64GB', '8935001000087', 'Linh kiện máy tính', 'DVT01'),
('HH009', 'Loa Bluetooth JBL Go 3', '8935001000094', 'Thiết bị âm thanh', 'DVT02'),
('HH010', 'Webcam Full HD Logitech C270', '8935001000100', 'Thiết bị điện tử', 'DVT01'),
('HH011', 'Giấy in A4 Double A 80gsm', '8935001000117', 'Văn phòng phẩm', 'DVT09'),
('HH012', 'Bút bi Thiên Long TL-027 Xanh (Hộp 20 cây)', '8935001000124', 'Văn phòng phẩm', 'DVT03'),
('HH013', 'Bút dạ quang Thiên Long HL-03 (Hộp 10 cây)', '8935001000131', 'Văn phòng phẩm', 'DVT03'),
('HH014', 'Sổ tay bìa da A5 200 trang', '8935001000148', 'Văn phòng phẩm', 'DVT01'),
('HH015', 'Bìa còng bật KingJim 7cm', '8935001000155', 'Văn phòng phẩm', 'DVT01'),
('HH016', 'Bấm kim số 10 Plus', '8935001000162', 'Văn phòng phẩm', 'DVT01'),
('HH017', 'Hộp kim bấm số 10 Plus', '8935001000179', 'Văn phòng phẩm', 'DVT03'),
('HH018', 'Băng keo trong 5cm 100Y', '8935001000186', 'Văn phòng phẩm', 'DVT08'),
('HH019', 'Máy tính cầm tay Casio FX-580VN X', '8935001000193', 'Văn phòng phẩm', 'DVT02'),
('HH020', 'Bảng trắng từ tính treo tường 80x120cm', '8935001000209', 'Thiết bị văn phòng', 'DVT02'),
('HH021', 'Ấm siêu tốc inox Sunhouse 1.8L', '8935001000216', 'Đồ gia dụng', 'DVT02'),
('HH022', 'Nồi cơm điện tử Sharp 1.8L', '8935001000223', 'Đồ gia dụng', 'DVT02'),
('HH023', 'Bình giữ nhiệt Lock&Lock 500ml', '8935001000230', 'Đồ gia dụng', 'DVT01'),
('HH024', 'Bộ hộp thủy tinh chịu nhiệt 3 món', '8935001000247', 'Đồ gia dụng', 'DVT05'),
('HH025', 'Chảo chống dính đáy từ Tefal 26cm', '8935001000254', 'Đồ gia dụng', 'DVT01'),
('HH026', 'Máy sấy tóc Panasonic 1800W', '8935001000261', 'Điện gia dụng', 'DVT02'),
('HH027', 'Bàn ủi hơi nước Philips GC1742', '8935001000278', 'Điện gia dụng', 'DVT02'),
('HH028', 'Quạt đứng điều khiển từ xa Senko', '8935001000285', 'Điện gia dụng', 'DVT02'),
('HH029', 'Bộ lau nhà thông minh 360 độ', '8935001000292', 'Đồ gia dụng', 'DVT05'),
('HH030', 'Đèn bàn học chống cận Rạng Đông', '8935001000308', 'Thiết bị chiếu sáng', 'DVT02'),
('HH031', 'Nước tinh khiết Aquafina 500ml (Thùng 24 chai)', '8935001000315', 'Đồ uống', 'DVT04'),
('HH032', 'Cà phê hòa tan G7 3in1 (Hộp 21 gói)', '8935001000322', 'Đồ uống', 'DVT03'),
('HH033', 'Trà xanh Không Độ 455ml (Thùng 24 chai)', '8935001000339', 'Đồ uống', 'DVT04'),
('HH034', 'Sữa tươi Vinamilk có đường (Thùng 48 hộp)', '8935001000346', 'Sữa & Chế phẩm', 'DVT04'),
('HH035', 'Mì ăn liền Hảo Hảo tôm chua cay (Thùng 30 gói)', '8935001000353', 'Thực phẩm khô', 'DVT04'),
('HH036', 'Gạo ST25 thượng hạng túi 5kg', '8935001000360', 'Lương thực', 'DVT07'),
('HH037', 'Dầu ăn thực vật Simply 1L', '8935001000377', 'Gia vị & Dầu ăn', 'DVT06'),
('HH038', 'Nước mắm Nam Ngư Đệ Nhị 900ml', '8935001000384', 'Gia vị & Dầu ăn', 'DVT06'),
('HH039', 'Bánh quy bơ Danisa hộp thiếc 454g', '8935001000391', 'Bánh kẹo', 'DVT03'),
('HH040', 'Hạt điều rang muối Bình Phước 500g', '8935001000407', 'Thực phẩm khô', 'DVT03'),
('HH041', 'Nước giặt OMO Matic cửa trên 3.6kg', '8935001000414', 'Hóa phẩm tẩy rửa', 'DVT07'),
('HH042', 'Nước rửa chén Sunlight chanh 3.6kg', '8935001000421', 'Hóa phẩm tẩy rửa', 'DVT06'),
('HH043', 'Nước lau sàn Sunlight thảo mộc 1kg', '8935001000438', 'Hóa phẩm tẩy rửa', 'DVT06'),
('HH044', 'Dầu gội Clear bạc hà mát lạnh 630g', '8935001000445', 'Chăm sóc cá nhân', 'DVT06'),
('HH045', 'Sữa tắm Lifebuoy bảo vệ vượt trội 800g', '8935001000452', 'Chăm sóc cá nhân', 'DVT06'),
('HH046', 'Kem đánh răng Colgate Optic White 100g', '8935001000469', 'Chăm sóc cá nhân', 'DVT03'),
('HH047', 'Khăn giấy rút Pulppy 2 lớp (Lốc 5 gói)', '8935001000476', 'Giấy vệ sinh', 'DVT07'),
('HH048', 'Giấy vệ sinh cuộn lớn công nghiệp 700g', '8935001000483', 'Giấy vệ sinh', 'DVT08'),
('HH049', 'Nước rửa tay khô Lifebuoy 500ml', '8935001000490', 'Chăm sóc cá nhân', 'DVT06'),
('HH050', 'Xịt khử mùi phòng Glade hương hoa lài 280ml', '8935001000506', 'Hóa phẩm gia đình', 'DVT06');

-- --------------------------------------------------------

--
-- Table structure for table `hopdong`
--

CREATE TABLE `hopdong` (
  `MaHopDong` varchar(20) NOT NULL,
  `MaNguon` varchar(20) NOT NULL,
  `LoaiHopDong` varchar(20) NOT NULL CHECK (`LoaiHopDong` in ('Cung Ứng','Xuất-Nhập')),
  `NgayBatDau` date DEFAULT NULL,
  `NgayKetThuc` date DEFAULT NULL,
  `GhiChu` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hopdong`
--

INSERT INTO `hopdong` (`MaHopDong`, `MaNguon`, `LoaiHopDong`, `NgayBatDau`, `NgayKetThuc`, `GhiChu`) VALUES
('HD001', 'NCC01', 'Cung Ứng', '2026-01-01', '2026-12-31', 'Hợp đồng cung ứng thiết bị điện tử năm 2026'),
('HD002', 'NCC02', 'Cung Ứng', '2026-01-01', '2026-12-31', 'Hợp đồng cung ứng văn phòng phẩm định kỳ'),
('HD003', 'NCC03', 'Cung Ứng', '2026-02-01', '2026-12-31', 'Hợp đồng cung ứng đồ gia dụng Sunhouse'),
('HD004', 'NCC04', 'Cung Ứng', '2026-01-15', '2026-12-31', 'Hợp đồng cung ứng thực phẩm và đồ uống'),
('HD005', 'DL01', 'Xuất-Nhập', '2026-03-01', '2026-12-31', 'Hợp đồng phân phối hóa mỹ phẩm cho đại lý');

-- --------------------------------------------------------

--
-- Table structure for table `hopdongchitiet`
--

CREATE TABLE `hopdongchitiet` (
  `id` int(11) NOT NULL,
  `MaHopDong` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `GiaThoaThuan` decimal(15,2) NOT NULL DEFAULT 0.00,
  `SoLuongCamKet` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hopdongchitiet`
--

INSERT INTO `hopdongchitiet` (`id`, `MaHopDong`, `MaHang`, `GiaThoaThuan`, `SoLuongCamKet`) VALUES
(1, 'HD001', 'HH001', 280000.00, 500),
(2, 'HD001', 'HH002', 520000.00, 300),
(3, 'HD001', 'HH003', 950000.00, 200),
(4, 'HD001', 'HH004', 145000.00, 800),
(5, 'HD001', 'HH005', 190000.00, 600),
(6, 'HD002', 'HH011', 72000.00, 2000),
(7, 'HD002', 'HH012', 78000.00, 1000),
(8, 'HD002', 'HH013', 95000.00, 500),
(9, 'HD002', 'HH019', 580000.00, 400),
(10, 'HD003', 'HH021', 210000.00, 400),
(11, 'HD003', 'HH022', 1150000.00, 150),
(12, 'HD003', 'HH025', 390000.00, 300),
(13, 'HD004', 'HH031', 98000.00, 1500),
(14, 'HD004', 'HH034', 320000.00, 1000),
(15, 'HD004', 'HH035', 115000.00, 1200),
(16, 'HD005', 'HH041', 165000.00, 600),
(17, 'HD005', 'HH042', 88000.00, 800),
(18, 'HD005', 'HH044', 148000.00, 500);

-- --------------------------------------------------------

--
-- Table structure for table `kho`
--

CREATE TABLE `kho` (
  `Makho` varchar(20) NOT NULL,
  `Tenkho` varchar(100) NOT NULL,
  `LoaiDonVi` varchar(20) NOT NULL DEFAULT 'kho' CHECK (`LoaiDonVi` in ('kho','ChiNhanh')),
  `DiaChi` varchar(255) DEFAULT NULL,
  `SoDienThoai` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kho`
--

INSERT INTO `kho` (`Makho`, `Tenkho`, `LoaiDonVi`, `DiaChi`, `SoDienThoai`) VALUES
('CN01', 'Chi Nhánh Cầu Giấy', 'ChiNhanh', '120 Xuân Thủy, Cầu Giấy, Hà Nội', '02438883333'),
('CN02', 'Chi Nhánh Quận 1', 'ChiNhanh', '45 Nguyễn Huệ, Quận 1, TP.HCM', '02838884444'),
('KHO01', 'Kho Tổng Miền Bắc', 'kho', 'KCN Bắc Thăng Long, Đông Anh, Hà Nội', '02438881111'),
('KHO02', 'Kho Tổng Miền Nam', 'kho', 'KCN Tân Bình, Quận Tân Phú, TP.HCM', '02838882222');

-- --------------------------------------------------------

--
-- Table structure for table `kiemke`
--

CREATE TABLE `kiemke` (
  `MaBienBan` varchar(20) NOT NULL,
  `MaKho` varchar(20) NOT NULL,
  `NgayKiem` date NOT NULL,
  `MucDich` varchar(255) DEFAULT NULL,
  `TrangThaiDuyet` varchar(20) NOT NULL DEFAULT 'Chờ Phê Duyệt' CHECK (`TrangThaiDuyet` in ('Chờ Phê Duyệt','Đã Duyệt','Từ Chối')),
  `NguoiDuyet` int(11) DEFAULT NULL,
  `Ngay_duyet` datetime DEFAULT NULL,
  `LyDoTuChoi` varchar(255) DEFAULT NULL,
  `NguoiKiem` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kiemke`
--

INSERT INTO `kiemke` (`MaBienBan`, `MaKho`, `NgayKiem`, `MucDich`, `TrangThaiDuyet`, `NguoiDuyet`, `Ngay_duyet`, `LyDoTuChoi`, `NguoiKiem`) VALUES
('KK001', 'KHO01', '2026-04-28', 'Kiểm kê định kỳ cuối tháng 4/2026', 'Đã Duyệt', 2, '2026-04-28 17:30:00', NULL, 4),
('KK002', 'KHO02', '2026-04-29', 'Kiểm kê đột xuất nhóm hàng gia dụng', 'Chờ Phê Duyệt', NULL, NULL, NULL, 5),
('KK003', 'CN01', '2026-04-30', 'Đối chiếu tồn kho chi nhánh Cầu Giấy', 'Từ Chối', 2, '2026-04-30 16:00:00', 'Thiếu chữ ký xác nhận của thủ kho', 4);

-- --------------------------------------------------------

--
-- Table structure for table `kiemkechitiet`
--

CREATE TABLE `kiemkechitiet` (
  `id` int(11) NOT NULL,
  `MaBienBan` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `DonViTinh` varchar(20) DEFAULT NULL,
  `DonGia` decimal(15,2) NOT NULL DEFAULT 0.00,
  `SoLuongHeThong` int(11) NOT NULL DEFAULT 0,
  `SoLuongKiemKe` int(11) NOT NULL DEFAULT 0,
  `ChenhLech` int(11) GENERATED ALWAYS AS (`SoLuongKiemKe` - `SoLuongHeThong`) STORED,
  `XuLy` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kiemkechitiet`
--

INSERT INTO `kiemkechitiet` (`id`, `MaBienBan`, `MaHang`, `DonViTinh`, `DonGia`, `SoLuongHeThong`, `SoLuongKiemKe`, `XuLy`) VALUES
(1, 'KK001', 'HH001', 'Cái', 280000.00, 120, 120, 'Khớp số liệu hệ thống'),
(2, 'KK001', 'HH002', 'Chiếc', 520000.00, 85, 83, 'Thiếu 2 chiếc - lập biên bản truy xuất'),
(3, 'KK001', 'HH011', 'Ram', 72000.00, 500, 502, 'Thừa 2 ram - điều chỉnh tăng tồn kho'),
(4, 'KK002', 'HH021', 'Chiếc', 210000.00, 110, 108, 'Chờ đối chiếu phiếu xuất hoàn NCC'),
(5, 'KK002', 'HH022', 'Chiếc', 1150000.00, 65, 65, 'Khớp số liệu'),
(6, 'KK003', 'HH041', 'Gói', 165000.00, 140, 139, 'Yêu cầu kiểm đếm lại');

-- --------------------------------------------------------

--
-- Table structure for table `lenhdieuchuyen`
--

CREATE TABLE `lenhdieuchuyen` (
  `MaLenh` varchar(20) NOT NULL,
  `Loai` varchar(10) NOT NULL CHECK (`Loai` in ('Xuất','Nhập')),
  `MaNguon` varchar(20) DEFAULT NULL,
  `MaKhoXuat` varchar(20) DEFAULT NULL,
  `MaKhoNhap` varchar(20) DEFAULT NULL,
  `SoDienThoai` varchar(20) DEFAULT NULL,
  `DiaChi` varchar(255) DEFAULT NULL,
  `LyDo` varchar(255) DEFAULT NULL,
  `TrangThai` varchar(20) NOT NULL DEFAULT 'Chờ Xử Lý' CHECK (`TrangThai` in ('Chờ Xử Lý','Hoàn Thành','Hủy')),
  `TrangThaiDuyet` varchar(20) NOT NULL DEFAULT 'Chờ Phê Duyệt' CHECK (`TrangThaiDuyet` in ('Chờ Phê Duyệt','Đã Duyệt','Từ Chối')),
  `NguoiDuyet` int(11) DEFAULT NULL,
  `NgayDuyet` datetime DEFAULT NULL,
  `LyDoTuChoi` varchar(255) DEFAULT NULL,
  `NgayTao` datetime DEFAULT current_timestamp(),
  `NguoiLap` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lenhdieuchuyen`
--

INSERT INTO `lenhdieuchuyen` (`MaLenh`, `Loai`, `MaNguon`, `MaKhoXuat`, `MaKhoNhap`, `SoDienThoai`, `DiaChi`, `LyDo`, `TrangThai`, `TrangThaiDuyet`, `NguoiDuyet`, `NgayDuyet`, `LyDoTuChoi`, `NgayTao`, `NguoiLap`) VALUES
('LDC001', 'Xuất', NULL, 'KHO01', 'CN01', '02438883333', '120 Xuân Thủy, Cầu Giấy, Hà Nội', 'Điều chuyển bổ sung hàng bán tháng 4', 'Hoàn Thành', 'Đã Duyệt', 2, '2026-04-11 09:30:00', NULL, '2026-04-11 08:15:00', 4),
('LDC002', 'Nhập', NULL, 'KHO01', 'CN01', '02438883333', '120 Xuân Thủy, Cầu Giấy, Hà Nội', 'Nhận hàng điều chuyển từ Kho Tổng Bắc', 'Hoàn Thành', 'Đã Duyệt', 2, '2026-04-12 14:00:00', NULL, '2026-04-12 10:00:00', 4),
('LDC003', 'Xuất', NULL, 'KHO02', 'CN02', '02838884444', '45 Nguyễn Huệ, Quận 1, TP.HCM', 'Cấp hàng đồ gia dụng cho CN Quận 1', 'Chờ Xử Lý', 'Chờ Phê Duyệt', NULL, NULL, NULL, '2026-04-25 11:20:00', 5),
('LDC004', 'Xuất', NULL, 'KHO01', 'KHO02', '02838882222', 'KCN Tân Bình, TP.HCM', 'Luân chuyển nội bộ tồn kho dư', 'Hủy', 'Từ Chối', 2, '2026-04-20 16:00:00', 'Kho đích hiện đã đủ tồn kho', '2026-04-20 13:45:00', 4);

-- --------------------------------------------------------

--
-- Table structure for table `lenhdieuchuyenchitiet`
--

CREATE TABLE `lenhdieuchuyenchitiet` (
  `id` int(11) NOT NULL,
  `MaLenh` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `DonViTinh` varchar(20) DEFAULT NULL,
  `DonGia` decimal(15,2) NOT NULL DEFAULT 0.00,
  `SoLuong` int(11) NOT NULL DEFAULT 0,
  `ChietKhau` decimal(5,2) NOT NULL DEFAULT 0.00,
  `ThanhTien` decimal(15,2) GENERATED ALWAYS AS (cast(`SoLuong` * `DonGia` * (1 - `ChietKhau` / 100.0) as decimal(15,2))) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lenhdieuchuyenchitiet`
--

INSERT INTO `lenhdieuchuyenchitiet` (`id`, `MaLenh`, `MaHang`, `DonViTinh`, `DonGia`, `SoLuong`, `ChietKhau`) VALUES
(1, 'LDC001', 'HH001', 'Cái', 280000.00, 30, 0.00),
(2, 'LDC001', 'HH011', 'Ram', 72000.00, 50, 0.00),
(3, 'LDC002', 'HH001', 'Cái', 280000.00, 30, 0.00),
(4, 'LDC002', 'HH011', 'Ram', 72000.00, 50, 0.00),
(5, 'LDC003', 'HH021', 'Chiếc', 210000.00, 20, 0.00),
(6, 'LDC003', 'HH023', 'Cái', 250000.00, 40, 0.00),
(7, 'LDC004', 'HH004', 'Cái', 145000.00, 50, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `nguonhang`
--

CREATE TABLE `nguonhang` (
  `MaNguon` varchar(20) NOT NULL,
  `TenNguon` varchar(100) NOT NULL,
  `LoaiNguon` varchar(30) NOT NULL DEFAULT 'NhaCungCap' CHECK (`LoaiNguon` in ('NhaCungCap','DaiLy','ChiNhanh')),
  `DiaChi` varchar(255) DEFAULT NULL,
  `SoDienThoai` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nguonhang`
--

INSERT INTO `nguonhang` (`MaNguon`, `TenNguon`, `LoaiNguon`, `DiaChi`, `SoDienThoai`) VALUES
('DL01', 'Đại Lý Phân Phối Tổng Hợp Minh Phát', 'DaiLy', '88 Giải Phóng, Hai Bà Trưng, Hà Nội', '02436281234'),
('NCC01', 'Công ty CP Thế Giới Số Digiworld', 'NhaCungCap', '201 Cách Mạng Tháng 8, Quận 3, TP.HCM', '02839290059'),
('NCC02', 'Tập đoàn Văn Phòng Phẩm Thiên Long', 'NhaCungCap', 'KCN Tân Tạo, Bình Tân, TP.HCM', '02837505555'),
('NCC03', 'Công ty CP Tập Đoàn Sunhouse', 'NhaCungCap', 'Tầng 12 Richy Tower, Cầu Giấy, Hà Nội', '02437366676'),
('NCC04', 'Công ty TNHH Thực Phẩm & Đồ Uống Việt', 'NhaCungCap', 'KCN VSIP 1, Thuận An, Bình Dương', '02743756888'),
('NCC05', 'Công ty TNHH Quốc Tế Unilever Việt Nam', 'NhaCungCap', '156 Nguyễn Lương Bằng, Quận 7, TP.HCM', '02854135686'),
('NHCN01', 'Chi Nhánh Miền Trung - Đà Nẵng', 'ChiNhanh', '210 Nguyễn Văn Linh, Hải Châu, Đà Nẵng', '02363889999');

-- --------------------------------------------------------

--
-- Table structure for table `nhanvienbanhang`
--

CREATE TABLE `nhanvienbanhang` (
  `MaNvbh` varchar(20) NOT NULL,
  `HoTen` varchar(100) NOT NULL,
  `SoDienThoai` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nhanvienbanhang`
--

INSERT INTO `nhanvienbanhang` (`MaNvbh`, `HoTen`, `SoDienThoai`) VALUES
('NVBH01', 'Nguyễn Minh Tuấn', '0912345601'),
('NVBH02', 'Trần Thị Thu Hà', '0912345602'),
('NVBH03', 'Lê Hoàng Nam', '0912345603'),
('NVBH04', 'Phạm Ngọc Anh', '0912345604');

-- --------------------------------------------------------

--
-- Table structure for table `nhatkyhoatdong`
--

CREATE TABLE `nhatkyhoatdong` (
  `id` int(11) NOT NULL,
  `NguoiDung` int(11) DEFAULT NULL,
  `HanhDong` varchar(100) NOT NULL,
  `DoiTuong` varchar(100) DEFAULT NULL,
  `NoiDung` longtext DEFAULT NULL,
  `ThoiGian` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nhatkyhoatdong`
--

INSERT INTO `nhatkyhoatdong` (`id`, `NguoiDung`, `HanhDong`, `DoiTuong`, `NoiDung`, `ThoiGian`) VALUES
(1, 1, 'Tạo tài khoản', 'users', 'Tạo tài khoản nhân viên kho nvkho_01 và nvkho_02', '2026-03-01 08:00:00'),
(2, 4, 'Lập phiếu nhập', 'PhieuKho', 'Tạo phiếu nhập PN001 từ NCC01 gồm 3 mặt hàng điện tử', '2026-03-15 08:30:00'),
(3, 2, 'Phê duyệt phiếu', 'PhieuKho', 'Duyệt phiếu nhập PN001 và cập nhật tồn kho KHO01', '2026-03-15 10:00:00'),
(4, 5, 'Lập phiếu nhập', 'PhieuKho', 'Tạo phiếu nhập PN003 từ NCC03 cho KHO02', '2026-04-05 09:00:00'),
(5, 4, 'Lập lệnh chuyển', 'LenhDieuChuyen', 'Tạo lệnh điều chuyển LDC001 từ KHO01 sang CN01', '2026-04-11 08:15:00'),
(6, 2, 'Duyệt lệnh chuyển', 'LenhDieuChuyen', 'Phê duyệt lệnh LDC001', '2026-04-11 09:30:00'),
(7, 3, 'Từ chối phiếu', 'PhieuKho', 'Từ chối phiếu xuất PX004 do chưa có kế hoạch kinh doanh', '2026-04-26 17:00:00'),
(8, 2, 'Duyệt kiểm kê', 'KiemKe', 'Phê duyệt biên bản kiểm kê KK001 tại KHO01', '2026-04-28 17:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `phieukho`
--

CREATE TABLE `phieukho` (
  `MaPhieu` varchar(20) NOT NULL,
  `LoaiPhieu` varchar(10) NOT NULL CHECK (`LoaiPhieu` in ('Nhập','Xuất')),
  `NghiepVu` varchar(30) NOT NULL CHECK (`NghiepVu` in ('nhap_ncc','xuat_hoan_ncc','xuat_dieu_chuyen','nhap_dieu_chuyen','xuat_nvbh','nhap_tra_lai_nvbh')),
  `MaKho` varchar(20) NOT NULL,
  `MaNguon` varchar(20) DEFAULT NULL,
  `MaNvbh` varchar(20) DEFAULT NULL,
  `MaLenh` varchar(20) DEFAULT NULL,
  `SoDienThoai` varchar(20) DEFAULT NULL,
  `DiaChi` varchar(255) DEFAULT NULL,
  `LyDo` varchar(255) DEFAULT NULL,
  `TongTien` decimal(15,2) DEFAULT 0.00,
  `TrangThaiDuyet` varchar(20) NOT NULL DEFAULT 'Chờ Phê Duyệt' CHECK (`TrangThaiDuyet` in ('Chờ Phê Duyệt','Đã Duyệt','Từ Chối')),
  `NguoiDuyet` int(11) DEFAULT NULL,
  `NgayDuyet` datetime DEFAULT NULL,
  `LyDoTuChoi` varchar(255) DEFAULT NULL,
  `NgayTao` datetime DEFAULT current_timestamp(),
  `NguoiLap` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieukho`
--

INSERT INTO `phieukho` (`MaPhieu`, `LoaiPhieu`, `NghiepVu`, `MaKho`, `MaNguon`, `MaNvbh`, `MaLenh`, `SoDienThoai`, `DiaChi`, `LyDo`, `TongTien`, `TrangThaiDuyet`, `NguoiDuyet`, `NgayDuyet`, `LyDoTuChoi`, `NgayTao`, `NguoiLap`) VALUES
('PN001', 'Nhập', 'nhap_ncc', 'KHO01', 'NCC01', NULL, NULL, '02839290059', 'KCN Bắc Thăng Long, Hà Nội', 'Nhập hàng điện tử đợt 1 theo HD001', 127597500.00, 'Đã Duyệt', 2, '2026-03-15 10:00:00', NULL, '2026-03-15 08:30:00', 4),
('PN002', 'Nhập', 'nhap_ncc', 'KHO01', 'NCC02', NULL, NULL, '02837505555', 'KCN Bắc Thăng Long, Hà Nội', 'Nhập văn phòng phẩm đợt 1 theo HD002', 69204000.00, 'Đã Duyệt', 2, '2026-03-20 15:00:00', NULL, '2026-03-20 13:15:00', 4),
('PN003', 'Nhập', 'nhap_ncc', 'KHO02', 'NCC03', NULL, NULL, '02437366676', 'KCN Tân Bình, TP.HCM', 'Nhập đồ gia dụng tháng 4 theo HD003', 98081250.00, 'Đã Duyệt', 3, '2026-04-05 11:00:00', NULL, '2026-04-05 09:00:00', 5),
('PN004', 'Nhập', 'nhap_ncc', 'KHO02', 'NCC04', NULL, NULL, '02743756888', 'KCN Tân Bình, TP.HCM', 'Nhập đồ uống và thực phẩm tháng 4', 190112000.00, 'Đã Duyệt', 3, '2026-04-10 14:30:00', NULL, '2026-04-10 10:20:00', 5),
('PN005', 'Nhập', 'nhap_dieu_chuyen', 'CN01', NULL, NULL, 'LDC002', '02438883333', '120 Xuân Thủy, Hà Nội', 'Nhập điều chuyển theo lệnh LDC002', 12000000.00, 'Đã Duyệt', 2, '2026-04-13 10:30:00', NULL, '2026-04-13 09:45:00', 4),
('PN006', 'Nhập', 'nhap_tra_lai_nvbh', 'KHO01', NULL, 'NVBH01', NULL, '0912345601', 'Hà Nội', 'NVBH hoàn trả hàng chưa bán hết', 2750000.00, 'Đã Duyệt', 2, '2026-04-18 11:20:00', NULL, '2026-04-18 10:00:00', 4),
('PN007', 'Nhập', 'nhap_ncc', 'KHO01', 'NCC05', NULL, NULL, '02854135686', 'KCN Bắc Thăng Long, Hà Nội', 'Nhập bổ sung hóa mỹ phẩm cuối tháng', 27060000.00, 'Chờ Phê Duyệt', NULL, NULL, NULL, '2026-04-25 09:15:00', 4),
('PX001', 'Xuất', 'xuat_dieu_chuyen', 'KHO01', NULL, NULL, 'LDC001', '02438883333', '120 Xuân Thủy, Hà Nội', 'Xuất điều chuyển theo lệnh LDC001', 12000000.00, 'Đã Duyệt', 2, '2026-04-12 09:00:00', NULL, '2026-04-12 08:00:00', 4),
('PX002', 'Xuất', 'xuat_nvbh', 'KHO01', NULL, 'NVBH01', NULL, '0912345601', 'Hà Nội', 'Xuất hàng cho NVBH Nguyễn Minh Tuấn', 13550000.00, 'Đã Duyệt', 2, '2026-04-15 16:00:00', NULL, '2026-04-15 14:10:00', 4),
('PX003', 'Xuất', 'xuat_hoan_ncc', 'KHO02', 'NCC03', NULL, NULL, '02437366676', 'KCN Tân Bình, TP.HCM', 'Xuất hoàn ấm siêu tốc lỗi kỹ thuật', 2100000.00, 'Đã Duyệt', 3, '2026-04-20 15:40:00', NULL, '2026-04-20 14:00:00', 5),
('PX004', 'Xuất', 'xuat_nvbh', 'KHO02', NULL, 'NVBH03', NULL, '0912345603', 'TP.HCM', 'Xuất hàng khuyến mãi cho NVBH03', 5250000.00, 'Từ Chối', 3, '2026-04-26 17:00:00', 'Chưa có kế hoạch duyệt từ phòng KD', '2026-04-26 15:30:00', 5);

-- --------------------------------------------------------

--
-- Table structure for table `phieukhochitiet`
--

CREATE TABLE `phieukhochitiet` (
  `id` int(11) NOT NULL,
  `MaPhieu` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `MaVach` varchar(50) DEFAULT NULL,
  `DonViTinh` varchar(20) DEFAULT NULL,
  `TrangThai` varchar(20) DEFAULT 'Bình Thường' CHECK (`TrangThai` in ('Bình Thường','Bị Lỗi')),
  `DonGia` decimal(15,2) NOT NULL DEFAULT 0.00,
  `SoLuong` int(11) NOT NULL DEFAULT 0,
  `ChietKhau` decimal(5,2) NOT NULL DEFAULT 0.00,
  `ThanhTien` decimal(15,2) GENERATED ALWAYS AS (cast(`SoLuong` * `DonGia` * (1 - `ChietKhau` / 100.0) as decimal(15,2))) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieukhochitiet`
--

INSERT INTO `phieukhochitiet` (`id`, `MaPhieu`, `MaHang`, `MaVach`, `DonViTinh`, `TrangThai`, `DonGia`, `SoLuong`, `ChietKhau`) VALUES
(1, 'PN001', 'HH001', '8935001000018', 'Cái', 'Bình Thường', 280000.00, 150, 2.00),
(2, 'PN001', 'HH002', '8935001000025', 'Chiếc', 'Bình Thường', 520000.00, 100, 0.00),
(3, 'PN001', 'HH004', '8935001000049', 'Cái', 'Bình Thường', 145000.00, 250, 5.00),
(4, 'PN002', 'HH011', '8935001000117', 'Ram', 'Bình Thường', 72000.00, 600, 3.00),
(5, 'PN002', 'HH012', '8935001000124', 'Hộp', 'Bình Thường', 78000.00, 350, 0.00),
(6, 'PN003', 'HH021', '8935001000216', 'Chiếc', 'Bình Thường', 210000.00, 120, 0.00),
(7, 'PN003', 'HH022', '8935001000223', 'Chiếc', 'Bình Thường', 1150000.00, 65, 2.50),
(8, 'PN004', 'HH031', '8935001000315', 'Thùng', 'Bình Thường', 98000.00, 450, 0.00),
(9, 'PN004', 'HH034', '8935001000346', 'Thùng', 'Bình Thường', 320000.00, 310, 1.50),
(10, 'PN004', 'HH035', '8935001000353', 'Thùng', 'Bình Thường', 115000.00, 420, 0.00),
(11, 'PX001', 'HH001', '8935001000018', 'Cái', 'Bình Thường', 280000.00, 30, 0.00),
(12, 'PX001', 'HH011', '8935001000117', 'Ram', 'Bình Thường', 72000.00, 50, 0.00),
(13, 'PN005', 'HH001', '8935001000018', 'Cái', 'Bình Thường', 280000.00, 30, 0.00),
(14, 'PN005', 'HH011', '8935001000117', 'Ram', 'Bình Thường', 72000.00, 50, 0.00),
(15, 'PX002', 'HH002', '8935001000025', 'Chiếc', 'Bình Thường', 550000.00, 20, 0.00),
(16, 'PX002', 'HH012', '8935001000124', 'Hộp', 'Bình Thường', 85000.00, 30, 0.00),
(17, 'PN006', 'HH002', '8935001000025', 'Chiếc', 'Bình Thường', 550000.00, 5, 0.00),
(18, 'PX003', 'HH021', '8935001000216', 'Chiếc', 'Bị Lỗi', 210000.00, 10, 0.00),
(19, 'PN007', 'HH041', '8935001000414', 'Gói', 'Bình Thường', 165000.00, 100, 0.00),
(20, 'PN007', 'HH042', '8935001000421', 'Chai', 'Bình Thường', 88000.00, 120, 0.00),
(21, 'PX004', 'HH031', '8935001000315', 'Thùng', 'Bình Thường', 105000.00, 50, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `tonkho`
--

CREATE TABLE `tonkho` (
  `id` int(11) NOT NULL,
  `MaKho` varchar(20) NOT NULL,
  `MaHang` varchar(20) NOT NULL,
  `MaViTri` varchar(30) DEFAULT NULL,
  `TrangThai` varchar(20) NOT NULL DEFAULT 'Bình Thường' CHECK (`TrangThai` in ('Bình Thường','Bị Lỗi')),
  `SoLuong` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tonkho`
--

INSERT INTO `tonkho` (`id`, `MaKho`, `MaHang`, `MaViTri`, `TrangThai`, `SoLuong`) VALUES
(1, 'KHO01', 'HH001', 'VT-K1-A1-01', 'Bình Thường', 120),
(2, 'KHO01', 'HH002', 'VT-K1-A1-01', 'Bình Thường', 85),
(3, 'KHO01', 'HH003', 'VT-K1-A1-01', 'Bình Thường', 60),
(4, 'KHO01', 'HH004', 'VT-K1-A1-02', 'Bình Thường', 250),
(5, 'KHO01', 'HH005', 'VT-K1-A1-02', 'Bình Thường', 180),
(6, 'KHO01', 'HH006', 'VT-K1-A1-02', 'Bình Thường', 95),
(7, 'KHO01', 'HH007', 'VT-K1-A1-02', 'Bình Thường', 70),
(8, 'KHO01', 'HH008', 'VT-K1-A1-02', 'Bình Thường', 300),
(9, 'KHO01', 'HH009', 'VT-K1-A1-01', 'Bình Thường', 55),
(10, 'KHO01', 'HH010', 'VT-K1-A1-01', 'Bình Thường', 40),
(11, 'KHO01', 'HH011', 'VT-K1-B1-01', 'Bình Thường', 500),
(12, 'KHO01', 'HH012', 'VT-K1-B1-01', 'Bình Thường', 320),
(13, 'KHO01', 'HH013', 'VT-K1-B1-01', 'Bình Thường', 210),
(14, 'KHO01', 'HH014', 'VT-K1-B1-02', 'Bình Thường', 150),
(15, 'KHO01', 'HH015', 'VT-K1-B1-02', 'Bình Thường', 190),
(16, 'KHO01', 'HH016', 'VT-K1-B1-02', 'Bình Thường', 140),
(17, 'KHO01', 'HH017', 'VT-K1-B1-02', 'Bình Thường', 400),
(18, 'KHO01', 'HH018', 'VT-K1-B1-02', 'Bình Thường', 360),
(19, 'KHO01', 'HH019', 'VT-K1-B1-01', 'Bình Thường', 75),
(20, 'KHO01', 'HH020', 'VT-K1-C1-01', 'Bình Thường', 25),
(21, 'KHO02', 'HH021', 'VT-K2-A1-01', 'Bình Thường', 110),
(22, 'KHO02', 'HH022', 'VT-K2-A1-01', 'Bình Thường', 65),
(23, 'KHO02', 'HH023', 'VT-K2-A1-01', 'Bình Thường', 200),
(24, 'KHO02', 'HH024', 'VT-K2-A1-01', 'Bình Thường', 90),
(25, 'KHO02', 'HH025', 'VT-K2-A1-02', 'Bình Thường', 130),
(26, 'KHO02', 'HH026', 'VT-K2-A1-02', 'Bình Thường', 85),
(27, 'KHO02', 'HH027', 'VT-K2-A1-02', 'Bình Thường', 70),
(28, 'KHO02', 'HH028', 'VT-K2-A1-02', 'Bình Thường', 50),
(29, 'KHO02', 'HH029', 'VT-K2-A1-02', 'Bình Thường', 95),
(30, 'KHO02', 'HH030', 'VT-K2-A1-01', 'Bình Thường', 115),
(31, 'KHO02', 'HH031', 'VT-K2-B1-01', 'Bình Thường', 450),
(32, 'KHO02', 'HH032', 'VT-K2-B1-01', 'Bình Thường', 280),
(33, 'KHO02', 'HH033', 'VT-K2-B1-01', 'Bình Thường', 390),
(34, 'KHO02', 'HH034', 'VT-K2-B1-01', 'Bình Thường', 310),
(35, 'KHO02', 'HH035', 'VT-K2-B1-01', 'Bình Thường', 420),
(36, 'KHO02', 'HH036', 'VT-K2-B1-01', 'Bình Thường', 260),
(37, 'KHO02', 'HH037', 'VT-K2-B1-01', 'Bình Thường', 340),
(38, 'KHO02', 'HH038', 'VT-K2-B1-01', 'Bình Thường', 300),
(39, 'KHO02', 'HH039', 'VT-K2-B1-01', 'Bình Thường', 180),
(40, 'KHO02', 'HH040', 'VT-K2-B1-01', 'Bình Thường', 150),
(41, 'CN01', 'HH041', 'VT-CN1-A1-01', 'Bình Thường', 140),
(42, 'CN01', 'HH042', 'VT-CN1-A1-01', 'Bình Thường', 160),
(43, 'CN01', 'HH043', 'VT-CN1-A1-01', 'Bình Thường', 190),
(44, 'CN01', 'HH044', 'VT-CN1-A1-01', 'Bình Thường', 130),
(45, 'CN01', 'HH045', 'VT-CN1-A1-01', 'Bình Thường', 125),
(46, 'CN02', 'HH046', 'VT-CN2-A1-01', 'Bình Thường', 220),
(47, 'CN02', 'HH047', 'VT-CN2-A1-01', 'Bình Thường', 270),
(48, 'CN02', 'HH048', 'VT-CN2-A1-01', 'Bình Thường', 310),
(49, 'CN02', 'HH049', 'VT-CN2-A1-01', 'Bình Thường', 175),
(50, 'CN02', 'HH050', 'VT-CN2-A1-01', 'Bình Thường', 145),
(51, 'KHO01', 'HH002', 'VT-K1-C1-01', 'Bị Lỗi', 3),
(52, 'KHO02', 'HH021', 'VT-K2-A1-02', 'Bị Lỗi', 5),
(53, 'CN01', 'HH041', 'VT-CN1-A1-01', 'Bị Lỗi', 2);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `HoTen` varchar(100) DEFAULT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'NhanVienKho' CHECK (`role` in ('QuanTri','QuanLyKho','NhanVienKho')),
  `HoatDong` tinyint(4) NOT NULL DEFAULT 1,
  `NgayTao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `HoTen`, `role`, `HoatDong`, `NgayTao`) VALUES
(1, 'admin', '$2b$10$hash_admin_001', 'Trần Đăng Khoa', 'QuanTri', 1, '2026-12-01 18:34:02'),
(2, 'qlkho_01', '$2b$10$hash_qlkho_002', 'Nguyễn Phúc Tịnh', 'QuanLyKho', 1, '2026-12-01 18:34:02'),
(3, 'qlkho_02', '$2b$10$hash_qlkho_003', 'Lê Thị Kim Xuyến', 'QuanLyKho', 1, '2026-12-01 18:34:02'),
(4, 'nvkho_01', '$2b$10$hash_nvkho_004', 'Trần Anh Tuấn', 'NhanVienKho', 1, '2026-12-01 18:34:02'),
(5, 'nvkho_02', '$2b$10$hash_nvkho_005', 'Ngô Ngọc Bảo Lân', 'NhanVienKho', 1, '2026-12-01 18:34:02'),
(6, 'ttuan6049@gmail.com', '$2y$12$iHbMwvvyKke7ov/2CVXJuuexQJVXfQvAXxjd8JWszp5MK6o/w3KUa', 'Trần Anh Tuấn', 'NhanVienKho', 1, '2026-12-01 18:56:40'),
(7, 'NVkho1', '$2y$12$MTDHByY6j1jFOmKR3l6jXuL/34.uERznB/ohSeVGfRSDokO49raly', 'Trần Anh Tuấn', 'NhanVienKho', 1, '2026-12-01 19:00:14');

-- --------------------------------------------------------

--
-- Table structure for table `vitriluutru`
--

CREATE TABLE `vitriluutru` (
  `MaViTri` varchar(30) NOT NULL,
  `MaKho` varchar(20) NOT NULL,
  `day` varchar(10) NOT NULL,
  `Ke` varchar(10) NOT NULL,
  `O` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vitriluutru`
--

INSERT INTO `vitriluutru` (`MaViTri`, `MaKho`, `day`, `Ke`, `O`) VALUES
('VT-CN1-A1-01', 'CN01', 'A', 'K1', 'O1'),
('VT-CN2-A1-01', 'CN02', 'A', 'K1', 'O1'),
('VT-K1-A1-01', 'KHO01', 'A', 'K1', 'O1'),
('VT-K1-A1-02', 'KHO01', 'A', 'K1', 'O2'),
('VT-K1-B1-01', 'KHO01', 'B', 'K1', 'O1'),
('VT-K1-B1-02', 'KHO01', 'B', 'K1', 'O2'),
('VT-K1-C1-01', 'KHO01', 'C', 'K1', 'O1'),
('VT-K2-A1-01', 'KHO02', 'A', 'K1', 'O1'),
('VT-K2-A1-02', 'KHO02', 'A', 'K1', 'O2'),
('VT-K2-B1-01', 'KHO02', 'B', 'K1', 'O1');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_baocaonhapncc`
-- (See below for the actual view)
--
CREATE TABLE `v_baocaonhapncc` (
`Ngay` date
,`TenNguon` varchar(100)
,`MaPhieu` varchar(20)
,`TongTien` decimal(15,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_bao_cao_xuat_kho`
-- (See below for the actual view)
--
CREATE TABLE `v_bao_cao_xuat_kho` (
`Thang` varchar(7)
,`NghiepVu` varchar(30)
,`SoPhieu` bigint(21)
,`TongTien` decimal(37,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_tonkhotonghop`
-- (See below for the actual view)
--
CREATE TABLE `v_tonkhotonghop` (
`MaKho` varchar(20)
,`TenKho` varchar(100)
,`LoaiSanPham` varchar(100)
,`MaHang` varchar(20)
,`TenHang` varchar(150)
,`MaViTri` varchar(30)
,`TrangThai` varchar(20)
,`SoLuong` int(11)
);

-- --------------------------------------------------------

--
-- Structure for view `v_baocaonhapncc`
--
DROP TABLE IF EXISTS `v_baocaonhapncc`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_baocaonhapncc`  AS SELECT cast(`p`.`NgayTao` as date) AS `Ngay`, `n`.`TenNguon` AS `TenNguon`, `p`.`MaPhieu` AS `MaPhieu`, `p`.`TongTien` AS `TongTien` FROM (`phieukho` `p` join `nguonhang` `n` on(`p`.`MaNguon` = `n`.`MaNguon`)) WHERE `p`.`NghiepVu` = 'nhap_ncc' AND `p`.`TrangThaiDuyet` = 'Đã Duyệt' ;

-- --------------------------------------------------------

--
-- Structure for view `v_bao_cao_xuat_kho`
--
DROP TABLE IF EXISTS `v_bao_cao_xuat_kho`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_bao_cao_xuat_kho`  AS SELECT date_format(`phieukho`.`NgayTao`,'%Y-%m') AS `Thang`, `phieukho`.`NghiepVu` AS `NghiepVu`, count(0) AS `SoPhieu`, sum(`phieukho`.`TongTien`) AS `TongTien` FROM `phieukho` WHERE `phieukho`.`TrangThaiDuyet` = 'Đã Duyệt' AND `phieukho`.`LoaiPhieu` = 'Xuất' GROUP BY date_format(`phieukho`.`NgayTao`,'%Y-%m'), `phieukho`.`NghiepVu` ;

-- --------------------------------------------------------

--
-- Structure for view `v_tonkhotonghop`
--
DROP TABLE IF EXISTS `v_tonkhotonghop`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_tonkhotonghop`  AS SELECT `k`.`Makho` AS `MaKho`, `k`.`Tenkho` AS `TenKho`, `h`.`LoaiSanPham` AS `LoaiSanPham`, `h`.`MaHang` AS `MaHang`, `h`.`TenHang` AS `TenHang`, `t`.`MaViTri` AS `MaViTri`, `t`.`TrangThai` AS `TrangThai`, `t`.`SoLuong` AS `SoLuong` FROM ((`tonkho` `t` join `kho` `k` on(`t`.`MaKho` = `k`.`Makho`)) join `hanghoa` `h` on(`t`.`MaHang` = `h`.`MaHang`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `donvitinh`
--
ALTER TABLE `donvitinh`
  ADD PRIMARY KEY (`MaDVT`);

--
-- Indexes for table `hanghoa`
--
ALTER TABLE `hanghoa`
  ADD PRIMARY KEY (`MaHang`),
  ADD UNIQUE KEY `MaVach` (`MaVach`),
  ADD KEY `MaDVT` (`MaDVT`);

--
-- Indexes for table `hopdong`
--
ALTER TABLE `hopdong`
  ADD PRIMARY KEY (`MaHopDong`),
  ADD KEY `MaNguon` (`MaNguon`);

--
-- Indexes for table `hopdongchitiet`
--
ALTER TABLE `hopdongchitiet`
  ADD PRIMARY KEY (`id`),
  ADD KEY `MaHopDong` (`MaHopDong`),
  ADD KEY `MaHang` (`MaHang`);

--
-- Indexes for table `kho`
--
ALTER TABLE `kho`
  ADD PRIMARY KEY (`Makho`);

--
-- Indexes for table `kiemke`
--
ALTER TABLE `kiemke`
  ADD PRIMARY KEY (`MaBienBan`),
  ADD KEY `MaKho` (`MaKho`),
  ADD KEY `NguoiDuyet` (`NguoiDuyet`),
  ADD KEY `NguoiKiem` (`NguoiKiem`);

--
-- Indexes for table `kiemkechitiet`
--
ALTER TABLE `kiemkechitiet`
  ADD PRIMARY KEY (`id`),
  ADD KEY `MaBienBan` (`MaBienBan`),
  ADD KEY `MaHang` (`MaHang`);

--
-- Indexes for table `lenhdieuchuyen`
--
ALTER TABLE `lenhdieuchuyen`
  ADD PRIMARY KEY (`MaLenh`),
  ADD KEY `MaNguon` (`MaNguon`),
  ADD KEY `MaKhoXuat` (`MaKhoXuat`),
  ADD KEY `MaKhoNhap` (`MaKhoNhap`),
  ADD KEY `NguoiDuyet` (`NguoiDuyet`),
  ADD KEY `NguoiLap` (`NguoiLap`);

--
-- Indexes for table `lenhdieuchuyenchitiet`
--
ALTER TABLE `lenhdieuchuyenchitiet`
  ADD PRIMARY KEY (`id`),
  ADD KEY `MaLenh` (`MaLenh`),
  ADD KEY `MaHang` (`MaHang`);

--
-- Indexes for table `nguonhang`
--
ALTER TABLE `nguonhang`
  ADD PRIMARY KEY (`MaNguon`);

--
-- Indexes for table `nhanvienbanhang`
--
ALTER TABLE `nhanvienbanhang`
  ADD PRIMARY KEY (`MaNvbh`);

--
-- Indexes for table `nhatkyhoatdong`
--
ALTER TABLE `nhatkyhoatdong`
  ADD PRIMARY KEY (`id`),
  ADD KEY `NguoiDung` (`NguoiDung`);

--
-- Indexes for table `phieukho`
--
ALTER TABLE `phieukho`
  ADD PRIMARY KEY (`MaPhieu`),
  ADD KEY `MaKho` (`MaKho`),
  ADD KEY `MaNguon` (`MaNguon`),
  ADD KEY `MaNvbh` (`MaNvbh`),
  ADD KEY `MaLenh` (`MaLenh`),
  ADD KEY `NguoiDuyet` (`NguoiDuyet`),
  ADD KEY `NguoiLap` (`NguoiLap`);

--
-- Indexes for table `phieukhochitiet`
--
ALTER TABLE `phieukhochitiet`
  ADD PRIMARY KEY (`id`),
  ADD KEY `MaPhieu` (`MaPhieu`),
  ADD KEY `MaHang` (`MaHang`);

--
-- Indexes for table `tonkho`
--
ALTER TABLE `tonkho`
  ADD PRIMARY KEY (`id`),
  ADD KEY `MaKho` (`MaKho`),
  ADD KEY `MaHang` (`MaHang`),
  ADD KEY `MaViTri` (`MaViTri`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `vitriluutru`
--
ALTER TABLE `vitriluutru`
  ADD PRIMARY KEY (`MaViTri`),
  ADD KEY `MaKho` (`MaKho`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `hopdongchitiet`
--
ALTER TABLE `hopdongchitiet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `kiemkechitiet`
--
ALTER TABLE `kiemkechitiet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `lenhdieuchuyenchitiet`
--
ALTER TABLE `lenhdieuchuyenchitiet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `nhatkyhoatdong`
--
ALTER TABLE `nhatkyhoatdong`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `phieukhochitiet`
--
ALTER TABLE `phieukhochitiet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `tonkho`
--
ALTER TABLE `tonkho`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `hanghoa`
--
ALTER TABLE `hanghoa`
  ADD CONSTRAINT `hanghoa_ibfk_1` FOREIGN KEY (`MaDVT`) REFERENCES `donvitinh` (`MaDVT`);

--
-- Constraints for table `hopdong`
--
ALTER TABLE `hopdong`
  ADD CONSTRAINT `hopdong_ibfk_1` FOREIGN KEY (`MaNguon`) REFERENCES `nguonhang` (`MaNguon`);

--
-- Constraints for table `hopdongchitiet`
--
ALTER TABLE `hopdongchitiet`
  ADD CONSTRAINT `hopdongchitiet_ibfk_1` FOREIGN KEY (`MaHopDong`) REFERENCES `hopdong` (`MaHopDong`) ON DELETE CASCADE,
  ADD CONSTRAINT `hopdongchitiet_ibfk_2` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`);

--
-- Constraints for table `kiemke`
--
ALTER TABLE `kiemke`
  ADD CONSTRAINT `kiemke_ibfk_1` FOREIGN KEY (`MaKho`) REFERENCES `kho` (`Makho`),
  ADD CONSTRAINT `kiemke_ibfk_2` FOREIGN KEY (`NguoiDuyet`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `kiemke_ibfk_3` FOREIGN KEY (`NguoiKiem`) REFERENCES `users` (`id`);

--
-- Constraints for table `kiemkechitiet`
--
ALTER TABLE `kiemkechitiet`
  ADD CONSTRAINT `kiemkechitiet_ibfk_1` FOREIGN KEY (`MaBienBan`) REFERENCES `kiemke` (`MaBienBan`) ON DELETE CASCADE,
  ADD CONSTRAINT `kiemkechitiet_ibfk_2` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`);

--
-- Constraints for table `lenhdieuchuyen`
--
ALTER TABLE `lenhdieuchuyen`
  ADD CONSTRAINT `lenhdieuchuyen_ibfk_1` FOREIGN KEY (`MaNguon`) REFERENCES `nguonhang` (`MaNguon`),
  ADD CONSTRAINT `lenhdieuchuyen_ibfk_2` FOREIGN KEY (`MaKhoXuat`) REFERENCES `kho` (`Makho`),
  ADD CONSTRAINT `lenhdieuchuyen_ibfk_3` FOREIGN KEY (`MaKhoNhap`) REFERENCES `kho` (`Makho`),
  ADD CONSTRAINT `lenhdieuchuyen_ibfk_4` FOREIGN KEY (`NguoiDuyet`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `lenhdieuchuyen_ibfk_5` FOREIGN KEY (`NguoiLap`) REFERENCES `users` (`id`);

--
-- Constraints for table `lenhdieuchuyenchitiet`
--
ALTER TABLE `lenhdieuchuyenchitiet`
  ADD CONSTRAINT `lenhdieuchuyenchitiet_ibfk_1` FOREIGN KEY (`MaLenh`) REFERENCES `lenhdieuchuyen` (`MaLenh`) ON DELETE CASCADE,
  ADD CONSTRAINT `lenhdieuchuyenchitiet_ibfk_2` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`);

--
-- Constraints for table `nhatkyhoatdong`
--
ALTER TABLE `nhatkyhoatdong`
  ADD CONSTRAINT `nhatkyhoatdong_ibfk_1` FOREIGN KEY (`NguoiDung`) REFERENCES `users` (`id`);

--
-- Constraints for table `phieukho`
--
ALTER TABLE `phieukho`
  ADD CONSTRAINT `phieukho_ibfk_1` FOREIGN KEY (`MaKho`) REFERENCES `kho` (`Makho`),
  ADD CONSTRAINT `phieukho_ibfk_2` FOREIGN KEY (`MaNguon`) REFERENCES `nguonhang` (`MaNguon`),
  ADD CONSTRAINT `phieukho_ibfk_3` FOREIGN KEY (`MaNvbh`) REFERENCES `nhanvienbanhang` (`MaNvbh`),
  ADD CONSTRAINT `phieukho_ibfk_4` FOREIGN KEY (`MaLenh`) REFERENCES `lenhdieuchuyen` (`MaLenh`),
  ADD CONSTRAINT `phieukho_ibfk_5` FOREIGN KEY (`NguoiDuyet`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `phieukho_ibfk_6` FOREIGN KEY (`NguoiLap`) REFERENCES `users` (`id`);

--
-- Constraints for table `phieukhochitiet`
--
ALTER TABLE `phieukhochitiet`
  ADD CONSTRAINT `phieukhochitiet_ibfk_1` FOREIGN KEY (`MaPhieu`) REFERENCES `phieukho` (`MaPhieu`) ON DELETE CASCADE,
  ADD CONSTRAINT `phieukhochitiet_ibfk_2` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`);

--
-- Constraints for table `tonkho`
--
ALTER TABLE `tonkho`
  ADD CONSTRAINT `tonkho_ibfk_1` FOREIGN KEY (`MaKho`) REFERENCES `kho` (`Makho`),
  ADD CONSTRAINT `tonkho_ibfk_2` FOREIGN KEY (`MaHang`) REFERENCES `hanghoa` (`MaHang`),
  ADD CONSTRAINT `tonkho_ibfk_3` FOREIGN KEY (`MaViTri`) REFERENCES `vitriluutru` (`MaViTri`);

--
-- Constraints for table `vitriluutru`
--
ALTER TABLE `vitriluutru`
  ADD CONSTRAINT `vitriluutru_ibfk_1` FOREIGN KEY (`MaKho`) REFERENCES `kho` (`Makho`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
