<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout_customer.php';

if (current_customer($pdo)) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $maKH = register_customer(
            $pdo,
            $_POST['HoTen'] ?? '',
            $_POST['SoDienThoai'] ?? '',
            $_POST['TenDangNhap'] ?? '',
            $_POST['MatKhau'] ?? ''
        );
        session_regenerate_id(true);
        $_SESSION['customer_id'] = $maKH;
        set_flash('success', 'Đăng ký tài khoản thành công! Chào mừng bạn đến với Hiệu Sách Minh Tâm.');
        redirect('index.php');
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

render_customer_header($pdo, 'Đăng ký tài khoản', 'register');
?>
<div class="card auth-box" data-reveal="up">
  <h1>Đăng ký tài khoản khách hàng</h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="HoTen">Họ và tên</label>
      <input id="HoTen" name="HoTen" type="text" required value="<?= e($_POST['HoTen'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label for="SoDienThoai">Số điện thoại</label>
      <input id="SoDienThoai" name="SoDienThoai" type="tel" required value="<?= e($_POST['SoDienThoai'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label for="TenDangNhap">Tên đăng nhập</label>
      <input id="TenDangNhap" name="TenDangNhap" type="text" required maxlength="50" value="<?= e($_POST['TenDangNhap'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label for="MatKhau">Mật khẩu (tối thiểu 6 ký tự)</label>
      <input id="MatKhau" name="MatKhau" type="password" required minlength="6">
    </div>
    <button class="btn btn-primary" style="width:100%;" type="submit">Đăng ký</button>
  </form>
  <p class="text-muted" style="margin-top:1rem;">Đã có tài khoản? <a href="<?= e(url('login.php')) ?>">Đăng nhập ngay</a></p>
</div>
<?php render_customer_footer(); ?>
