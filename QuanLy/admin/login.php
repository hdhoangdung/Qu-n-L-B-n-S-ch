<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (current_staff($pdo)) {
    redirect('admin/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        login_staff($pdo, $_POST['TenDangNhap'] ?? '', $_POST['MatKhau'] ?? '');
        set_flash('success', 'Đăng nhập trang quản trị thành công.');
        redirect('admin/index.php');
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$flashes = get_flashes();
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập quản trị — Hiệu Sách Minh Tâm</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<main class="site-main">
  <div class="container">
    <div class="card auth-box" data-reveal="up">
      <h1>Đăng nhập quản trị</h1>
      <p class="text-muted">Dành cho Quản trị viên và Nhân viên hiệu sách.</p>
      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
      <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
      <?php endif; ?>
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
        <div class="inline-actions">
          <button class="btn btn-primary" type="submit">Đăng nhập</button>
          <a class="btn btn-secondary" href="<?= e(url('index.php')) ?>">Về trang bán hàng</a>
        </div>
      </form>
    </div>
  </div>
</main>
<script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
