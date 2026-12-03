USE `quan_ly_ban_sach`;

-- Thể loại mẫu
INSERT INTO `THE_LOAI` (`MaTheLoai`, `TenTheLoai`) VALUES
(1, 'Văn học'),
(2, 'Kỹ năng sống'),
(3, 'Kinh tế'),
(4, 'Thiếu nhi'),
(5, 'Công nghệ thông tin');

-- Tác giả mẫu
INSERT INTO `TAC_GIA` (`MaTacGia`, `TenTacGia`) VALUES
(1, 'Nguyễn Nhật Ánh'),
(2, 'Dale Carnegie'),
(3, 'Nguyễn Du'),
(4, 'Robert C. Martin'),
(5, 'Yuval Noah Harari'),
(6, 'Rosie Nguyễn');

-- Sách mẫu
INSERT INTO `SACH` (`MaSach`, `TenSach`, `ISBN`, `GiaNhap`, `GiaBan`, `SoLuongTon`, `MoTa`, `HinhAnh`, `TrangThai`, `MaTheLoai`) VALUES
(1, 'Mắt Biếc', '9786042100011', 65000.00, 110000.00, 25, 'Tác phẩm nổi tiếng của nhà văn Nguyễn Nhật Ánh về tuổi thơ và tình cảm trong sáng nơi làng Đo Đo.', NULL, 'DangKinhDoanh', 1),
(2, 'Cho Tôi Xin Một Vé Đi Tuổi Thơ', '9786042100028', 52000.00, 88000.00, 18, 'Những mẩu chuyện hồn nhiên đưa người đọc trở về ký ức tuổi thơ tươi đẹp.', NULL, 'DangKinhDoanh', 1),
(3, 'Đắc Nhân Tâm', '9786042100035', 58000.00, 96000.00, 30, 'Nghệ thuật thu phục lòng người và giao tiếp hiệu quả trong cuộc sống và công việc.', NULL, 'DangKinhDoanh', 2),
(4, 'Tuổi Trẻ Đáng Giá Bao Nhiêu', '9786042100042', 55000.00, 90000.00, 15, 'Cuốn sách truyền cảm hứng học tập, trải nghiệm và định hướng cho người trẻ Việt Nam.', NULL, 'DangKinhDoanh', 2),
(5, 'Sapiens: Lược Sử Loài Người', '9786042100059', 135000.00, 210000.00, 12, 'Hành trình tiến hóa và phát triển văn minh của loài người từ thời kỳ đồ đá đến hiện đại.', NULL, 'DangKinhDoanh', 3),
(6, 'Clean Code - Mã Sạch', '9786042100066', 180000.00, 295000.00, 10, 'Cẩm nang thực hành viết mã nguồn sạch, dễ bảo trì và thiết kế phần mềm chuyên nghiệp.', NULL, 'DangKinhDoanh', 5),
(7, 'Truyện Kiều', '9786042100073', 45000.00, 75000.00, 20, 'Kiệt tác thơ Nôm lục bát bất hủ của đại thi hào Nguyễn Du.', NULL, 'DangKinhDoanh', 1),
(8, 'Dế Mèn Phiêu Lưu Ký (Bản cũ)', '9786042100080', 30000.00, 50000.00, 0, 'Ấn bản cũ đã ngừng kinh doanh.', NULL, 'NgungKinhDoanh', 4);

-- Liên kết sách - tác giả
INSERT INTO `SACH_TAC_GIA` (`MaSach`, `MaTacGia`) VALUES
(1, 1),
(2, 1),
(3, 2),
(4, 6),
(5, 5),
(6, 4),
(7, 3),
(8, 1);

-- Nhà cung cấp mẫu
INSERT INTO `NHA_CUNG_CAP` (`MaNCC`, `TenNCC`, `SoDienThoai`, `DiaChi`) VALUES
(1, 'NXB Trẻ', '02839316289', '161B Lý Chính Thắng, Quận 3, TP.HCM'),
(2, 'NXB Kim Đồng', '02439434730', '55 Quang Trung, Hai Bà Trưng, Hà Nội'),
(3, 'Công ty Phát hành Sách Phương Nam', '02838229050', '940 Đường 3/2, Quận 11, TP.HCM');

-- Nhân viên & Quản trị viên (mật khẩu mặc định: 123456)
INSERT INTO `NHAN_VIEN` (`MaNV`, `HoTen`, `SoDienThoai`, `TenDangNhap`, `MatKhau`, `ChucVu`, `TrangThai`) VALUES
(1, 'Nguyễn Quản Trị', '0901000001', 'admin', '$2y$12$JkWu1LoE3FvuylTxXS/O2.8vzAj.pijqcMMaZu8DFAy.y/cJulxXG', 'QuanTriVien', 'HoatDong'),
(2, 'Trần Nhân Viên', '0901000002', 'nhanvien1', '$2y$12$JkWu1LoE3FvuylTxXS/O2.8vzAj.pijqcMMaZu8DFAy.y/cJulxXG', 'NhanVien', 'HoatDong');

-- Khách hàng mẫu (mật khẩu mặc định: 123456)
INSERT INTO `KHACH_HANG` (`MaKH`, `HoTen`, `SoDienThoai`, `TenDangNhap`, `MatKhau`, `TrangThai`) VALUES
(1, 'Lê Minh Anh', '0912345678', 'khach1', '$2y$12$JkWu1LoE3FvuylTxXS/O2.8vzAj.pijqcMMaZu8DFAy.y/cJulxXG', 'HoatDong'),
(2, 'Phạm Hoàng Nam', '0987654321', 'khach2', '$2y$12$JkWu1LoE3FvuylTxXS/O2.8vzAj.pijqcMMaZu8DFAy.y/cJulxXG', 'HoatDong');

INSERT INTO `GIO_HANG` (`MaGioHang`, `MaKH`) VALUES
(1, 1),
(2, 2);
