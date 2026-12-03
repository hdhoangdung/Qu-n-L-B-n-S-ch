<?php
declare(strict_types=1);

function current_customer(PDO $pdo): ?array
{
    $maKH = $_SESSION['customer_id'] ?? null;
    if (!$maKH) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT MaKH, HoTen, SoDienThoai, TenDangNhap, TrangThai FROM KHACH_HANG WHERE MaKH = ?');
    $stmt->execute([(int)$maKH]);
    $customer = $stmt->fetch();

    if (!$customer || $customer['TrangThai'] !== 'HoatDong') {
        unset($_SESSION['customer_id']);
        return null;
    }

    return $customer;
}

function current_staff(PDO $pdo): ?array
{
    $maNV = $_SESSION['staff_id'] ?? null;
    if (!$maNV) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT MaNV, HoTen, SoDienThoai, TenDangNhap, ChucVu, TrangThai FROM NHAN_VIEN WHERE MaNV = ?');
    $stmt->execute([(int)$maNV]);
    $staff = $stmt->fetch();

    if (!$staff || $staff['TrangThai'] !== 'HoatDong') {
        unset($_SESSION['staff_id']);
        return null;
    }

    return $staff;
}

function is_admin(?array $staff): bool
{
    return $staff !== null && ($staff['ChucVu'] ?? '') === 'QuanTriVien';
}

function require_customer(PDO $pdo): array
{
    $customer = current_customer($pdo);
    if (!$customer) {
        set_flash('warning', 'Vui lòng đăng nhập tài khoản khách hàng đang hoạt động để tiếp tục.');
        redirect('login.php');
    }
    return $customer;
}

function require_staff(PDO $pdo): array
{
    $staff = current_staff($pdo);
    if (!$staff) {
        set_flash('warning', 'Vui lòng đăng nhập trang quản trị.');
        redirect('admin/login.php');
    }
    return $staff;
}

function require_admin(PDO $pdo): array
{
    $staff = require_staff($pdo);
    if (!is_admin($staff)) {
        http_response_code(403);
        require_once __DIR__ . '/layout_admin.php';
        render_admin_header($pdo, 'Không có quyền truy cập', '');
        echo '<div class="card"><div class="alert alert-danger">'
            . 'Chức năng này chỉ dành cho <strong>Quản trị viên</strong>. Tài khoản nhân viên không được phép truy cập.'
            . '</div><a class="btn btn-secondary" href="' . e(url('admin/index.php')) . '">Quay lại trang tổng quan</a></div>';
        render_admin_footer();
        exit;
    }
    return $staff;
}

function login_customer(PDO $pdo, string $username, string $password): array
{
    $stmt = $pdo->prepare('SELECT * FROM KHACH_HANG WHERE TenDangNhap = ?');
    $stmt->execute([trim($username)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['MatKhau'])) {
        throw new RuntimeException('Tên đăng nhập hoặc mật khẩu không đúng.');
    }
    if ($user['TrangThai'] !== 'HoatDong') {
        throw new RuntimeException('Tài khoản khách hàng đã bị khóa. Vui lòng liên hệ cửa hàng.');
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['customer_id'] = (int)$user['MaKH'];

    return $user;
}

function login_staff(PDO $pdo, string $username, string $password): array
{
    $stmt = $pdo->prepare('SELECT * FROM NHAN_VIEN WHERE TenDangNhap = ?');
    $stmt->execute([trim($username)]);
    $staff = $stmt->fetch();

    if (!$staff || !password_verify($password, $staff['MatKhau'])) {
        throw new RuntimeException('Tên đăng nhập hoặc mật khẩu quản trị không đúng.');
    }
    if ($staff['TrangThai'] !== 'HoatDong') {
        throw new RuntimeException('Tài khoản nhân viên đã bị khóa.');
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['staff_id'] = (int)$staff['MaNV'];

    return $staff;
}
