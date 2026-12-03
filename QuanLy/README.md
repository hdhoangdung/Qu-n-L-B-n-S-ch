# Phần Mềm Quản Lý Bán Sách (Trực tiếp & Online)

Triển khai theo đặc tả [ERD_Quan_Ly_Ban_Sach.md](./ERD_Quan_Ly_Ban_Sach.md) với **PHP thuần + MySQL + HTML/CSS/JS + XAMPP**.

## 1. Cài đặt nhanh trên XAMPP

1. Copy thư mục dự án vào `C:\xampp\htdocs\quan-ly-ban-sach` (hoặc cấu hình VirtualHost trỏ về thư mục dự án).
2. Mở **XAMPP Control Panel**, bật **Apache** và **MySQL**.
3. Mở **phpMyAdmin** (`http://localhost/phpmyadmin`) và chạy lần lượt:
   - `database/schema.sql` (tạo CSDL `quan_ly_ban_sach` và 14 bảng)
   - `database/seed.sql` (tạo dữ liệu mẫu và tài khoản thử nghiệm)
4. Nếu MySQL có mật khẩu khác rỗng, thiết lập biến môi trường `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` hoặc chỉnh trực tiếp trong `config/database.php`.
5. Truy cập:
   - **Website khách hàng:** `http://localhost/quan-ly-ban-sach/`
   - **Trang quản trị:** `http://localhost/quan-ly-ban-sach/admin/login.php`

## 2. Tài khoản mẫu (mật khẩu mặc định: `123456`)

- **Quản trị viên (`QuanTriVien`):** `admin`
- **Nhân viên (`NhanVien`):** `nhanvien1`
- **Khách hàng (`KHACH_HANG`):** `khach1`, `khach2`

## 3. Kiểm thử tự động

Chạy bộ test nghiệp vụ bằng PHP CLI:

```powershell
C:\xampp\php\php.exe tests\run_tests.php
```
