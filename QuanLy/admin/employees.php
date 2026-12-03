<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

$admin = require_admin($pdo);
$staff = render_admin_header($pdo, 'Quản lý nhân viên & phân quyền', 'employees');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create' || $action === 'update') {
            $hoTen = trim($_POST['HoTen'] ?? '');
            $sdt = trim($_POST['SoDienThoai'] ?? '');
            $username = trim($_POST['TenDangNhap'] ?? '');
            $password = $_POST['MatKhau'] ?? '';
            $chucVu = $_POST['ChucVu'] ?? 'NhanVien';
            $trangThai = $_POST['TrangThai'] ?? 'HoatDong';

            if ($hoTen === '' || $sdt === '' || $username === '') {
                throw new RuntimeException('Vui lòng nhập đầy đủ họ tên, SĐT và tên đăng nhập.');
            }
            if (!in_array($chucVu, ['QuanTriVien', 'NhanVien'], true) || !in_array($trangThai, ['HoatDong', 'DaKhoa'], true)) {
                throw new RuntimeException('Chức vụ hoặc trạng thái không hợp lệ.');
            }

            if ($action === 'create') {
                if (strlen($password) < 6) {
                    throw new RuntimeException('Mật khẩu phải có ít nhất 6 ký tự.');
                }
                if (is_username_taken($pdo, $username)) {
                    throw new RuntimeException('Tên đăng nhập đã tồn tại trong hệ thống.');
                }
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $pdo->prepare(
                    'INSERT INTO NHAN_VIEN (HoTen, SoDienThoai, TenDangNhap, MatKhau, ChucVu, TrangThai) VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([$hoTen, $sdt, $username, $hash, $chucVu, $trangThai]);
                set_flash('success', 'Đã thêm nhân viên mới.');
            } else {
                $id = (int)($_POST['MaNV'] ?? 0);
                if ($id === (int)$admin['MaNV'] && ($trangThai !== 'HoatDong' || $chucVu !== 'QuanTriVien')) {
                    throw new RuntimeException('Không thể tự khóa hoặc hạ quyền tài khoản Quản trị viên đang đăng nhập.');
                }
                if (is_username_taken($pdo, $username, 'NHAN_VIEN', $id)) {
                    throw new RuntimeException('Tên đăng nhập đã tồn tại ở tài khoản khác.');
                }
                if ($password !== '') {
                    if (strlen($password) < 6) {
                        throw new RuntimeException('Mật khẩu mới phải có ít nhất 6 ký tự.');
                    }
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $pdo->prepare(
                        'UPDATE NHAN_VIEN SET HoTen=?, SoDienThoai=?, TenDangNhap=?, MatKhau=?, ChucVu=?, TrangThai=? WHERE MaNV=?'
                    )->execute([$hoTen, $sdt, $username, $hash, $chucVu, $trangThai, $id]);
                } else {
                    $pdo->prepare(
                        'UPDATE NHAN_VIEN SET HoTen=?, SoDienThoai=?, TenDangNhap=?, ChucVu=?, TrangThai=? WHERE MaNV=?'
                    )->execute([$hoTen, $sdt, $username, $chucVu, $trangThai, $id]);
                }
                set_flash('success', 'Đã cập nhật thông tin nhân viên.');
            }
        }
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect('admin/employees.php');
}

$employees = $pdo->query('SELECT MaNV, HoTen, SoDienThoai, TenDangNhap, ChucVu, TrangThai FROM NHAN_VIEN ORDER BY MaNV DESC')->fetchAll();

$editRow = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT MaNV, HoTen, SoDienThoai, TenDangNhap, ChucVu, TrangThai FROM NHAN_VIEN WHERE MaNV = ?');
    $st->execute([(int)$_GET['edit']]);
    $editRow = $st->fetch() ?: null;
}
?>
<div class="card">
  <h2><?= $editRow ? 'Sửa nhân viên #' . (int)$editRow['MaNV'] : 'Thêm nhân viên mới' ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
    <?php if ($editRow): ?><input type="hidden" name="MaNV" value="<?= (int)$editRow['MaNV'] ?>"><?php endif; ?>

    <div class="form-grid">
      <div class="form-group">
        <label for="HoTen">Họ tên</label>
        <input id="HoTen" name="HoTen" type="text" required value="<?= e($editRow['HoTen'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="SoDienThoai">Số điện thoại</label>
        <input id="SoDienThoai" name="SoDienThoai" type="tel" required value="<?= e($editRow['SoDienThoai'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="TenDangNhap">Tên đăng nhập</label>
        <input id="TenDangNhap" name="TenDangNhap" type="text" required value="<?= e($editRow['TenDangNhap'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="MatKhau">Mật khẩu <?= $editRow ? '' : '' ?></label>
        <input id="MatKhau" name="MatKhau" type="password" <?= $editRow ? '' : 'required' ?> minlength="6">
      </div>
      <div class="form-group">
        <label for="ChucVu">Chức vụ</label>
        <select id="ChucVu" name="ChucVu">
          <option value="NhanVien" <?= (($editRow['ChucVu'] ?? '') === 'NhanVien') ? 'selected' : '' ?>>Nhân viên</option>
          <option value="QuanTriVien" <?= (($editRow['ChucVu'] ?? '') === 'QuanTriVien') ? 'selected' : '' ?>>Quản trị viên</option>
        </select>
      </div>
      <div class="form-group">
        <label for="TrangThai">Trạng thái</label>
        <select id="TrangThai" name="TrangThai">
          <option value="HoatDong" <?= (($editRow['TrangThai'] ?? 'HoatDong') === 'HoatDong') ? 'selected' : '' ?>>Hoạt động</option>
          <option value="DaKhoa" <?= (($editRow['TrangThai'] ?? '') === 'DaKhoa') ? 'selected' : '' ?>>Đã khóa</option>
        </select>
      </div>
    </div>
    <div class="inline-actions">
      <button class="btn btn-primary" type="submit"><?= $editRow ? 'Lưu thay đổi' : 'Thêm nhân viên' ?></button>
      <?php if ($editRow): ?><a class="btn btn-secondary" href="<?= e(url('admin/employees.php')) ?>">Hủy</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="card">
  <h2>Danh sách nhân viên</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã</th><th>Họ tên</th><th>Điện thoại</th><th>Tên đăng nhập</th><th>Chức vụ</th><th>Trạng thái</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($employees as $emp): ?>
        <tr>
          <td>#<?= (int)$emp['MaNV'] ?></td>
          <td><strong><?= e($emp['HoTen']) ?></strong></td>
          <td><?= e($emp['SoDienThoai']) ?></td>
          <td><?= e($emp['TenDangNhap']) ?></td>
          <td><span class="badge <?= e(status_badge_class($emp['ChucVu'])) ?>"><?= e(status_label($emp['ChucVu'])) ?></span></td>
          <td><span class="badge <?= e(status_badge_class($emp['TrangThai'])) ?>"><?= e(status_label($emp['TrangThai'])) ?></span></td>
          <td><a class="btn btn-secondary btn-sm" href="<?= e(url('admin/employees.php?edit=' . (int)$emp['MaNV'])) ?>">Sửa</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_admin_footer(); ?>
