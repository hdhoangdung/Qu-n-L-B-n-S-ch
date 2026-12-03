# TÀI LIỆU ERD – PHẦN MỀM QUẢN LÝ BÁN SÁCH
## Hiệu sách bán trực tiếp kết hợp bán hàng online

- **Phiên bản:** 1.1
- **Phạm vi:** Đồ án cơ bản, một hiệu sách, một kho hàng, một website bán sách.
- **Công nghệ triển khai:** PHP thuần + MySQL + HTML/CSS/JS + XAMPP.
- **Mục đích tài liệu:** Đọc tài liệu này có thể hiểu hệ thống cần quản lý những gì, gồm những bảng nào, các bảng liên kết ra sao và từng nghiệp vụ phải xử lý như thế nào.

---

# 1. Mô tả bài toán

Hiệu sách kinh doanh sách theo hai hình thức:

1. **Bán trực tiếp:** Khách đến cửa hàng, nhân viên lập đơn hàng và thanh toán tại quầy.
2. **Bán online:** Khách đăng ký tài khoản trên website, tìm kiếm sách, thêm sách vào giỏ hàng và đặt hàng. Nhân viên tiếp nhận, xác nhận và xử lý đơn.

Cả hai hình thức bán hàng dùng chung danh mục sách và số lượng tồn kho. Hiệu sách nhập sách từ nhà cung cấp, quản lý tác giả, thể loại, khách hàng, nhân viên, đơn hàng và đánh giá sách.

Phần mềm có hai khu vực:

- **Website khách hàng:** Xem/tìm kiếm sách, đăng ký/đăng nhập, quản lý giỏ hàng, đặt hàng, xem đơn hàng và đánh giá sách đã mua.
- **Trang quản trị:** Quản lý sách, tác giả, thể loại, khách hàng, nhân viên, nhà cung cấp, nhập sách, đơn hàng và báo cáo.

## 1.1. Mục tiêu

- Quản lý tập trung thông tin sách và tồn kho.
- Hỗ trợ bán sách tại cửa hàng và qua website.
- Theo dõi quá trình nhập sách và bán sách.
- Quản lý thông tin khách hàng, nhân viên và nhà cung cấp.
- Hạn chế sai lệch số lượng tồn kho.
- Thống kê doanh thu, số lượng bán, sách bán chạy, tồn kho và lợi nhuận ước tính.

## 1.2. Phạm vi không thực hiện

Để giữ đồ án đơn giản, hệ thống **không** triển khai:

- Nhiều chi nhánh hoặc nhiều kho.
- Chuyển sách giữa các kho.
- Tích hợp API vận chuyển.
- Tích hợp cổng thanh toán hoặc ví điện tử.
- Mã giảm giá, chương trình khuyến mãi.
- Quản lý nhiều phiên bản/ấn bản của một tác phẩm.
- Quản lý trả hàng/đổi hàng sau khi đơn đã hoàn thành.
- Theo dõi lịch sử thay đổi giá hoặc lịch sử thao tác chi tiết.
- Quản lý ca làm, chấm công hoặc tính lương.

---

# 2. Quy ước thiết kế

## 2.1. Ký hiệu

| Ký hiệu | Ý nghĩa |
|---|---|
| PK | Khóa chính – định danh duy nhất một bản ghi |
| FK | Khóa ngoại – liên kết đến bảng khác |
| UQ | UNIQUE – giá trị không được trùng |
| NN | NOT NULL – bắt buộc có dữ liệu |
| NULL | Có thể để trống |

## 2.2. Quy ước dữ liệu

- Các mã như `MaSach`, `MaKH`, `MaNV` dùng kiểu số nguyên tự tăng (`INT`, `AUTO_INCREMENT` hoặc tương đương).
- Tên, địa chỉ, số điện thoại, ISBN, trạng thái dùng `VARCHAR` với độ dài phù hợp.
- Giá tiền dùng `DECIMAL(12,2)`, không dùng `FLOAT` hoặc `DOUBLE` để tránh sai số tiền tệ.
- Số lượng dùng `INT` và phải lớn hơn 0 khi phát sinh giao dịch.
- Ngày giờ giao dịch dùng `DATETIME` hoặc kiểu tương đương.
- Mật khẩu chỉ lưu chuỗi băm an toàn (password hash), tuyệt đối không lưu mật khẩu dạng văn bản thuần.
- Các trường trạng thái và hình thức có thể dùng `VARCHAR` kết hợp kiểm tra giá trị hợp lệ ở chương trình; không cần tạo bảng danh mục riêng cho đồ án này.
- Tên bảng và cột trong tài liệu dùng tiếng Việt không dấu, viết kiểu PascalCase cho cột. Khi lập trình có thể thống nhất chuyển sang snake_case nếu muốn.

## 2.3. Nguyên tắc chung

- Mỗi bảng có khóa chính.
- Bảng chi tiết dùng khóa chính ghép từ mã chứng từ và mã sách.
- Không xóa cứng sách, khách hàng hoặc nhân viên đã có lịch sử giao dịch.
- Không xóa đơn hàng, phiếu nhập hoặc chi tiết giao dịch đã hoàn tất.
- Các thao tác cập nhật chứng từ và tồn kho phải thực hiện trong một transaction để tránh dữ liệu bị cập nhật dở dang.
- Không lưu dữ liệu có thể tính lại nếu không cần thiết, nhưng vẫn lưu `TongTien` trên đơn hàng/phiếu nhập để chốt giá trị tại thời điểm giao dịch.

---

# 3. Danh sách thực thể

Thiết kế gồm **14 bảng**:

| STT | Bảng | Nhiệm vụ |
|---:|---|---|
| 1 | `THE_LOAI` | Lưu danh sách thể loại sách |
| 2 | `TAC_GIA` | Lưu danh sách tác giả |
| 3 | `SACH` | Lưu thông tin sách và số lượng tồn |
| 4 | `SACH_TAC_GIA` | Liên kết sách với tác giả theo quan hệ nhiều-nhiều |
| 5 | `KHACH_HANG` | Lưu thông tin và tài khoản khách hàng |
| 6 | `NHAN_VIEN` | Lưu thông tin, tài khoản và chức vụ nhân viên |
| 7 | `NHA_CUNG_CAP` | Lưu nhà cung cấp sách |
| 8 | `PHIEU_NHAP` | Lưu thông tin mỗi lần nhập sách |
| 9 | `CHI_TIET_PHIEU_NHAP` | Lưu các sách và số lượng trong phiếu nhập |
| 10 | `DON_HANG` | Lưu đơn bán trực tiếp và đơn online |
| 11 | `CHI_TIET_DON_HANG` | Lưu sách, số lượng và đơn giá trong đơn |
| 12 | `GIO_HANG` | Lưu giỏ hàng của khách |
| 13 | `CHI_TIET_GIO_HANG` | Lưu sách và số lượng trong giỏ |
| 14 | `DANH_GIA` | Lưu đánh giá của khách hàng về sách |

