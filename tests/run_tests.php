<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/services.php';

function create_test_pdo(): PDO
{
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    $ddl = <<<'SQL'
CREATE TABLE THE_LOAI (
  MaTheLoai INTEGER PRIMARY KEY AUTOINCREMENT,
  TenTheLoai TEXT NOT NULL UNIQUE
);
CREATE TABLE TAC_GIA (
  MaTacGia INTEGER PRIMARY KEY AUTOINCREMENT,
  TenTacGia TEXT NOT NULL
);
CREATE TABLE SACH (
  MaSach INTEGER PRIMARY KEY AUTOINCREMENT,
  TenSach TEXT NOT NULL,
  ISBN TEXT NULL UNIQUE,
  GiaNhap REAL NOT NULL DEFAULT 0 CHECK (GiaNhap >= 0),
  GiaBan REAL NOT NULL DEFAULT 0 CHECK (GiaBan >= 0),
  SoLuongTon INTEGER NOT NULL DEFAULT 0 CHECK (SoLuongTon >= 0),
  MoTa TEXT NULL,
  HinhAnh TEXT NULL,
  TrangThai TEXT NOT NULL DEFAULT 'DangKinhDoanh' CHECK (TrangThai IN ('DangKinhDoanh', 'NgungKinhDoanh')),
  MaTheLoai INTEGER NOT NULL REFERENCES THE_LOAI(MaTheLoai)
);
CREATE TABLE SACH_TAC_GIA (
  MaSach INTEGER NOT NULL REFERENCES SACH(MaSach) ON DELETE CASCADE,
  MaTacGia INTEGER NOT NULL REFERENCES TAC_GIA(MaTacGia),
  PRIMARY KEY (MaSach, MaTacGia)
);
CREATE TABLE KHACH_HANG (
  MaKH INTEGER PRIMARY KEY AUTOINCREMENT,
  HoTen TEXT NOT NULL,
  SoDienThoai TEXT NOT NULL,
  TenDangNhap TEXT NOT NULL UNIQUE,
  MatKhau TEXT NOT NULL,
  TrangThai TEXT NOT NULL DEFAULT 'HoatDong' CHECK (TrangThai IN ('HoatDong', 'DaKhoa'))
);
CREATE TABLE NHAN_VIEN (
  MaNV INTEGER PRIMARY KEY AUTOINCREMENT,
  HoTen TEXT NOT NULL,
  SoDienThoai TEXT NOT NULL,
  TenDangNhap TEXT NOT NULL UNIQUE,
  MatKhau TEXT NOT NULL,
  ChucVu TEXT NOT NULL CHECK (ChucVu IN ('QuanTriVien', 'NhanVien')),
  TrangThai TEXT NOT NULL DEFAULT 'HoatDong' CHECK (TrangThai IN ('HoatDong', 'DaKhoa'))
);
CREATE TABLE NHA_CUNG_CAP (
  MaNCC INTEGER PRIMARY KEY AUTOINCREMENT,
  TenNCC TEXT NOT NULL,
  SoDienThoai TEXT NULL,
  DiaChi TEXT NULL
);
CREATE TABLE PHIEU_NHAP (
  MaPhieuNhap INTEGER PRIMARY KEY AUTOINCREMENT,
  MaNCC INTEGER NOT NULL REFERENCES NHA_CUNG_CAP(MaNCC),
  MaNV INTEGER NOT NULL REFERENCES NHAN_VIEN(MaNV),
  NgayNhap TEXT NOT NULL,
  TongTien REAL NOT NULL DEFAULT 0 CHECK (TongTien >= 0)
);
CREATE TABLE CHI_TIET_PHIEU_NHAP (
  MaPhieuNhap INTEGER NOT NULL REFERENCES PHIEU_NHAP(MaPhieuNhap),
  MaSach INTEGER NOT NULL REFERENCES SACH(MaSach),
  SoLuong INTEGER NOT NULL CHECK (SoLuong > 0),
  DonGiaNhap REAL NOT NULL CHECK (DonGiaNhap >= 0),
  PRIMARY KEY (MaPhieuNhap, MaSach)
);
CREATE TABLE DON_HANG (
  MaDonHang INTEGER PRIMARY KEY AUTOINCREMENT,
  MaKH INTEGER NULL REFERENCES KHACH_HANG(MaKH),
  MaNV INTEGER NULL REFERENCES NHAN_VIEN(MaNV),
  NgayDat TEXT NOT NULL,
  HinhThucMua TEXT NOT NULL CHECK (HinhThucMua IN ('TrucTiep', 'Online')),
  TongTien REAL NOT NULL DEFAULT 0 CHECK (TongTien >= 0),
  PhuongThucThanhToan TEXT NOT NULL CHECK (PhuongThucThanhToan IN ('TienMat', 'ChuyenKhoan')),
  TrangThaiThanhToan TEXT NOT NULL DEFAULT 'ChuaThanhToan' CHECK (TrangThaiThanhToan IN ('ChuaThanhToan', 'DaThanhToan')),
  TrangThaiDonHang TEXT NOT NULL CHECK (TrangThaiDonHang IN ('ChoXacNhan', 'DangGiao', 'HoanThanh', 'DaHuy')),
  TenNguoiNhan TEXT NULL,
  SDTNguoiNhan TEXT NULL,
  DiaChiGiaoHang TEXT NULL,
  PhiVanChuyen REAL NOT NULL DEFAULT 0 CHECK (PhiVanChuyen >= 0),
  DaTruKho INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE CHI_TIET_DON_HANG (
  MaDonHang INTEGER NOT NULL REFERENCES DON_HANG(MaDonHang),
  MaSach INTEGER NOT NULL REFERENCES SACH(MaSach),
  SoLuong INTEGER NOT NULL CHECK (SoLuong > 0),
  DonGia REAL NOT NULL CHECK (DonGia >= 0),
  PRIMARY KEY (MaDonHang, MaSach)
);
CREATE TABLE GIO_HANG (
  MaGioHang INTEGER PRIMARY KEY AUTOINCREMENT,
  MaKH INTEGER NOT NULL UNIQUE REFERENCES KHACH_HANG(MaKH) ON DELETE CASCADE
);
CREATE TABLE CHI_TIET_GIO_HANG (
  MaGioHang INTEGER NOT NULL REFERENCES GIO_HANG(MaGioHang) ON DELETE CASCADE,
  MaSach INTEGER NOT NULL REFERENCES SACH(MaSach),
  SoLuong INTEGER NOT NULL CHECK (SoLuong > 0),
  PRIMARY KEY (MaGioHang, MaSach)
);
CREATE TABLE DANH_GIA (
  MaDanhGia INTEGER PRIMARY KEY AUTOINCREMENT,
  MaKH INTEGER NOT NULL REFERENCES KHACH_HANG(MaKH),
  MaSach INTEGER NOT NULL REFERENCES SACH(MaSach),
  SoSao INTEGER NOT NULL CHECK (SoSao BETWEEN 1 AND 5),
  BinhLuan TEXT NULL,
  NgayDanhGia TEXT NOT NULL,
  UNIQUE (MaKH, MaSach)
);
SQL;

    $pdo->exec($ddl);
    return $pdo;
}

$passed = 0;
$failed = 0;

function assert_true(bool $cond, string $msg): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL: {$msg}\n");
    }
}

