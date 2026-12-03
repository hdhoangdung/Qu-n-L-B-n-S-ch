<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_vnd(float|int|string $amount): string
{
    return number_format((float)$amount, 0, ',', '.') . ' ₫';
}

function app_root_path(): string
{
    return dirname(__DIR__);
}

/**
 * Tự động xác định base URL theo vị trí project (ví dụ /quan-ly-ban-sach hoặc '').
 */
function app_base_url(): string
{
    static $baseUrl = null;
    if ($baseUrl !== null) {
        return $baseUrl;
    }

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(app_root_path());

    if ($docRoot && $appRoot) {
        $docNorm = str_replace('\\', '/', $docRoot);
        $appNorm = str_replace('\\', '/', $appRoot);
        if (str_starts_with($appNorm, $docNorm)) {
            $rel = substr($appNorm, strlen($docNorm));
            $rel = rtrim($rel, '/');
            $segments = array_filter(explode('/', ltrim($rel, '/')), static fn($s) => $s !== '');
            $baseUrl = $segments ? '/' . implode('/', array_map('rawurlencode', $segments)) : '';
            return $baseUrl;
        }
    }

    $baseUrl = '';
    return $baseUrl;
}

function url(string $path = ''): string
{
    $base = app_base_url();
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $clean;
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') || str_starts_with($path, '/') ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['_csrf_token'] ?? '';
    $expected = $_SESSION['_csrf_token'] ?? '';
    if (!is_string($submitted) || $expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        exit('Phiên làm việc không hợp lệ (CSRF). Vui lòng tải lại trang và thử lại.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

function status_label(string $code): string
{
    static $map = [
        'DangKinhDoanh' => 'Đang kinh doanh',
        'NgungKinhDoanh' => 'Ngừng kinh doanh',
        'HoatDong' => 'Hoạt động',
        'DaKhoa' => 'Đã khóa',
        'QuanTriVien' => 'Quản trị viên',
        'NhanVien' => 'Nhân viên',
        'TrucTiep' => 'Bán trực tiếp',
        'Online' => 'Đơn Online',
        'ChoXacNhan' => 'Chờ xác nhận',
        'DangGiao' => 'Đang giao',
        'HoanThanh' => 'Hoàn thành',
        'DaHuy' => 'Đã hủy',
        'ChuaThanhToan' => 'Chưa thanh toán',
        'DaThanhToan' => 'Đã thanh toán',
        'TienMat' => 'Tiền mặt',
        'ChuyenKhoan' => 'Chuyển khoản',
    ];
    return $map[$code] ?? $code;
}

function status_badge_class(string $code): string
{
    static $map = [
        'DangKinhDoanh' => 'badge-success',
        'NgungKinhDoanh' => 'badge-muted',
        'HoatDong' => 'badge-success',
        'DaKhoa' => 'badge-danger',
        'QuanTriVien' => 'badge-primary',
        'NhanVien' => 'badge-info',
        'TrucTiep' => 'badge-info',
        'Online' => 'badge-primary',
        'ChoXacNhan' => 'badge-warning',
        'DangGiao' => 'badge-info',
        'HoanThanh' => 'badge-success',
        'DaHuy' => 'badge-danger',
        'ChuaThanhToan' => 'badge-warning',
        'DaThanhToan' => 'badge-success',
    ];
    return $map[$code] ?? 'badge-muted';
}

function book_cover_src(?string $hinhAnh): string
{
    $hinhAnh = trim((string)$hinhAnh);
    if ($hinhAnh !== '') {
        if (str_starts_with($hinhAnh, 'http://') || str_starts_with($hinhAnh, 'https://')) {
            return $hinhAnh;
        }
        return url('uploads/books/' . ltrim($hinhAnh, '/'));
    }

    // SVG placeholder phong cách editorial giấy kem & nâu espresso
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 240" fill="none">'
        . '<rect width="320" height="240" fill="#EBE3D4"/>'
        . '<rect x="86" y="34" width="148" height="172" rx="8" fill="#FEFAF2" stroke="#50382C" stroke-width="2"/>'
        . '<rect x="98" y="34" width="12" height="172" fill="#50382C" opacity="0.18"/>'
        . '<path d="M126 78h82M126 98h64M126 118h74" stroke="#50382C" stroke-width="2.5" stroke-linecap="round"/>'
        . '<circle cx="167" cy="158" r="18" fill="#F4EFE5" stroke="#50382C" stroke-width="1.8"/>'
        . '<path d="M161 158l4 4 8-8" stroke="#50382C" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>';
    return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
}

/**
 * Tải lên ảnh bìa sách an toàn (kiểm tra MIME thực, kích thước <= 2MB).
 */
function upload_book_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Tải ảnh lên thất bại.');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Ảnh bìa vượt quá dung lượng tối đa 2MB.');
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Tệp tải lên không hợp lệ.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WebP.');
    }

    $uploadDir = app_root_path() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'books';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
    }

    $filename = 'book_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $dest = $uploadDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmpPath, $dest)) {
        throw new RuntimeException('Không thể lưu tệp ảnh lên máy chủ.');
    }

    return $filename;
}