**Không tạo bảng KHO riêng:** Vì hệ thống chỉ có một kho, số lượng tồn được lưu trực tiếp ở `SACH.SoLuongTon`.

**Không tạo bảng TAI_KHOAN riêng:** Thông tin đăng nhập được lưu trong `KHACH_HANG` và `NHAN_VIEN`, theo lựa chọn đơn giản đã thống nhất.

---

# 4. Thiết kế chi tiết từng bảng

## 4.1. `THE_LOAI` – Thể loại sách

**Mục đích:** Quản lý danh sách thể loại. Mỗi cuốn sách thuộc đúng một thể loại.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaTheLoai` | INT | PK, NN, tự tăng | Mã thể loại |
| `TenTheLoai` | VARCHAR(100) | NN, UQ | Tên thể loại |

**Ví dụ:** Văn học, Kỹ năng sống, Kinh tế, Thiếu nhi.

**Chức năng:** Thêm, sửa, xem và tìm thể loại. Không xóa thể loại nếu vẫn còn sách đang tham chiếu; có thể chuyển sách sang thể loại khác trước.

## 4.2. `TAC_GIA` – Tác giả

**Mục đích:** Lưu thông tin tác giả. Một tác giả có thể viết nhiều sách.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaTacGia` | INT | PK, NN, tự tăng | Mã tác giả |
| `TenTacGia` | VARCHAR(150) | NN | Tên tác giả |

**Chức năng:** Thêm, sửa, xem và tìm tác giả. Không xóa tác giả nếu còn liên kết với sách; cần gỡ liên kết hoặc xử lý sách trước.

## 4.3. `SACH` – Sách

**Mục đích:** Lưu thông tin từng đầu sách, giá hiện tại và số lượng tồn của kho duy nhất.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaSach` | INT | PK, NN, tự tăng | Mã sách |
| `TenSach` | VARCHAR(200) | NN | Tên sách |
| `ISBN` | VARCHAR(20) | NULL, UQ | Mã ISBN; có thể trống nếu sách không có ISBN |
| `GiaNhap` | DECIMAL(12,2) | NN, >= 0 | Giá nhập hiện tại/giá nhập tham chiếu |
| `GiaBan` | DECIMAL(12,2) | NN, >= 0 | Giá bán hiện tại |
| `SoLuongTon` | INT | NN, mặc định 0, >= 0 | Số lượng hiện có |
| `MoTa` | TEXT | NULL | Mô tả sách |
| `HinhAnh` | VARCHAR(255) | NULL | Đường dẫn/tên tệp ảnh |
| `TrangThai` | VARCHAR(30) | NN | `DangKinhDoanh` hoặc `NgungKinhDoanh` |
| `MaTheLoai` | INT | FK, NN | Thể loại của sách |

**Quy tắc:**

- Mỗi sách thuộc một thể loại.
- Một sách có thể có nhiều tác giả thông qua `SACH_TAC_GIA`.
- `SoLuongTon` không được âm.
- Sách ngừng kinh doanh không hiển thị để khách mua và không được thêm vào giỏ hàng.
- Sách đã xuất hiện trong giao dịch không được xóa cứng.
- `GiaNhap` là giá nhập hiện tại dùng cho báo cáo lợi nhuận ước tính; không phải giá vốn lịch sử chính xác.
- `GiaBan` thay đổi trong tương lai không được làm thay đổi `DonGia` của các đơn hàng cũ.

**Chức năng:** Thêm, sửa, xem, tìm kiếm, ngừng kinh doanh/khôi phục sách. Tìm kiếm theo tên sách, tác giả hoặc thể loại.

## 4.4. `SACH_TAC_GIA` – Liên kết sách và tác giả

**Mục đích:** Giải quyết quan hệ nhiều-nhiều: một sách có thể có nhiều tác giả, một tác giả có thể viết nhiều sách.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaSach` | INT | PK ghép, FK → `SACH.MaSach` | Sách |
| `MaTacGia` | INT | PK ghép, FK → `TAC_GIA.MaTacGia` | Tác giả |

**Khóa chính:** (`MaSach`, `MaTacGia`).

**Chức năng:** Khi tạo/sửa sách, chọn một hoặc nhiều tác giả. Không cho phép thêm trùng một tác giả cho cùng một sách.

## 4.5. `KHACH_HANG` – Khách hàng

**Mục đích:** Lưu thông tin khách và tài khoản đăng nhập website.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaKH` | INT | PK, NN, tự tăng | Mã khách hàng |
| `HoTen` | VARCHAR(150) | NN | Họ tên |
| `SoDienThoai` | VARCHAR(20) | NN | Số điện thoại |
| `TenDangNhap` | VARCHAR(50) | NN, UQ | Tên đăng nhập |
| `MatKhau` | VARCHAR(255) | NN | Chuỗi băm mật khẩu |
| `TrangThai` | VARCHAR(20) | NN | `HoatDong` hoặc `DaKhoa` |

**Quy tắc:**

- Khách online phải có tài khoản.
- Tên đăng nhập không được trùng.
- Tài khoản bị khóa không thể đăng nhập, đặt hàng hoặc đánh giá.
- Đơn bán trực tiếp cho khách vãng lai có thể không gắn khách hàng (`DON_HANG.MaKH = NULL`).
- Không xóa khách hàng đã có đơn hàng/đánh giá; dùng trạng thái khóa nếu cần.

**Chức năng:** Đăng ký, đăng nhập, xem/sửa thông tin cơ bản, khóa/mở khóa bởi quản trị viên.

## 4.6. `NHAN_VIEN` – Nhân viên

**Mục đích:** Lưu nhân viên, tài khoản quản trị và tài khoản nhân viên.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaNV` | INT | PK, NN, tự tăng | Mã nhân viên |
| `HoTen` | VARCHAR(150) | NN | Họ tên |
| `SoDienThoai` | VARCHAR(20) | NN | Số điện thoại |
| `TenDangNhap` | VARCHAR(50) | NN, UQ | Tên đăng nhập |
| `MatKhau` | VARCHAR(255) | NN | Chuỗi băm mật khẩu |
| `ChucVu` | VARCHAR(30) | NN | `QuanTriVien` hoặc `NhanVien` |
| `TrangThai` | VARCHAR(20) | NN | `HoatDong` hoặc `DaKhoa` |

**Quy tắc:**

