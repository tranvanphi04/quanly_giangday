-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: localhost:3306
-- Thời gian đã tạo: Th6 14, 2025 lúc 10:41 AM
-- Phiên bản máy phục vụ: 8.0.30
-- Phiên bản PHP: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `quanly_giangday`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bang_cap`
--

CREATE TABLE `bang_cap` (
  `id` int NOT NULL,
  `ten_day_du` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ten_viet_tat` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `bang_cap`
--

INSERT INTO `bang_cap` (`id`, `ten_day_du`, `ten_viet_tat`) VALUES
(1, 'Tiến sĩ', 'TSA'),
(2, 'Thạc sĩ', 'ThS'),
(3, 'Cử nhân', 'CN'),
(13, '12344', '12344'),
(16, 'Tiến sĩi', 'TSAa');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cau_hinh`
--

CREATE TABLE `cau_hinh` (
  `config_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `config_value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `cau_hinh`
--

INSERT INTO `cau_hinh` (`config_key`, `config_value`) VALUES
('he_so_bang_cap_1', '1'),
('he_so_bang_cap_13', '1'),
('he_so_bang_cap_16', '1'),
('he_so_bang_cap_2', '1'),
('he_so_bang_cap_3', '1'),
('he_so_hoc_phan', '1'),
('he_so_lop_20_29', '-0.2'),
('he_so_lop_30_39', '-0.1'),
('he_so_lop_40_49', '0'),
('he_so_lop_50_59', '0.1'),
('he_so_lop_60_69', '0.2'),
('he_so_lop_70_79', '0.3'),
('he_so_lop_gte_80', '0.4'),
('he_so_lop_lt_20', '-0.4'),
('tien_mot_tiet', '100000');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cau_hinh_lich_su`
--

