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
        login_customer($pdo, $_POST['TenDangNhap'] ?? '', $_POST['MatKhau'] ?? '');
        set_flash('success', 'Đăng nhập thành công.');
        redirect('index.php');
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

render_customer_header($pdo, 'Đăng nhập', 'login');
?>
<div class="card auth-box" data-reveal="up">
  <h1>Đăng nhập khách hàng</h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="TenDangNhap">Tên đăng nhập</label>
      <input id="TenDangNhap" name="TenDangNhap" type="text" required autofocus value="<?= e($_POST['TenDangNhap'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label for="MatKhau">Mật khẩu</label>
      <input id="MatKhau" name="MatKhau" type="password" required>
    </div>
    <button class="btn btn-primary" style="width:100%;" type="submit">Đăng nhập</button>
  </form>
  <p class="text-muted" style="margin-top:1rem;">Chưa có tài khoản? <a href="<?= e(url('register.php')) ?>">Đăng ký tại đây</a></p>
</div>
<?php render_customer_footer(); ?>