- `QuanTriVien` có toàn quyền quản trị (bao gồm quản lý nhân viên, khóa/mở khóa khách hàng và xem báo cáo thống kê).
- `NhanVien` được xử lý nghiệp vụ bán hàng trực tiếp, xử lý đơn online (xác nhận, giao hàng, hủy đơn `ChoXacNhan`/`DangGiao`), nhập sách và quản lý danh mục (sách, thể loại, tác giả, nhà cung cấp); **không** được quản lý tài khoản nhân viên, **không** được khóa/mở khóa khách hàng và **không** được xem báo cáo.
- Tài khoản bị khóa không thể đăng nhập.
- Mỗi phiếu nhập và đơn bán trực tiếp phải gắn với một nhân viên phụ trách; đơn online được gán nhân viên khi tiếp nhận/xác nhận hoặc xử lý hủy.
- Không xóa nhân viên đã lập giao dịch; khóa tài khoản khi nhân viên nghỉ.

## 4.7. `NHA_CUNG_CAP` – Nhà cung cấp

**Mục đích:** Lưu thông tin đơn vị cung cấp sách.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaNCC` | INT | PK, NN, tự tăng | Mã nhà cung cấp |
| `TenNCC` | VARCHAR(150) | NN | Tên nhà cung cấp |
| `SoDienThoai` | VARCHAR(20) | NULL | Số điện thoại |
| `DiaChi` | VARCHAR(255) | NULL | Địa chỉ |

**Chức năng:** Thêm, sửa, xem, tìm kiếm nhà cung cấp. Không xóa nhà cung cấp đã có phiếu nhập.

## 4.8. `PHIEU_NHAP` – Phiếu nhập sách

**Mục đích:** Ghi nhận một lần nhập sách từ một nhà cung cấp do một nhân viên thực hiện.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaPhieuNhap` | INT | PK, NN, tự tăng | Mã phiếu nhập |
| `MaNCC` | INT | FK, NN | Nhà cung cấp |
| `MaNV` | INT | FK, NN | Nhân viên lập phiếu |
| `NgayNhap` | DATETIME | NN | Thời điểm nhập |
| `TongTien` | DECIMAL(12,2) | NN, >= 0 | Tổng tiền nhập |

## 4.9. `CHI_TIET_PHIEU_NHAP` – Chi tiết phiếu nhập

**Mục đích:** Mỗi phiếu nhập có một hoặc nhiều dòng sách được nhập.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaPhieuNhap` | INT | PK ghép, FK → `PHIEU_NHAP.MaPhieuNhap` | Phiếu nhập |
| `MaSach` | INT | PK ghép, FK → `SACH.MaSach` | Sách nhập |
| `SoLuong` | INT | NN, > 0 | Số lượng nhập |
| `DonGiaNhap` | DECIMAL(12,2) | NN, >= 0 | Giá nhập mỗi cuốn tại lần nhập này |

**Khóa chính:** (`MaPhieuNhap`, `MaSach`).

**Cách tính:**

- Thành tiền từng dòng = `SoLuong × DonGiaNhap`.
- Tổng tiền phiếu nhập = tổng thành tiền của các dòng.
- Khi lưu phiếu nhập hoàn tất, cộng số lượng từng dòng vào `SACH.SoLuongTon`.
- Cập nhật `SACH.GiaNhap` bằng giá nhập gần nhất của sách để phục vụ báo cáo lợi nhuận ước tính.
- Để tránh cộng kho hai lần, phiếu nhập đã ghi nhận không được lưu/cộng kho lại khi người dùng tải lại trang. Phiếu nhập đã hoàn tất không được sửa hoặc xóa trực tiếp trong phiên bản đơn giản này.

**Chức năng nhập sách:** Chọn nhà cung cấp → chọn nhân viên lập phiếu → thêm sách và số lượng/đơn giá → tính tổng tiền → lưu phiếu → cập nhật tồn kho.

## 4.10. `DON_HANG` – Đơn hàng

**Mục đích:** Dùng chung cho bán trực tiếp và bán online.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaDonHang` | INT | PK, NN, tự tăng | Mã đơn hàng |
| `MaKH` | INT | FK → `KHACH_HANG.MaKH`, NULL | Khách hàng; NULL nếu khách vãng lai mua trực tiếp |
| `MaNV` | INT | FK → `NHAN_VIEN.MaNV`, NULL | Nhân viên phụ trách; NULL khi đơn Online mới đặt đang `ChoXacNhan` |
| `NgayDat` | DATETIME | NN | Thời điểm tạo đơn |
| `HinhThucMua` | VARCHAR(20) | NN | `TrucTiep` hoặc `Online` |
| `TongTien` | DECIMAL(12,2) | NN, >= 0 | Tổng tiền đơn hàng |
| `PhuongThucThanhToan` | VARCHAR(30) | NN | `TienMat` hoặc `ChuyenKhoan` |
| `TrangThaiThanhToan` | VARCHAR(30) | NN | `ChuaThanhToan` hoặc `DaThanhToan` |
| `TrangThaiDonHang` | VARCHAR(30) | NN | `ChoXacNhan`, `DangGiao`, `HoanThanh`, `DaHuy` |
| `TenNguoiNhan` | VARCHAR(150) | NULL | Tên người nhận đơn online |
| `SDTNguoiNhan` | VARCHAR(20) | NULL | Số điện thoại người nhận |
| `DiaChiGiaoHang` | VARCHAR(255) | NULL | Địa chỉ giao hàng |
| `PhiVanChuyen` | DECIMAL(12,2) | NN, mặc định 0, >= 0 | Phí giao hàng (0 với `TrucTiep`; 30.000đ với `Online`) |
| `DaTruKho` | BOOLEAN | NN, mặc định FALSE | Đánh dấu đơn đã trừ tồn kho hay chưa |

**Vì sao cần `DaTruKho`?**

Đây là cờ kiểm soát nghiệp vụ để biết đơn hàng đã trừ tồn kho chưa. Khi hủy đơn, chương trình chỉ hoàn kho nếu `DaTruKho = TRUE`, sau đó đặt lại thành `FALSE`. Nhờ vậy tránh hoàn kho hai lần.

**Quy tắc theo hình thức:**

