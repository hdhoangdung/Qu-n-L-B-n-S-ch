CREATE DATABASE IF NOT EXISTS `quan_ly_ban_sach`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `quan_ly_ban_sach`;

CREATE TABLE IF NOT EXISTS `THE_LOAI` (
  `MaTheLoai` INT NOT NULL AUTO_INCREMENT,
  `TenTheLoai` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`MaTheLoai`),
  UNIQUE KEY `uq_the_loai_ten` (`TenTheLoai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `TAC_GIA` (
  `MaTacGia` INT NOT NULL AUTO_INCREMENT,
  `TenTacGia` VARCHAR(150) NOT NULL,
  PRIMARY KEY (`MaTacGia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `SACH` (
  `MaSach` INT NOT NULL AUTO_INCREMENT,
  `TenSach` VARCHAR(200) NOT NULL,
  `ISBN` VARCHAR(20) NULL,
  `GiaNhap` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `GiaBan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `SoLuongTon` INT NOT NULL DEFAULT 0,
  `MoTa` TEXT NULL,
  `HinhAnh` VARCHAR(255) NULL,
  `TrangThai` VARCHAR(30) NOT NULL DEFAULT 'DangKinhDoanh',
  `MaTheLoai` INT NOT NULL,
  PRIMARY KEY (`MaSach`),
  UNIQUE KEY `uq_sach_isbn` (`ISBN`),
  KEY `idx_sach_the_loai` (`MaTheLoai`),
  KEY `idx_sach_trang_thai` (`TrangThai`),
  CONSTRAINT `fk_sach_the_loai` FOREIGN KEY (`MaTheLoai`) REFERENCES `THE_LOAI` (`MaTheLoai`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_sach_gia_nhap` CHECK (`GiaNhap` >= 0),
  CONSTRAINT `chk_sach_gia_ban` CHECK (`GiaBan` >= 0),
  CONSTRAINT `chk_sach_ton` CHECK (`SoLuongTon` >= 0),
  CONSTRAINT `chk_sach_trang_thai` CHECK (`TrangThai` IN ('DangKinhDoanh', 'NgungKinhDoanh'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `SACH_TAC_GIA` (
  `MaSach` INT NOT NULL,
  `MaTacGia` INT NOT NULL,
  PRIMARY KEY (`MaSach`, `MaTacGia`),
  KEY `idx_stg_tac_gia` (`MaTacGia`),
  CONSTRAINT `fk_stg_sach` FOREIGN KEY (`MaSach`) REFERENCES `SACH` (`MaSach`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_stg_tac_gia` FOREIGN KEY (`MaTacGia`) REFERENCES `TAC_GIA` (`MaTacGia`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `KHACH_HANG` (
  `MaKH` INT NOT NULL AUTO_INCREMENT,
  `HoTen` VARCHAR(150) NOT NULL,
  `SoDienThoai` VARCHAR(20) NOT NULL,
  `TenDangNhap` VARCHAR(50) NOT NULL,
  `MatKhau` VARCHAR(255) NOT NULL,
  `TrangThai` VARCHAR(20) NOT NULL DEFAULT 'HoatDong',
  PRIMARY KEY (`MaKH`),
  UNIQUE KEY `uq_kh_ten_dang_nhap` (`TenDangNhap`),
  CONSTRAINT `chk_kh_trang_thai` CHECK (`TrangThai` IN ('HoatDong', 'DaKhoa'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `NHAN_VIEN` (
  `MaNV` INT NOT NULL AUTO_INCREMENT,
  `HoTen` VARCHAR(150) NOT NULL,
  `SoDienThoai` VARCHAR(20) NOT NULL,
  `TenDangNhap` VARCHAR(50) NOT NULL,
  `MatKhau` VARCHAR(255) NOT NULL,
  `ChucVu` VARCHAR(30) NOT NULL DEFAULT 'NhanVien',
  `TrangThai` VARCHAR(20) NOT NULL DEFAULT 'HoatDong',
  PRIMARY KEY (`MaNV`),
  UNIQUE KEY `uq_nv_ten_dang_nhap` (`TenDangNhap`),
  CONSTRAINT `chk_nv_chuc_vu` CHECK (`ChucVu` IN ('QuanTriVien', 'NhanVien')),
  CONSTRAINT `chk_nv_trang_thai` CHECK (`TrangThai` IN ('HoatDong', 'DaKhoa'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `NHA_CUNG_CAP` (
  `MaNCC` INT NOT NULL AUTO_INCREMENT,
  `TenNCC` VARCHAR(150) NOT NULL,
  `SoDienThoai` VARCHAR(20) NULL,
  `DiaChi` VARCHAR(255) NULL,
  PRIMARY KEY (`MaNCC`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `PHIEU_NHAP` (
  `MaPhieuNhap` INT NOT NULL AUTO_INCREMENT,
  `MaNCC` INT NOT NULL,
  `MaNV` INT NOT NULL,
  `NgayNhap` DATETIME NOT NULL,
  `TongTien` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`MaPhieuNhap`),
  KEY `idx_pn_ncc` (`MaNCC`),
  KEY `idx_pn_nv` (`MaNV`),
  CONSTRAINT `fk_pn_ncc` FOREIGN KEY (`MaNCC`) REFERENCES `NHA_CUNG_CAP` (`MaNCC`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pn_nv` FOREIGN KEY (`MaNV`) REFERENCES `NHAN_VIEN` (`MaNV`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_pn_tong_tien` CHECK (`TongTien` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `CHI_TIET_PHIEU_NHAP` (
  `MaPhieuNhap` INT NOT NULL,
  `MaSach` INT NOT NULL,
  `SoLuong` INT NOT NULL,
  `DonGiaNhap` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`MaPhieuNhap`, `MaSach`),
  KEY `idx_ctpn_sach` (`MaSach`),
  CONSTRAINT `fk_ctpn_pn` FOREIGN KEY (`MaPhieuNhap`) REFERENCES `PHIEU_NHAP` (`MaPhieuNhap`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctpn_sach` FOREIGN KEY (`MaSach`) REFERENCES `SACH` (`MaSach`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_ctpn_so_luong` CHECK (`SoLuong` > 0),
  CONSTRAINT `chk_ctpn_don_gia` CHECK (`DonGiaNhap` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `DON_HANG` (
  `MaDonHang` INT NOT NULL AUTO_INCREMENT,
  `MaKH` INT NULL,
  `MaNV` INT NULL,
  `NgayDat` DATETIME NOT NULL,
  `HinhThucMua` VARCHAR(20) NOT NULL,
  `TongTien` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `PhuongThucThanhToan` VARCHAR(30) NOT NULL,
  `TrangThaiThanhToan` VARCHAR(30) NOT NULL DEFAULT 'ChuaThanhToan',
  `TrangThaiDonHang` VARCHAR(30) NOT NULL,
  `TenNguoiNhan` VARCHAR(150) NULL,
  `SDTNguoiNhan` VARCHAR(20) NULL,
  `DiaChiGiaoHang` VARCHAR(255) NULL,
  `PhiVanChuyen` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `DaTruKho` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`MaDonHang`),
  KEY `idx_dh_kh` (`MaKH`),
  KEY `idx_dh_nv` (`MaNV`),
  KEY `idx_dh_trang_thai` (`TrangThaiDonHang`),
  KEY `idx_dh_ngay_dat` (`NgayDat`),
  CONSTRAINT `fk_dh_kh` FOREIGN KEY (`MaKH`) REFERENCES `KHACH_HANG` (`MaKH`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_dh_nv` FOREIGN KEY (`MaNV`) REFERENCES `NHAN_VIEN` (`MaNV`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_dh_hinh_thuc` CHECK (`HinhThucMua` IN ('TrucTiep', 'Online')),
  CONSTRAINT `chk_dh_tong_tien` CHECK (`TongTien` >= 0),
  CONSTRAINT `chk_dh_pttt` CHECK (`PhuongThucThanhToan` IN ('TienMat', 'ChuyenKhoan')),
  CONSTRAINT `chk_dh_tttt` CHECK (`TrangThaiThanhToan` IN ('ChuaThanhToan', 'DaThanhToan')),
  CONSTRAINT `chk_dh_ttdh` CHECK (`TrangThaiDonHang` IN ('ChoXacNhan', 'DangGiao', 'HoanThanh', 'DaHuy')),
  CONSTRAINT `chk_dh_phi_ship` CHECK (`PhiVanChuyen` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `CHI_TIET_DON_HANG` (
  `MaDonHang` INT NOT NULL,
  `MaSach` INT NOT NULL,
  `SoLuong` INT NOT NULL,
  `DonGia` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`MaDonHang`, `MaSach`),
  KEY `idx_ctdh_sach` (`MaSach`),
  CONSTRAINT `fk_ctdh_dh` FOREIGN KEY (`MaDonHang`) REFERENCES `DON_HANG` (`MaDonHang`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctdh_sach` FOREIGN KEY (`MaSach`) REFERENCES `SACH` (`MaSach`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_ctdh_so_luong` CHECK (`SoLuong` > 0),
  CONSTRAINT `chk_ctdh_don_gia` CHECK (`DonGia` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `GIO_HANG` (
  `MaGioHang` INT NOT NULL AUTO_INCREMENT,
  `MaKH` INT NOT NULL,
  PRIMARY KEY (`MaGioHang`),
  UNIQUE KEY `uq_gh_kh` (`MaKH`),
  CONSTRAINT `fk_gh_kh` FOREIGN KEY (`MaKH`) REFERENCES `KHACH_HANG` (`MaKH`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `CHI_TIET_GIO_HANG` (
  `MaGioHang` INT NOT NULL,
  `MaSach` INT NOT NULL,
  `SoLuong` INT NOT NULL,
  PRIMARY KEY (`MaGioHang`, `MaSach`),
  KEY `idx_ctgh_sach` (`MaSach`),
  CONSTRAINT `fk_ctgh_gh` FOREIGN KEY (`MaGioHang`) REFERENCES `GIO_HANG` (`MaGioHang`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctgh_sach` FOREIGN KEY (`MaSach`) REFERENCES `SACH` (`MaSach`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_ctgh_so_luong` CHECK (`SoLuong` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `DANH_GIA` (
  `MaDanhGia` INT NOT NULL AUTO_INCREMENT,
  `MaKH` INT NOT NULL,
  `MaSach` INT NOT NULL,
  `SoSao` INT NOT NULL,
  `BinhLuan` TEXT NULL,
  `NgayDanhGia` DATETIME NOT NULL,
  PRIMARY KEY (`MaDanhGia`),
  UNIQUE KEY `uq_dg_kh_sach` (`MaKH`, `MaSach`),
  KEY `idx_dg_sach` (`MaSach`),
  CONSTRAINT `fk_dg_kh` FOREIGN KEY (`MaKH`) REFERENCES `KHACH_HANG` (`MaKH`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_dg_sach` FOREIGN KEY (`MaSach`) REFERENCES `SACH` (`MaSach`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_dg_sao` CHECK (`SoSao` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