function assert_throws(callable $fn, string $msg): void
{
    global $passed, $failed;
    try {
        $fn();
        $failed++;
        fwrite(STDERR, "FAIL (expected exception): {$msg}\n");
    } catch (Throwable $e) {
        $passed++;
    }
}

$pdo = create_test_pdo();

// Seed minimal fixtures
$pdo->exec("INSERT INTO THE_LOAI (TenTheLoai) VALUES ('Văn học'), ('Kinh tế')");
$pdo->exec("INSERT INTO TAC_GIA (TenTacGia) VALUES ('Tác giả A'), ('Tác giả B')");
$pdo->exec("INSERT INTO NHA_CUNG_CAP (TenNCC) VALUES ('NXB Test')");
$hash = password_hash('123456', PASSWORD_BCRYPT);
$stmtNv = $pdo->prepare("INSERT INTO NHAN_VIEN (HoTen, SoDienThoai, TenDangNhap, MatKhau, ChucVu, TrangThai) VALUES (?, ?, ?, ?, ?, ?)");
$stmtNv->execute(['Admin', '0901', 'admin', $hash, 'QuanTriVien', 'HoatDong']);
$stmtNv->execute(['Staff', '0902', 'staff1', $hash, 'NhanVien', 'HoatDong']);

$pdo->exec("INSERT INTO SACH (TenSach, ISBN, GiaNhap, GiaBan, SoLuongTon, TrangThai, MaTheLoai) VALUES
('Sách 1', 'ISBN-1', 50000, 100000, 10, 'DangKinhDoanh', 1),
('Sách 2', 'ISBN-2', 40000, 80000, 5, 'NgungKinhDoanh', 1),
('Sách 3', 'ISBN-3', 30000, 60000, 2, 'DangKinhDoanh', 2)");
$pdo->exec("INSERT INTO SACH_TAC_GIA (MaSach, MaTacGia) VALUES (1, 1), (1, 2)");

// Test 1: Đăng ký khách hàng + kiểm tra trùng username liên bảng
$kh1 = register_customer($pdo, 'Nguyễn Văn A', '0911111111', 'khach_a', '123456');
assert_true($kh1 > 0, 'Đăng ký khách hàng thành công');
assert_throws(fn() => register_customer($pdo, 'B', '09', 'admin', '123456'), 'Không cho trùng username với nhân viên');
assert_throws(fn() => register_customer($pdo, 'C', '09', 'khach_a', '123456'), 'Không cho trùng username với khách khác');

// Test 2: Đăng nhập & tài khoản bị khóa
$logged = login_customer($pdo, 'khach_a', '123456');
assert_true((int)$logged['MaKH'] === $kh1, 'Khách đăng nhập thành công');
$pdo->exec("UPDATE KHACH_HANG SET TrangThai = 'DaKhoa' WHERE MaKH = {$kh1}");
assert_throws(fn() => login_customer($pdo, 'khach_a', '123456'), 'Tài khoản bị khóa không đăng nhập được');
$pdo->exec("UPDATE KHACH_HANG SET TrangThai = 'HoatDong' WHERE MaKH = {$kh1}");

// Test 3: Giỏ hàng
assert_throws(fn() => add_to_cart($pdo, $kh1, 2, 1), 'Không cho thêm sách ngừng kinh doanh vào giỏ');
assert_throws(fn() => add_to_cart($pdo, $kh1, 3, 5), 'Không cho thêm vượt tồn kho vào giỏ');
add_to_cart($pdo, $kh1, 1, 2);
$cart = get_cart_items($pdo, $kh1);
assert_true(count($cart) === 1 && (int)$cart[0]['SoLuong'] === 2, 'Thêm vào giỏ thành công');

// Test 4: Nhập sách cập nhật tồn & GiaNhap
$pn1 = create_import_receipt($pdo, 1, 2, [['MaSach' => 1, 'SoLuong' => 5, 'DonGiaNhap' => 55000]]);
assert_true($pn1 > 0, 'Tạo phiếu nhập thành công');
$s1 = $pdo->query('SELECT SoLuongTon, GiaNhap FROM SACH WHERE MaSach = 1')->fetch();
assert_true((int)$s1['SoLuongTon'] === 15 && (float)$s1['GiaNhap'] === 55000.0, 'Phiếu nhập cộng tồn kho (10+5=15) và cập nhật GiaNhap');
assert_throws(
    fn() => create_import_receipt($pdo, 1, 2, [
        ['MaSach' => 1, 'SoLuong' => 1, 'DonGiaNhap' => 50000],
        ['MaSach' => 1, 'SoLuong' => 2, 'DonGiaNhap' => 50000],
    ]),
    'Không cho nhập trùng sách trong một phiếu'
);

// Test 5: Bán trực tiếp + giữ giá lịch sử
$dhDirect = create_direct_sale($pdo, 2, null, 'TienMat', 'DaThanhToan', [['MaSach' => 1, 'SoLuong' => 3]]);
$ordDirect = $pdo->query("SELECT * FROM DON_HANG WHERE MaDonHang = {$dhDirect}")->fetch();
assert_true(
    $ordDirect['MaKH'] === null
    && (int)$ordDirect['MaNV'] === 2
    && $ordDirect['HinhThucMua'] === 'TrucTiep'
    && (float)$ordDirect['PhiVanChuyen'] === 0.0
    && (float)$ordDirect['TongTien'] === 300000.0
    && $ordDirect['TrangThaiDonHang'] === 'HoanThanh'
    && (int)$ordDirect['DaTruKho'] === 1,
    'Đơn trực tiếp: MaKH NULL, MaNV=2, ship=0, TongTien=300k, HoanThanh, DaTruKho=1'
);
$stockAfterDirect = (int)$pdo->query('SELECT SoLuongTon FROM SACH WHERE MaSach = 1')->fetchColumn();
assert_true($stockAfterDirect === 12, 'Bán trực tiếp trừ kho đúng (15-3=12)');

// Đổi giá sách 1 -> đơn cũ giữ DonGia cũ
$pdo->exec('UPDATE SACH SET GiaBan = 120000 WHERE MaSach = 1');
$oldPrice = (float)$pdo->query("SELECT DonGia FROM CHI_TIET_DON_HANG WHERE MaDonHang = {$dhDirect} AND MaSach = 1")->fetchColumn();
assert_true($oldPrice === 100000.0, 'Đơn cũ giữ nguyên đơn giá tại thời điểm bán');
$pdo->exec('UPDATE SACH SET GiaBan = 100000 WHERE MaSach = 1');

// Test 6: Đặt hàng online -> MaNV NULL, PhiVanChuyen = 30000, chưa trừ kho
$dhOnline1 = place_online_order($pdo, $kh1, 'Nguyễn Văn A', '0911111111', '123 Lê Lợi', 'TienMat');
$ordOn1 = $pdo->query("SELECT * FROM DON_HANG WHERE MaDonHang = {$dhOnline1}")->fetch();
assert_true(
    $ordOn1['MaNV'] === null
    && (float)$ordOn1['PhiVanChuyen'] === 30000.0
    && (float)$ordOn1['TongTien'] === 230000.0
    && $ordOn1['TrangThaiDonHang'] === 'ChoXacNhan'
    && (int)$ordOn1['DaTruKho'] === 0,
    'Đơn online mới đặt: MaNV NULL, ship 30k, TongTien=230k, ChoXacNhan, DaTruKho=0'
);
assert_true((int)$pdo->query('SELECT SoLuongTon FROM SACH WHERE MaSach = 1')->fetchColumn() === 12, 'Đơn ChoXacNhan chưa trừ kho');
assert_true(count(get_cart_items($pdo, $kh1)) === 0, 'Đặt hàng xong xóa chi tiết giỏ hàng');

// Test 7: Khách tự hủy đơn ChoXacNhan & không hủy được DangGiao
cancel_order($pdo, $dhOnline1, 'customer', $kh1);
$ordCanceled = $pdo->query("SELECT * FROM DON_HANG WHERE MaDonHang = {$dhOnline1}")->fetch();
assert_true($ordCanceled['TrangThaiDonHang'] === 'DaHuy' && (int)$ordCanceled['DaTruKho'] === 0, 'Khách hủy đơn ChoXacNhan thành công');
assert_true((int)$pdo->query('SELECT SoLuongTon FROM SACH WHERE MaSach = 1')->fetchColumn() === 12, 'Hủy đơn chưa trừ kho không thay đổi tồn kho');
assert_throws(fn() => cancel_order($pdo, $dhOnline1, 'staff', 2), 'Không cho hủy lặp lại đơn đã hủy');

// Test 8: Xác nhận đơn online & nhân viên hủy đơn DangGiao hoàn kho
add_to_cart($pdo, $kh1, 1, 4);
$dhOnline2 = place_online_order($pdo, $kh1, 'A', '0911', 'HN', 'ChuyenKhoan');
confirm_online_order($pdo, $dhOnline2, 2);
$ordOn2 = $pdo->query("SELECT * FROM DON_HANG WHERE MaDonHang = {$dhOnline2}")->fetch();
assert_true(
    (int)$ordOn2['MaNV'] === 2 && $ordOn2['TrangThaiDonHang'] === 'DangGiao' && (int)$ordOn2['DaTruKho'] === 1,
    'Xác nhận đơn online gán MaNV=2, chuyển DangGiao, DaTruKho=1'
);
assert_true((int)$pdo->query('SELECT SoLuongTon FROM SACH WHERE MaSach = 1')->fetchColumn() === 8, 'Xác nhận đơn trừ kho (12-4=8)');
assert_throws(fn() => cancel_order($pdo, $dhOnline2, 'customer', $kh1), 'Khách KHÔNG được tự hủy đơn DangGiao');

// Nhân viên hủy đơn DangGiao -> hoàn kho
cancel_order($pdo, $dhOnline2, 'staff', 2);
assert_true((int)$pdo->query('SELECT SoLuongTon FROM SACH WHERE MaSach = 1')->fetchColumn() === 12, 'Nhân viên hủy đơn DangGiao hoàn kho đúng (8+4=12)');
assert_true((int)$pdo->query("SELECT DaTruKho FROM DON_HANG WHERE MaDonHang = {$dhOnline2}")->fetchColumn() === 0, 'Sau khi hoàn kho đặt lại DaTruKho=0');
assert_throws(fn() => cancel_order($pdo, $dhOnline2, 'staff', 2), 'Không hoàn kho 2 lần');

// Test 9: Đánh giá chỉ khi đơn HoanThanh + không trùng
add_to_cart($pdo, $kh1, 1, 1);
$dhOnline3 = place_online_order($pdo, $kh1, 'A', '0911', 'HN', 'TienMat');
assert_throws(fn() => submit_review($pdo, $kh1, 1, 5, 'Chưa nhận hàng'), 'Không cho đánh giá khi đơn chưa HoanThanh');
confirm_online_order($pdo, $dhOnline3, 2);
complete_online_order($pdo, $dhOnline3, 2, true);
assert_throws(fn() => cancel_order($pdo, $dhOnline3, 'staff', 2), 'Không cho hủy đơn đã HoanThanh');

$dgId = submit_review($pdo, $kh1, 1, 5, 'Sách rất hay!');
assert_true($dgId > 0, 'Đánh giá thành công sau khi đơn HoanThanh');
assert_throws(fn() => submit_review($pdo, $kh1, 1, 4, 'Đánh giá lại'), 'Không cho đánh giá trùng cùng sách');

// Test 10: Từ chối xác nhận đơn khi không đủ tồn kho
add_to_cart($pdo, $kh1, 3, 2); // sách 3 còn 2
$dhOnline4 = place_online_order($pdo, $kh1, 'A', '0911', 'HN', 'TienMat');
create_direct_sale($pdo, 2, null, 'TienMat', 'DaThanhToan', [['MaSach' => 3, 'SoLuong' => 1]]); // bán trực tiếp mất 1 -> còn 1
assert_throws(fn() => confirm_online_order($pdo, $dhOnline4, 2), 'Không cho xác nhận đơn online khi tồn kho không đủ');

// Test 11: Phân quyền nhân viên & khóa tài khoản nhân viên
$adminUser = login_staff($pdo, 'admin', '123456');
$staffUser = login_staff($pdo, 'staff1', '123456');
assert_true(is_admin($adminUser) === true, 'QuanTriVien có quyền admin');
assert_true(is_admin($staffUser) === false, 'NhanVien không có quyền admin');
$pdo->exec("UPDATE NHAN_VIEN SET TrangThai = 'DaKhoa' WHERE MaNV = 2");
assert_throws(fn() => login_staff($pdo, 'staff1', '123456'), 'Nhân viên bị khóa không đăng nhập được');
$pdo->exec("UPDATE NHAN_VIEN SET TrangThai = 'HoatDong' WHERE MaNV = 2");

// Test 12: Hoàn thành đơn & đánh dấu thanh toán + bảo vệ XSS helper
assert_throws(fn() => complete_online_order($pdo, $dhOnline4, 2, true), 'Không thể hoàn thành đơn chưa chuyển sang DangGiao');
assert_throws(fn() => mark_order_paid($pdo, $dhOnline2), 'Không thể đánh dấu đã thanh toán cho đơn đã hủy');
assert_true(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'Helper e() escape XSS đúng');
assert_true(str_starts_with(book_cover_src(null), 'data:image/svg+xml;utf8,'), 'Sách chưa có ảnh dùng SVG placeholder');

echo "PASSED: {$passed}, FAILED: {$failed}\n";
exit($failed > 0 ? 1 : 0);