- Đơn `TrucTiep`: bắt buộc có `MaNV`; có thể có `MaKH = NULL`; không cần thông tin giao hàng; `PhiVanChuyen = 0`; sau khi bán thành công chuyển `HoanThanh`, trừ kho (`DaTruKho = TRUE`) và cập nhật trạng thái thanh toán.
- Đơn `Online`: bắt buộc có `MaKH`, người nhận, số điện thoại và địa chỉ giao hàng; `PhiVanChuyen = 30000` (30.000đ/đơn); lúc mới đặt có trạng thái `ChoXacNhan`, `MaNV = NULL`, chưa trừ kho (`DaTruKho = FALSE`).
- Đơn online được nhân viên/quản trị viên xác nhận: kiểm tra tồn kho, gán `MaNV`, chuyển `DangGiao`, trừ kho và đặt `DaTruKho = TRUE`.
- Đơn online hoàn tất giao: chuyển `HoanThanh`; cập nhật thanh toán theo tình hình thực tế.
- Khách hàng chỉ được tự hủy đơn khi đang ở trạng thái `ChoXacNhan` (trước khi trừ kho, không thay đổi tồn kho).
- Nhân viên/quản trị viên được hủy đơn `ChoXacNhan` hoặc `DangGiao` (gán `MaNV` người xử lý nếu chưa có): nếu `DaTruKho = TRUE` thì hoàn lại số lượng đúng theo chi tiết đơn và đặt `DaTruKho = FALSE`.
- Không cho phép hủy đơn đã `HoanThanh` trong phạm vi đồ án này.
- Không cho phép tạo đơn không có chi tiết.

**Cách tính tổng tiền:**

`TongTien = SUM(SoLuong × DonGia) + PhiVanChuyen`

Với đơn trực tiếp, `PhiVanChuyen = 0`. Với đơn online, `PhiVanChuyen = 30000` (30.000đ/đơn).

## 4.11. `CHI_TIET_DON_HANG` – Chi tiết đơn hàng

**Mục đích:** Lưu danh sách sách trong một đơn hàng.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaDonHang` | INT | PK ghép, FK → `DON_HANG.MaDonHang` | Đơn hàng |
| `MaSach` | INT | PK ghép, FK → `SACH.MaSach` | Sách được mua |
| `SoLuong` | INT | NN, > 0 | Số lượng mua |
| `DonGia` | DECIMAL(12,2) | NN, >= 0 | Giá bán tại thời điểm tạo đơn |

**Khóa chính:** (`MaDonHang`, `MaSach`).

**Quy tắc:**

- Một đơn có ít nhất một dòng chi tiết.
- Không thêm trùng một sách trong cùng đơn; nếu khách chọn thêm thì cộng vào số lượng dòng hiện tại.
- `DonGia` là giá tại thời điểm bán, không lấy lại giá mới từ `SACH` khi xem đơn cũ.
- Thành tiền dòng = `SoLuong × DonGia`.
- Khi xác nhận đơn online, kiểm tra tổng tồn kho của từng sách trước khi trừ.
- Khi hủy đơn đã trừ kho, cộng lại đúng số lượng trong bảng này.

## 4.12. `GIO_HANG` – Giỏ hàng

**Mục đích:** Mỗi khách hàng có tối đa một giỏ hàng đang sử dụng.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaGioHang` | INT | PK, NN, tự tăng | Mã giỏ hàng |
| `MaKH` | INT | FK → `KHACH_HANG.MaKH`, NN, UQ | Chủ sở hữu giỏ hàng |

**Quy tắc:** Khi khách đăng ký hoặc lần đầu sử dụng giỏ hàng, tạo giỏ hàng cho khách. Không cần tạo nhiều giỏ hàng cho cùng một khách trong phiên bản đơn giản.

## 4.13. `CHI_TIET_GIO_HANG` – Chi tiết giỏ hàng

