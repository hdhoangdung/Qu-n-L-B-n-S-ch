# Phần Mềm Quản Lý Bán Sách (Trực tiếp & Online)

Triển khai theo đặc tả [ERD_Quan_Ly_Ban_Sach.md](./ERD_Quan_Ly_Ban_Sach.md) với **PHP thuần + MySQL + HTML/CSS/JS + XAMPP**.

## 1. Cài đặt nhanh trên XAMPP

1. Copy thư mục dự án vào `C:\xampp\htdocs\quan-ly-ban-sach` (hoặc cấu hình VirtualHost trỏ về thư mục dự án).
2. Mở **XAMPP Control Panel**, bật **Apache** và **MySQL**.
3. Mở **phpMyAdmin** (`http://localhost/phpmyadmin`) và chạy lần lượt:
   - `database/schema.sql` (tạo CSDL `quan_ly_ban_sach` và 14 bảng)
   - `database/seed.sql` (tạo dữ liệu mẫu và tài khoản thử nghiệm)
   - `database/catalog_sample_books.sql` (thêm 13 sách mẫu có ảnh bìa)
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

## 4. Chuẩn bị triển khai Vercel

Ứng dụng dùng PHP + MySQL. `Dockerfile.vercel` và `Caddyfile` đóng gói PHP 8.4 với PDO MySQL; Vercel cần chạy dự án bằng Container runtime.

Trong Vercel, đặt các biến môi trường `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` và `DB_PASS` cho một MySQL có thể truy cập từ bên ngoài. Import `database/schema.sql` và `database/catalog_sample_books.sql` vào cơ sở dữ liệu đó. Chỉ dùng `database/seed.sql` ở môi trường thử nghiệm vì tệp này tạo tài khoản mẫu với mật khẩu mặc định.

Trước khi mở ứng dụng cho khách thật, cần chuyển phiên đăng nhập sang kho phiên dùng chung và ảnh bìa tải lên sang object storage. Bộ nhớ của container Vercel không được chia sẻ giữa các bản chạy và không lưu bền sau khi container dừng; phiên PHP và tệp tải lên hiện vẫn dùng bộ nhớ cục bộ.
