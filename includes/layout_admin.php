<?php
declare(strict_types=1);

/**
 * Giao diện dùng chung cho Trang quản trị (Nhân viên & Quản trị viên).
 */
function render_admin_header(PDO $pdo, string $pageTitle, string $activeMenu = ''): array
{
    $staff = require_staff($pdo);
    $isAdmin = is_admin($staff);
    $flashes = get_flashes();
    ?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — Quản trị Hiệu Sách</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=' . hash_file('crc32b', __DIR__ . '/../assets/css/style.css'))) ?>">
</head>
<body>
<div class="admin-shell">
  <header class="admin-header">
    <a class="admin-brand" href="<?= e(url('admin/index.php')) ?>">Quản Trị Hiệu Sách</a>
    <div class="inline-actions">
      <span class="badge <?= $isAdmin ? 'badge-primary' : 'badge-info' ?>"><?= e(status_label($staff['ChucVu'])) ?></span>
      <span><strong><?= e($staff['HoTen']) ?></strong> (<?= e($staff['TenDangNhap']) ?>)</span>
    </div>
  </header>
  <aside class="admin-sidebar" aria-label="Menu quản trị">
    <a class="admin-nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('admin/index.php')) ?>">Tổng quan</a>
    <a class="admin-nav-link <?= $activeMenu === 'pos' ? 'active' : '' ?>" href="<?= e(url('admin/pos.php')) ?>">Bán hàng trực tiếp</a>
    <a class="admin-nav-link <?= $activeMenu === 'orders' ? 'active' : '' ?>" href="<?= e(url('admin/orders.php')) ?>">Quản lý đơn hàng</a>
    <a class="admin-nav-link <?= $activeMenu === 'imports' ? 'active' : '' ?>" href="<?= e(url('admin/imports.php')) ?>">Nhập sách</a>
    <a class="admin-nav-link <?= $activeMenu === 'books' ? 'active' : '' ?>" href="<?= e(url('admin/books.php')) ?>">Quản lý sách</a>
    <a class="admin-nav-link <?= $activeMenu === 'categories' ? 'active' : '' ?>" href="<?= e(url('admin/categories.php')) ?>">Thể loại</a>
    <a class="admin-nav-link <?= $activeMenu === 'authors' ? 'active' : '' ?>" href="<?= e(url('admin/authors.php')) ?>">Tác giả</a>
    <a class="admin-nav-link <?= $activeMenu === 'suppliers' ? 'active' : '' ?>" href="<?= e(url('admin/suppliers.php')) ?>">Nhà cung cấp</a>
    <a class="admin-nav-link <?= $activeMenu === 'reviews' ? 'active' : '' ?>" href="<?= e(url('admin/reviews.php')) ?>">Đánh giá sách</a>
    <?php if ($isAdmin): ?>
      <a class="admin-nav-link <?= $activeMenu === 'customers' ? 'active' : '' ?>" href="<?= e(url('admin/customers.php')) ?>">Khách hàng (Admin)</a>
      <a class="admin-nav-link <?= $activeMenu === 'employees' ? 'active' : '' ?>" href="<?= e(url('admin/employees.php')) ?>">Nhân viên (Admin)</a>
      <a class="admin-nav-link <?= $activeMenu === 'reports' ? 'active' : '' ?>" href="<?= e(url('admin/reports.php')) ?>">Báo cáo (Admin)</a>
    <?php endif; ?>
    <div class="admin-nav-actions">
      <a class="admin-nav-link" href="<?= e(url('index.php')) ?>">Xem Website khách</a>
      <a class="admin-nav-link" href="<?= e(url('admin/logout.php')) ?>">Đăng xuất</a>
    </div>
  </aside>
  <main class="admin-content">
    <div class="admin-topbar">
      <h1><?= e($pageTitle) ?></h1>
    </div>
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?php
    return $staff;
}

function render_admin_footer(): void
{
    ?>
  </main>
</div>
<script src="<?= e(url('assets/js/app.js?v=' . hash_file('crc32b', __DIR__ . '/../assets/js/app.js'))) ?>" defer></script>
</body>
</html>
    <?php
}