**Mục đích:** Lưu những cuốn sách khách đã thêm vào giỏ.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaGioHang` | INT | PK ghép, FK → `GIO_HANG.MaGioHang` | Giỏ hàng |
| `MaSach` | INT | PK ghép, FK → `SACH.MaSach` | Sách được chọn |
| `SoLuong` | INT | NN, > 0 | Số lượng muốn mua |

**Khóa chính:** (`MaGioHang`, `MaSach`).

**Quy tắc:**

- Một sách chỉ xuất hiện một dòng trong một giỏ hàng.
- Khách được thêm, sửa số lượng và xóa sách khỏi giỏ.
- Không cho thêm sách ngừng kinh doanh.
- Khi đặt hàng, kiểm tra số lượng tồn; giỏ hàng không giữ chỗ tồn kho.
- Khi đặt hàng thành công, tạo `DON_HANG` và `CHI_TIET_DON_HANG` bằng cách sao chép sách, số lượng và giá bán tại thời điểm đặt. Sau đó xóa các dòng giỏ hàng đã đặt.
- Giá hiển thị trong giỏ lấy từ `SACH.GiaBan`; giá chính thức được chốt lại khi tạo đơn.

## 4.14. `DANH_GIA` – Đánh giá sách

**Mục đích:** Lưu số sao và bình luận của khách hàng về sách.

| Cột | Kiểu dữ liệu gợi ý | Ràng buộc | Mô tả |
|---|---|---|---|
| `MaDanhGia` | INT | PK, NN, tự tăng | Mã đánh giá |
| `MaKH` | INT | FK → `KHACH_HANG.MaKH`, NN | Khách đánh giá |
| `MaSach` | INT | FK → `SACH.MaSach`, NN | Sách được đánh giá |
| `SoSao` | INT | NN, từ 1 đến 5 | Số sao |
| `BinhLuan` | TEXT | NULL | Nội dung bình luận |
| `NgayDanhGia` | DATETIME | NN | Thời điểm đánh giá |

**Ràng buộc UNIQUE:** (`MaKH`, `MaSach`) – một khách chỉ có một đánh giá cho một sách.

**Điều kiện được đánh giá:**

- Khách phải đăng nhập.
- Phải tồn tại đơn hàng của chính khách đó, có sách được đánh giá trong `CHI_TIET_DON_HANG`.
- Đơn hàng phải có trạng thái `HoanThanh`.
- Tài khoản khách phải đang hoạt động.
- Điều kiện mua hàng phải được kiểm tra trong chương trình; chỉ có khóa ngoại không thể tự đảm bảo điều kiện này.

---

# 5. Sơ đồ ERD tổng thể

Sơ đồ dưới đây thể hiện toàn bộ 14 bảng, khóa chính, khóa ngoại và quan hệ giữa chúng. Có thể xem sơ đồ bằng trình đọc Markdown hỗ trợ Mermaid (ví dụ GitHub, VS Code có tiện ích Mermaid hoặc Mermaid Live Editor).

```mermaid
erDiagram
    THE_LOAI ||--o{ SACH : "phan loai"
    SACH ||--o{ SACH_TAC_GIA : "co tac gia"
    TAC_GIA ||--o{ SACH_TAC_GIA : "viet"

    KHACH_HANG ||--o| GIO_HANG : "so huu"
    GIO_HANG ||--o{ CHI_TIET_GIO_HANG : "chua"
    SACH ||--o{ CHI_TIET_GIO_HANG : "duoc them"

    KHACH_HANG o|--o{ DON_HANG : "dat"
    NHAN_VIEN o|--o{ DON_HANG : "phu trach"
    DON_HANG ||--|{ CHI_TIET_DON_HANG : "gom"
    SACH ||--o{ CHI_TIET_DON_HANG : "duoc ban"

    NHA_CUNG_CAP ||--o{ PHIEU_NHAP : "cung cap"
    NHAN_VIEN ||--o{ PHIEU_NHAP : "lap"
    PHIEU_NHAP ||--|{ CHI_TIET_PHIEU_NHAP : "gom"
    SACH ||--o{ CHI_TIET_PHIEU_NHAP : "duoc nhap"

    KHACH_HANG ||--o{ DANH_GIA : "viet"
    SACH ||--o{ DANH_GIA : "duoc danh gia"

    THE_LOAI {
        int MaTheLoai PK
        string TenTheLoai
    }

    SACH {
        int MaSach PK
        string TenSach
        string ISBN UK
        decimal GiaNhap
        decimal GiaBan
        int SoLuongTon
        string MoTa
        string HinhAnh
        string TrangThai
        int MaTheLoai FK
    }

    TAC_GIA {
        int MaTacGia PK
        string TenTacGia
    }

    SACH_TAC_GIA {
        int MaSach PK, FK
        int MaTacGia PK, FK
    }

    KHACH_HANG {
        int MaKH PK
        string HoTen
        string SoDienThoai
        string TenDangNhap UK
        string MatKhau
        string TrangThai
    }

    NHAN_VIEN {
        int MaNV PK
        string HoTen
        string SoDienThoai
        string TenDangNhap UK
        string MatKhau
        string ChucVu
        string TrangThai
    }

    NHA_CUNG_CAP {
        int MaNCC PK
        string TenNCC
        string SoDienThoai
        string DiaChi
    }

    PHIEU_NHAP {
        int MaPhieuNhap PK
        int MaNCC FK
        int MaNV FK
        datetime NgayNhap
        decimal TongTien
    }

    CHI_TIET_PHIEU_NHAP {
        int MaPhieuNhap PK, FK
        int MaSach PK, FK
        int SoLuong
        decimal DonGiaNhap
    }

    DON_HANG {
        int MaDonHang PK
        int MaKH FK
        int MaNV FK
        datetime NgayDat
        string HinhThucMua
        decimal TongTien
        string PhuongThucThanhToan
        string TrangThaiThanhToan
        string TrangThaiDonHang
        string TenNguoiNhan
        string SDTNguoiNhan
        string DiaChiGiaoHang
        decimal PhiVanChuyen
        boolean DaTruKho
    }

    CHI_TIET_DON_HANG {
        int MaDonHang PK, FK
        int MaSach PK, FK
        int SoLuong
        decimal DonGia
    }

    GIO_HANG {
        int MaGioHang PK
        int MaKH FK, UK
    }

    CHI_TIET_GIO_HANG {
        int MaGioHang PK, FK
        int MaSach PK, FK
        int SoLuong
    }

    DANH_GIA {
        int MaDanhGia PK
        int MaKH FK
        int MaSach FK
        int SoSao
        string BinhLuan
        datetime NgayDanhGia
    }
```

## 5.1. Cách đọc quan hệ

| Quan hệ | Ý nghĩa |
|---|---|
| `THE_LOAI` 1 – N `SACH` | Một thể loại có nhiều sách; mỗi sách thuộc một thể loại |
| `SACH` N – N `TAC_GIA` | Một sách có nhiều tác giả; một tác giả viết nhiều sách; qua `SACH_TAC_GIA` |
| `KHACH_HANG` 1 – 0..1 `GIO_HANG` | Một khách có tối đa một giỏ hàng |
| `GIO_HANG` 1 – N `CHI_TIET_GIO_HANG` | Một giỏ có nhiều dòng sách |
| `SACH` 1 – N `CHI_TIET_GIO_HANG` | Một sách có thể nằm trong nhiều giỏ |
| `KHACH_HANG` 1 – N `DON_HANG` | Một khách có thể đặt nhiều đơn; đơn trực tiếp có thể không gắn khách |
| `NHAN_VIEN` 0..1 – N `DON_HANG` | Một nhân viên phụ trách nhiều đơn; đơn online mới đặt (`ChoXacNhan`) có `MaNV = NULL` |
| `DON_HANG` 1 – N `CHI_TIET_DON_HANG` | Một đơn gồm một hoặc nhiều dòng sách |
| `SACH` 1 – N `CHI_TIET_DON_HANG` | Một sách có thể xuất hiện trong nhiều đơn |
| `NHA_CUNG_CAP` 1 – N `PHIEU_NHAP` | Một nhà cung cấp có nhiều phiếu nhập |
| `NHAN_VIEN` 1 – N `PHIEU_NHAP` | Một nhân viên có thể lập nhiều phiếu nhập |
| `PHIEU_NHAP` 1 – N `CHI_TIET_PHIEU_NHAP` | Một phiếu nhập gồm nhiều dòng sách |
| `SACH` 1 – N `CHI_TIET_PHIEU_NHAP` | Một sách có thể xuất hiện trong nhiều phiếu nhập |
| `KHACH_HANG` 1 – N `DANH_GIA` | Một khách có thể đánh giá nhiều sách |
| `SACH` 1 – N `DANH_GIA` | Một sách có thể nhận nhiều đánh giá |

---

# 6. Quy trình nghiệp vụ – Đọc ERD để biết chương trình phải làm gì

## 6.1. Quy trình đăng ký và đăng nhập khách hàng

1. Khách nhập họ tên, số điện thoại, tên đăng nhập và mật khẩu.
2. Kiểm tra tên đăng nhập đã tồn tại hay chưa.
3. Băm mật khẩu bằng thuật toán phù hợp.
4. Thêm bản ghi vào `KHACH_HANG`, đặt `TrangThai = HoatDong`.
5. Tạo một `GIO_HANG` gắn với khách hàng.
6. Khi đăng nhập, kiểm tra tên đăng nhập, mật khẩu và trạng thái tài khoản.
7. Nếu tài khoản `DaKhoa`, từ chối đăng nhập.

## 6.2. Quy trình quản lý sách

1. Quản trị viên/nhân viên có quyền mở chức năng quản lý sách.
2. Thêm thông tin sách vào `SACH`.
3. Chọn một thể loại từ `THE_LOAI`.
4. Chọn một hoặc nhiều tác giả; ghi các liên kết vào `SACH_TAC_GIA`.
5. Kiểm tra tên sách, ISBN, giá và số lượng hợp lệ.
6. Có thể sửa thông tin sách.
7. Khi ngừng bán, đổi `TrangThai` thành `NgungKinhDoanh`; không xóa bản ghi.
8. Tìm kiếm theo tên sách, tác giả hoặc thể loại.

## 6.3. Quy trình nhập sách

1. Nhân viên chọn nhà cung cấp.
2. Tạo phiếu nhập trong `PHIEU_NHAP`.
3. Thêm một hoặc nhiều dòng sách vào `CHI_TIET_PHIEU_NHAP`.
4. Mỗi dòng gồm sách, số lượng và đơn giá nhập.
5. Tính tổng tiền phiếu nhập.
6. Khi lưu phiếu nhập hoàn tất, trong cùng một transaction:
   - Lưu phiếu nhập.
   - Lưu các chi tiết.
   - Cộng `SoLuong` vào `SACH.SoLuongTon`.
   - Cập nhật `SACH.GiaNhap` theo đơn giá nhập gần nhất.
7. Không thực hiện cộng tồn kho lần thứ hai cho cùng phiếu nhập.

## 6.4. Quy trình bán hàng trực tiếp

1. Nhân viên đăng nhập trang quản trị.
2. Chọn chức năng bán hàng.
3. Tìm và chọn một hoặc nhiều sách.
4. Nhập số lượng cần bán.
5. Khách có thể cung cấp thông tin hoặc mua với tư cách khách vãng lai.
6. Tạo `DON_HANG` với `HinhThucMua = TrucTiep`, `MaNV` là nhân viên bán hàng.
7. Tạo các dòng trong `CHI_TIET_DON_HANG`, lưu `DonGia` tại thời điểm bán.
8. Kiểm tra tồn kho đủ cho toàn bộ đơn.
9. Tính tổng tiền, phí vận chuyển bằng 0.
10. Khi bán thành công, trừ kho, đặt `DaTruKho = TRUE`, trạng thái đơn `HoanThanh`.
11. Cập nhật `TrangThaiThanhToan` theo việc khách đã thanh toán hay chưa.

## 6.5. Quy trình mua sách online

1. Khách đăng nhập website.
2. Xem sách, tìm kiếm theo tên/tác giả/thể loại.
3. Thêm sách vào giỏ bằng `CHI_TIET_GIO_HANG`.
4. Có thể sửa số lượng hoặc xóa sách khỏi giỏ.
5. Khi đặt hàng, nhập người nhận, số điện thoại, địa chỉ và phương thức thanh toán.
6. Hệ thống kiểm tra sách còn kinh doanh và tồn kho hiện tại.
7. Tạo `DON_HANG` với:
   - `HinhThucMua = Online`.
   - `MaKH` là khách đang đăng nhập.
   - `TrangThaiDonHang = ChoXacNhan`.
   - `DaTruKho = FALSE`.
   - `MaNV = NULL` (được gán khi nhân viên/quản trị viên tiếp nhận đơn).
   - `PhiVanChuyen = 30000` (30.000đ/đơn).
8. Sao chép sách, số lượng và giá bán vào `CHI_TIET_DON_HANG`.
9. Tính `TongTien = tổng tiền sách + 30000`.
10. Xóa các dòng đã đặt khỏi giỏ hàng.
11. Chưa trừ kho ở thời điểm khách vừa đặt đơn.

## 6.6. Quy trình nhân viên xác nhận đơn online

1. Nhân viên hoặc quản trị viên mở danh sách đơn `ChoXacNhan`.
2. Nhận phụ trách đơn; cập nhật `MaNV` bằng mã người xử lý đang đăng nhập.
3. Kiểm tra số lượng tồn của tất cả sách trong đơn.
4. Nếu không đủ hàng, không xác nhận đơn; thông báo để xử lý/hủy đơn.
5. Nếu đủ hàng, trong một transaction:
   - Trừ số lượng từng sách trong `SACH`.
   - Gán `MaNV` phụ trách.
   - Chuyển `TrangThaiDonHang = DangGiao`.
   - Đặt `DaTruKho = TRUE`.
6. Không được trừ kho nếu đơn đã được xác nhận trước đó.

## 6.7. Quy trình giao hàng và hoàn thành

1. Nhân viên cập nhật thông tin giao hàng nếu cần.
2. Khi giao thành công, chuyển đơn sang `HoanThanh`.
3. Cập nhật trạng thái thanh toán thành `DaThanhToan` khi đã nhận đủ tiền.
4. Đơn hoàn thành mới được tính vào doanh thu và điều kiện đánh giá sách.
5. Phiên bản đơn giản không quản lý chi tiết từng lần giao hoặc đơn vị vận chuyển.

## 6.8. Quy trình hủy đơn và hoàn kho

Đây là quy trình cần xử lý cẩn thận để không sai lệch tồn kho.

1. Phân quyền hủy:
   - **Khách hàng:** Chỉ được tự hủy đơn của chính mình khi đang ở trạng thái `ChoXacNhan` (trước khi trừ kho). Không được tự hủy đơn `DangGiao` hoặc `HoanThanh`.
   - **Nhân viên / Quản trị viên:** Được hủy đơn chưa hoàn thành (`ChoXacNhan` hoặc `DangGiao`).
2. Kiểm tra trạng thái hiện tại: nếu đơn đã `HoanThanh` hoặc `DaHuy`, từ chối thao tác và không hoàn kho.
3. Đọc `DaTruKho` của đơn trong transaction:
   - Nếu `FALSE`: đơn chưa trừ kho, chỉ đổi trạng thái thành `DaHuy`.
   - Nếu `TRUE`: cộng lại số lượng từng sách trong `CHI_TIET_DON_HANG` vào `SACH.SoLuongTon`, sau đó đặt `DaTruKho = FALSE`.
4. Nếu người thực hiện là nhân viên/quản trị viên và `MaNV` còn `NULL`, cập nhật `MaNV` bằng người xử lý hủy.
5. Đặt `TrangThaiDonHang = DaHuy`.
6. Tất cả thao tác hoàn kho và cập nhật trạng thái phải nằm trong cùng transaction.

## 6.9. Quy trình đánh giá sách

1. Khách đăng nhập.
2. Khách chọn sách muốn đánh giá.
3. Kiểm tra khách có đơn hàng `HoanThanh` chứa sách đó hay không.
4. Kiểm tra khách chưa đánh giá sách này.
5. Nhập số sao từ 1 đến 5 và bình luận.
6. Lưu vào `DANH_GIA`.
7. Ràng buộc UNIQUE (`MaKH`, `MaSach`) ngăn đánh giá trùng.
8. Nếu khách chưa mua hoặc đơn chưa hoàn thành, từ chối đánh giá.

---

# 7. Trạng thái và quy tắc dữ liệu

## 7.1. Trạng thái sách

| Giá trị | Ý nghĩa |
|---|---|
| `DangKinhDoanh` | Được hiển thị và có thể mua |
| `NgungKinhDoanh` | Không hiển thị để mua; vẫn giữ lịch sử |

## 7.2. Trạng thái tài khoản

| Giá trị | Ý nghĩa |
|---|---|
| `HoatDong` | Được đăng nhập và sử dụng chức năng theo quyền |
| `DaKhoa` | Không được đăng nhập |

## 7.3. Chức vụ nhân viên

| Giá trị | Quyền |
|---|---|
| `QuanTriVien` | Quản lý toàn bộ hệ thống: danh mục, sách, nhập sách, bán hàng, đơn hàng, nhân viên, khóa/mở khóa khách hàng và báo cáo |
| `NhanVien` | Xử lý bán hàng trực tiếp, đơn hàng online (xác nhận, hoàn thành, hủy `ChoXacNhan`/`DangGiao`), nhập sách và quản lý danh mục/sách/nhà cung cấp; không quản lý nhân viên, không khóa/mở khóa khách hàng và không xem báo cáo |

## 7.4. Hình thức mua

| Giá trị | Ý nghĩa |
|---|---|
| `TrucTiep` | Bán tại cửa hàng |
| `Online` | Khách đặt qua website |

## 7.5. Trạng thái đơn hàng

| Giá trị | Ý nghĩa |
|---|---|
| `ChoXacNhan` | Đơn online mới đặt, chưa trừ kho |
| `DangGiao` | Đã xác nhận và đã trừ kho |
| `HoanThanh` | Đơn đã hoàn tất |
| `DaHuy` | Đơn đã hủy |

Đơn trực tiếp được tạo và hoàn tất trong quy trình bán hàng tại quầy; không cần đi qua `ChoXacNhan` hoặc `DangGiao`.

## 7.6. Trạng thái thanh toán

| Giá trị | Ý nghĩa |
|---|---|
| `ChuaThanhToan` | Chưa nhận đủ tiền |
| `DaThanhToan` | Đã nhận đủ tiền |

## 7.7. Phương thức thanh toán

| Giá trị | Ý nghĩa |
|---|---|
| `TienMat` | Tiền mặt tại quầy hoặc thu tiền khi giao |
| `ChuyenKhoan` | Chuyển khoản ngân hàng |

Đồ án chỉ lưu phương thức và trạng thái thanh toán, không tích hợp ngân hàng.

## 7.8. Các ràng buộc bắt buộc

- `SACH.SoLuongTon >= 0`.
- `SACH.GiaNhap >= 0`.
- `SACH.GiaBan >= 0`.
- `CHI_TIET_DON_HANG.SoLuong > 0`.
- `CHI_TIET_PHIEU_NHAP.SoLuong > 0`.
- `CHI_TIET_GIO_HANG.SoLuong > 0`.
- `DANH_GIA.SoSao BETWEEN 1 AND 5`.
- `DON_HANG.MaKH` có thể NULL chỉ đối với đơn trực tiếp.
- Đơn online bắt buộc có `MaKH`, thông tin giao hàng và `PhiVanChuyen = 30000` (30.000đ/đơn).
- Mọi đơn `TrucTiep` và đơn `Online` từ trạng thái `DangGiao` trở đi đều bắt buộc có `MaNV` phụ trách; đơn `Online` đang `ChoXacNhan` cho phép `MaNV = NULL`.
- Khách hàng chỉ được tự hủy đơn ở trạng thái `ChoXacNhan`; hủy đơn `DangGiao` do nhân viên hoặc quản trị viên xử lý.
- Chỉ `QuanTriVien` mới được xem báo cáo, quản lý nhân viên và khóa/mở khóa tài khoản khách hàng.
- Mỗi phiếu nhập phải có nhà cung cấp, nhân viên và ít nhất một dòng chi tiết.
- Mỗi đơn hàng phải có ít nhất một dòng chi tiết.
- Không cho đặt số lượng lớn hơn tồn kho tại thời điểm xác nhận/bán.
- Không cho mua sách có trạng thái `NgungKinhDoanh`.
- Không cho khách bị khóa đặt hàng hoặc đánh giá.
- Không cho nhân viên bị khóa đăng nhập và tạo giao dịch mới.
- `TenDangNhap` của khách hàng và nhân viên phải duy nhất trong từng bảng. Để tránh nhầm tài khoản khi đăng nhập chung, nên kiểm tra trùng tên đăng nhập trên cả hai bảng hoặc dùng tiền tố/không gian tên riêng.
- ISBN có thể NULL; nếu có giá trị thì không được trùng.

---

# 8. Báo cáo và cách lấy dữ liệu

Các báo cáo lấy dữ liệu từ các bảng đã có; không cần tạo bảng báo cáo riêng.

| Báo cáo | Dữ liệu sử dụng | Cách tính |
|---|---|---|
| Doanh thu theo ngày/tháng | `DON_HANG`, `CHI_TIET_DON_HANG` | Tổng `TongTien` của đơn `HoanThanh` và đã thanh toán, nhóm theo ngày/tháng |
| Số lượng sách đã bán | `DON_HANG`, `CHI_TIET_DON_HANG`, `SACH` | Tổng số lượng chi tiết của đơn hoàn thành |
| Sách bán chạy | `CHI_TIET_DON_HANG`, `DON_HANG`, `SACH` | Cộng số lượng bán theo sách, sắp xếp giảm dần |
| Tồn kho | `SACH` | Đọc `SoLuongTon` |
| Doanh thu theo nhân viên | `DON_HANG`, `NHAN_VIEN` | Tổng tiền đơn hoàn thành/đã thanh toán theo `MaNV` |
| Doanh thu theo hình thức | `DON_HANG` | Nhóm đơn hoàn thành theo `HinhThucMua` |
| Lợi nhuận ước tính | `SACH`, `CHI_TIET_DON_HANG`, `DON_HANG` | Tổng `(DonGia - GiaNhap hiện tại) × SoLuong` trên đơn hoàn thành |

**Lưu ý về lợi nhuận:** Vì đề tài chọn cách đơn giản, `GiaNhap` hiện tại trong `SACH` được dùng để ước tính. Nếu giá nhập đã thay đổi sau khi bán, báo cáo lợi nhuận quá khứ có thể thay đổi và không phải lợi nhuận kế toán chính xác. Không được gọi đây là giá vốn lịch sử chính xác.

**Lưu ý về doanh thu:** Nên thống nhất báo cáo doanh thu là đơn `HoanThanh` và `DaThanhToan`; đơn bị hủy hoặc chưa thanh toán không được tính vào doanh thu đã thu.

---

# 9. Danh sách màn hình/chức năng cần xây dựng từ ERD

## 9.1. Website khách hàng

1. Trang chủ và danh sách sách.
2. Tìm kiếm theo tên sách.
3. Lọc theo tác giả.
4. Lọc theo thể loại.
5. Trang chi tiết sách.
6. Đăng ký tài khoản.
7. Đăng nhập/đăng xuất.
8. Giỏ hàng: thêm, sửa số lượng, xóa sách.
9. Đặt hàng online.
10. Xem lịch sử đơn hàng.
11. Xem trạng thái đơn hàng.
12. Hủy đơn khi đang ở trạng thái `ChoXacNhan`.
13. Đánh giá sách đã mua và có đơn hoàn thành.

## 9.2. Trang quản trị

1. Đăng nhập quản trị.
2. Tổng quan công việc / Dashboard (báo cáo chi tiết chỉ dành cho `QuanTriVien`).
3. Quản lý sách.
4. Quản lý thể loại.
5. Quản lý tác giả.
6. Quản lý khách hàng và khóa/mở khóa (chỉ `QuanTriVien`).
7. Quản lý nhân viên và chức vụ (chỉ `QuanTriVien`).
8. Quản lý nhà cung cấp.
9. Lập phiếu nhập và xem lịch sử nhập.
10. Bán hàng trực tiếp.
11. Xem danh sách đơn online.
12. Xác nhận đơn online (gán `MaNV`, trừ kho).
13. Cập nhật hoàn thành hoặc hủy đơn (`ChoXacNhan`/`DangGiao`).
14. Xem đánh giá sách.
15. Xem báo cáo doanh thu, tồn kho, sách bán chạy và lợi nhuận ước tính (chỉ `QuanTriVien`).

---

# 10. Thứ tự triển khai phần mềm

Nên lập trình theo thứ tự dưới đây để tránh phải sửa lại nhiều lần:

| Bước | Nội dung | Bảng liên quan |
|---:|---|---|
| 1 | Tạo cơ sở dữ liệu và khóa ngoại | Cả 14 bảng |
| 2 | Đăng nhập, phân quyền | `KHACH_HANG`, `NHAN_VIEN` |
| 3 | Quản lý danh mục | `THE_LOAI`, `TAC_GIA` |
| 4 | Quản lý sách | `SACH`, `SACH_TAC_GIA` |
| 5 | Quản lý nhà cung cấp | `NHA_CUNG_CAP` |
| 6 | Nhập sách và cập nhật tồn | `PHIEU_NHAP`, `CHI_TIET_PHIEU_NHAP`, `SACH` |
| 7 | Bán hàng trực tiếp | `DON_HANG`, `CHI_TIET_DON_HANG`, `SACH` |
| 8 | Website và giỏ hàng | `GIO_HANG`, `CHI_TIET_GIO_HANG` |
| 9 | Đặt và xử lý đơn online | `DON_HANG`, `CHI_TIET_DON_HANG`, `SACH` |
| 10 | Đánh giá sách | `DANH_GIA` |
| 11 | Quản lý khách hàng/nhân viên | `KHACH_HANG`, `NHAN_VIEN` |
| 12 | Báo cáo | Các bảng giao dịch và sách |

---

# 11. Checklist kiểm thử nghiệp vụ

Dùng danh sách này để kiểm tra phần mềm sau khi hoàn thành.

- [ ] Tạo được thể loại và tác giả.
- [ ] Tạo sách có một thể loại và nhiều tác giả.
- [ ] Không cho trùng tên đăng nhập.
- [ ] Khách đăng ký và đăng nhập được.
- [ ] Tài khoản bị khóa không đăng nhập được.
- [ ] Thêm sách vào giỏ, sửa số lượng và xóa sách được.
- [ ] Không thêm được sách ngừng kinh doanh vào giỏ.
- [ ] Lập phiếu nhập làm tăng tồn kho đúng số lượng.
- [ ] Không cộng tồn kho hai lần cho một phiếu nhập.
- [ ] Bán trực tiếp làm giảm tồn kho đúng số lượng.
- [ ] Đơn trực tiếp có thể không có khách hàng và bắt buộc có nhân viên phụ trách (`PhiVanChuyen = 0`).
- [ ] Khách online đặt đơn thành công với `MaNV = NULL`, `PhiVanChuyen = 30000` (`TongTien = tiền sách + 30000`) và trạng thái `ChoXacNhan`.
- [ ] Đơn chờ xác nhận chưa làm giảm tồn kho.
- [ ] Nhân viên/quản trị viên xác nhận đơn online gán `MaNV`, chuyển `DangGiao` và làm giảm tồn kho đúng số lượng.
- [ ] Không xác nhận được đơn nếu tồn kho không đủ.
- [ ] Khách hàng chỉ tự hủy được đơn `ChoXacNhan` (không làm thay đổi tồn kho) và không tự hủy được đơn `DangGiao`.
- [ ] Nhân viên/quản trị viên hủy đơn `DangGiao` hoàn lại đúng số lượng tồn kho, đặt `DaTruKho = FALSE` và gán `MaNV` xử lý.
- [ ] Không hoàn kho hai lần khi thao tác hủy lặp lại.
- [ ] Không hủy được đơn đã hoàn thành.
- [ ] Chỉ `QuanTriVien` truy cập được báo cáo, quản lý nhân viên và khóa/mở khóa khách hàng; `NhanVien` bị từ chối quyền.
- [ ] Đơn hoàn thành được tính vào báo cáo theo quy tắc đã thống nhất.
- [ ] Khách chỉ đánh giá được sách đã mua trong đơn hoàn thành.
- [ ] Một khách không đánh giá trùng cùng một sách.
- [ ] Đơn cũ vẫn giữ đơn giá cũ khi giá bán sách thay đổi.

---

# 12. Kết luận

ERD của đề tài gồm **14 bảng**, đáp ứng các nghiệp vụ đã thống nhất trong buổi phỏng vấn:

- Quản lý sách, tác giả và thể loại.
- Quản lý khách hàng và nhân viên.
- Quản lý nhà cung cấp và nhập sách.
- Quản lý tồn kho một kho duy nhất.
- Bán sách trực tiếp và online.
- Quản lý giỏ hàng, đơn hàng, giao hàng và thanh toán ở mức cơ bản.
- Đánh giá sách.
- Báo cáo doanh thu, tồn kho, sách bán chạy và lợi nhuận ước tính.

Tài liệu này là đặc tả thiết kế dữ liệu và nghiệp vụ để làm căn cứ xây dựng cơ sở dữ liệu, giao diện và chương trình. Khi triển khai, các quy tắc nghiệp vụ như trừ kho, hoàn kho, xác nhận đơn và điều kiện đánh giá phải được kiểm tra trong chương trình, không chỉ dựa vào khóa ngoại của cơ sở dữ liệu.