CREATE TABLE `cau_hinh_lich_su` (
  `id` int NOT NULL,
  `nam_hoc` varchar(50) NOT NULL,
  `cau_hinh_json` text NOT NULL,
  `nguoi_thay_doi` varchar(255) DEFAULT NULL,
  `thoi_gian_thay_doi` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `cau_hinh_lich_su`
--

INSERT INTO `cau_hinh_lich_su` (`id`, `nam_hoc`, `cau_hinh_json`, `nguoi_thay_doi`, `thoi_gian_thay_doi`) VALUES
(7, '2024-2025', '{\"tien_mot_tiet\": \"100000\", \"he_so_lop_20_29\": \"-0.2\", \"he_so_lop_30_39\": \"-0.1\", \"he_so_lop_40_49\": \"0\", \"he_so_lop_50_59\": \"0.1\", \"he_so_lop_60_69\": \"0.2\", \"he_so_lop_70_79\": \"0.3\", \"he_so_lop_lt_20\": \"-0.4\", \"he_so_bang_cap_1\": \"1\", \"he_so_bang_cap_2\": \"1\", \"he_so_bang_cap_3\": \"1\", \"he_so_lop_gte_80\": \"0.4\", \"he_so_bang_cap_13\": \"1\", \"he_so_bang_cap_16\": \"1\"}', NULL, '2025-06-14 09:25:39'),
(8, '2024-2025', '{\"tien_mot_tiet\": \"100000\", \"he_so_hoc_phan\": \"1\", \"he_so_lop_20_29\": \"-0.2\", \"he_so_lop_30_39\": \"-0.1\", \"he_so_lop_40_49\": \"0\", \"he_so_lop_50_59\": \"0.1\", \"he_so_lop_60_69\": \"0.2\", \"he_so_lop_70_79\": \"0.3\", \"he_so_lop_lt_20\": \"-0.4\", \"he_so_bang_cap_1\": \"1\", \"he_so_bang_cap_2\": \"1\", \"he_so_bang_cap_3\": \"1\", \"he_so_lop_gte_80\": \"0.4\", \"he_so_bang_cap_13\": \"1\", \"he_so_bang_cap_16\": \"1\"}', NULL, '2025-06-14 09:29:51');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `giao_vien`
--

CREATE TABLE `giao_vien` (
  `id` int NOT NULL,
  `ma_gv` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ho_ten` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ngay_sinh` date NOT NULL,
  `dien_thoai` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `khoa_id` int DEFAULT NULL,
  `bang_cap_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `giao_vien`
--

INSERT INTO `giao_vien` (`id`, `ma_gv`, `ho_ten`, `ngay_sinh`, `dien_thoai`, `email`, `khoa_id`, `bang_cap_id`) VALUES
(1, 'GV001', 'Nguyễn Văn A', '1980-05-15', '0901234567', 'nva@example.com', 1, 1),
(2, 'GV002', 'Trần Thị B', '1985-10-20', '0912345678', 'ttb@example.com', 1, 2),
(3, 'GV003', 'Lê Văn C', '1978-02-11', '0987654321', 'lvc@example.com', 2, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `hoc_phan`
--

CREATE TABLE `hoc_phan` (
  `id` int NOT NULL,
  `ma_hp` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ten_hp` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `so_tin_chi` int NOT NULL,
  `he_so` float NOT NULL DEFAULT '1',
  `so_tiet` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `hoc_phan`
--

INSERT INTO `hoc_phan` (`id`, `ma_hp`, `ten_hp`, `so_tin_chi`, `he_so`, `so_tiet`) VALUES
(1, 'IT101', 'Lập trình cơ bản', 3, 1, 45),
(2, 'IT202', 'Cơ sở dữ liệu', 3, 1.2, 45),
(3, 'ECO101', 'Kinh tế vi mô', 2, 2, 30),
(12, 'ECO1012', '123', 10, 3, 123);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `khoa`
--

CREATE TABLE `khoa` (
  `id` int NOT NULL,
  `ten_day_du` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ten_viet_tat` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mo_ta_nhiem_vu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `khoa`
--

INSERT INTO `khoa` (`id`, `ten_day_du`, `ten_viet_tat`, `mo_ta_nhiem_vu`) VALUES
(1, 'Khoa Công nghệ Thông tin', 'CNTT', 'Đào tạo các kỹ sư, cử nhân ngành Công nghệ thông tin, Khoa học máy tính.'),
(2, 'Khoa Kinh tế', 'KT', 'Đào tạo các cử nhân ngành Quản trị kinh doanh, Kế toán, Tài chính.');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ki_hoc`
--

CREATE TABLE `ki_hoc` (
  `id` int NOT NULL,
  `ten_ki` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nam_hoc` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ngay_bat_dau` date NOT NULL,
  `ngay_ket_thuc` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `ki_hoc`
--

INSERT INTO `ki_hoc` (`id`, `ten_ki`, `nam_hoc`, `ngay_bat_dau`, `ngay_ket_thuc`) VALUES
(1, 'Học kì 1', '2024-2025', '2024-09-05', '2025-01-15'),
(2, 'Học kì 2', '2024-2025', '2025-02-10', '2025-06-20'),
(4, 'Học kì 3', '2024-2025', '2025-06-06', '2025-06-21');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `lop_hoc_phan`
--

CREATE TABLE `lop_hoc_phan` (
  `id` int NOT NULL,
  `ma_lop` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ten_lop` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `so_sinh_vien` int NOT NULL,
  `ki_hoc_id` int DEFAULT NULL,
  `hoc_phan_id` int DEFAULT NULL,
  `giao_vien_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `lop_hoc_phan`
--

INSERT INTO `lop_hoc_phan` (`id`, `ma_lop`, `ten_lop`, `so_sinh_vien`, `ki_hoc_id`, `hoc_phan_id`, `giao_vien_id`) VALUES
(1, 'IT101.1', 'Lập trình cơ bản - Lớp 1', 60, 1, 1, 3),
(2, 'IT202.1', 'Cơ sở dữ liệu - Lớp 1', 55, 1, 2, 2),
(3, 'IT101.2', 'Lập trình cơ bản - Lớp 2', 62, 1, 1, 2);

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `bang_cap`
--
ALTER TABLE `bang_cap`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `cau_hinh`
--
ALTER TABLE `cau_hinh`
  ADD PRIMARY KEY (`config_key`);

--
-- Chỉ mục cho bảng `cau_hinh_lich_su`
--
ALTER TABLE `cau_hinh_lich_su`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `giao_vien`
--
ALTER TABLE `giao_vien`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_gv` (`ma_gv`),
  ADD KEY `khoa_id` (`khoa_id`),
  ADD KEY `bang_cap_id` (`bang_cap_id`);

--
-- Chỉ mục cho bảng `hoc_phan`
--
ALTER TABLE `hoc_phan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_hp` (`ma_hp`);

--
-- Chỉ mục cho bảng `khoa`
--
ALTER TABLE `khoa`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `ki_hoc`
--
ALTER TABLE `ki_hoc`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `lop_hoc_phan`
--
ALTER TABLE `lop_hoc_phan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_lop` (`ma_lop`),
  ADD KEY `ki_hoc_id` (`ki_hoc_id`),
  ADD KEY `hoc_phan_id` (`hoc_phan_id`),
  ADD KEY `giao_vien_id` (`giao_vien_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `bang_cap`
--
ALTER TABLE `bang_cap`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT cho bảng `cau_hinh_lich_su`
--
ALTER TABLE `cau_hinh_lich_su`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `giao_vien`
--
ALTER TABLE `giao_vien`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT cho bảng `hoc_phan`
--
ALTER TABLE `hoc_phan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT cho bảng `khoa`
--
ALTER TABLE `khoa`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `ki_hoc`
--
ALTER TABLE `ki_hoc`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `lop_hoc_phan`
--
ALTER TABLE `lop_hoc_phan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `giao_vien`
--
ALTER TABLE `giao_vien`
  ADD CONSTRAINT `fk_gv_bangcap` FOREIGN KEY (`bang_cap_id`) REFERENCES `bang_cap` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_gv_khoa` FOREIGN KEY (`khoa_id`) REFERENCES `khoa` (`id`) ON DELETE SET NULL;

--
-- Các ràng buộc cho bảng `lop_hoc_phan`
--
ALTER TABLE `lop_hoc_phan`
  ADD CONSTRAINT `fk_lhp_gv` FOREIGN KEY (`giao_vien_id`) REFERENCES `giao_vien` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_lhp_hp` FOREIGN KEY (`hoc_phan_id`) REFERENCES `hoc_phan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_lhp_kh` FOREIGN KEY (`ki_hoc_id`) REFERENCES `ki_hoc` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
