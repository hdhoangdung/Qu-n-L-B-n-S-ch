<?php
declare(strict_types=1);

/**
 * Giao diện dùng chung cho Website khách hàng (phong cách editorial giấy kem & espresso).
 */
function render_customer_header(PDO $pdo, string $pageTitle, string $activeNav = '', bool $isHome = false): void
{
    $customer = current_customer($pdo);
    $cartCount = 0;
    if ($customer) {
        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(ct.SoLuong), 0) FROM GIO_HANG gh JOIN CHI_TIET_GIO_HANG ct ON ct.MaGioHang = gh.MaGioHang WHERE gh.MaKH = ?'
        );
        $stmt->execute([(int)$customer['MaKH']]);
        $cartCount = (int)$stmt->fetchColumn();
    }
    $flashes = get_flashes();
    ?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — Hiệu Sách Minh Tâm</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=' . hash_file('crc32b', __DIR__ . '/../assets/css/style.css'))) ?>">
</head>
<body class="customer-site<?= $isHome ? ' customer-home' : '' ?>">
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= e(url('index.php')) ?>">
      <span class="brand-mark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
      </span>
      <span>Minh Tâm</span>
    </a>

    <button class="mobile-toggle" type="button" data-nav-toggle aria-expanded="false" aria-label="Mở menu">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>

    <nav class="nav-links" data-nav-menu aria-label="Điều hướng chính">
      <a class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Tủ sách</a>
      <?php if ($customer): ?>
        <button class="nav-link cart-open-button <?= $activeNav === 'cart' ? 'active' : '' ?>" type="button" data-cart-open data-cart-url="<?= e(url('cart.php')) ?>" aria-controls="cart-drawer" aria-expanded="false">
          Giỏ hàng <span class="cart-count"><?= $cartCount ?></span>
        </button>
        <a class="nav-link <?= $activeNav === 'orders' ? 'active' : '' ?>" href="<?= e(url('orders.php')) ?>">Đơn hàng</a>
        <span class="text-muted" style="padding:0 0.45rem;">Xin chào, <strong><?= e($customer['HoTen']) ?></strong></span>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('logout.php')) ?>">Đăng xuất</a>
      <?php else: ?>
        <a class="nav-link <?= $activeNav === 'login' ? 'active' : '' ?>" href="<?= e(url('login.php')) ?>">Đăng nhập</a>
        <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Đăng ký</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="site-main <?= $isHome ? 'site-main--home' : '' ?>">
  <?php if (!$isHome): ?>
    <div class="container">
      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
  <?php else: ?>
    <?php if (!empty($flashes)): ?>
      <div class="container" style="padding-top:1rem;">
        <?php foreach ($flashes as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
    <?php
}

function render_customer_footer(bool $isHome = false): void
{
    if (!$isHome) {
        echo '</div>';
    }
    ?>
</main>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <h3>Hiệu Sách Minh Tâm</h3>
        <p style="margin:0;max-width:320px;line-height:1.6;">
          Không gian sách chọn lọc phục vụ bạn đọc trực tiếp tại quầy và đặt hàng trực tuyến với tồn kho đồng bộ theo thời gian thực.
        </p>
      </div>
      <div>
        <h4>Khách hàng</h4>
        <ul class="footer-list">
          <li><a href="<?= e(url('index.php')) ?>">Tủ sách chọn lọc</a></li>
          <li><a href="<?= e(url('cart.php')) ?>">Giỏ hàng</a></li>
          <li><a href="<?= e(url('orders.php')) ?>">Tra cứu đơn hàng</a></li>
          <li><a href="<?= e(url('register.php')) ?>">Đăng ký thành viên</a></li>
        </ul>
      </div>
      <div>
        <h4>Khám phá</h4>
        <ul class="footer-list">
          <li><a href="<?= e(url('index.php#hoi-dap')) ?>">Câu hỏi thường gặp</a></li>
          <li><a href="<?= e(url('index.php#ve-hieu-sach')) ?>">Về hiệu sách</a></li>
        </ul>
      </div>
      <div>
        <h4>Chính sách giao hàng</h4>
        <p style="margin:0 0 0.5rem;">Phí giao hàng Online đồng giá:</p>
        <p style="font-family:var(--font-heading);font-size:1.35rem;color:#FFFFFF;margin:0;">30.000 ₫ / đơn</p>
        <p style="margin:0.5rem 0 0;font-size:0.85rem;">Hỗ trợ Tiền mặt (COD) và Chuyển khoản.</p>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> Hiệu Sách Minh Tâm. Hệ thống Quản lý Bán Sách.</span>
      <span>Bán trực tiếp &amp; Online trên cùng một kho sách</span>
    </div>
  </div>
</footer>
<button class="cart-backdrop" type="button" data-cart-close data-cart-backdrop aria-label="Đóng giỏ hàng" tabindex="-1"></button>
<aside class="cart-drawer" id="cart-drawer" data-cart-drawer data-csrf="<?= e(csrf_token()) ?>" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title" aria-hidden="true" inert>
  <div class="cart-drawer-header">
    <div>
      <span class="eyebrow">Hiệu sách Minh Tâm</span>
      <h2 id="cart-drawer-title">Giỏ hàng của bạn</h2>
    </div>
    <button class="cart-drawer-close" type="button" data-cart-close aria-label="Đóng giỏ hàng">×</button>
  </div>
  <p class="cart-drawer-status" data-cart-status role="status" aria-live="polite"></p>
  <div class="cart-drawer-content" data-cart-content>
    <p class="text-muted">Đang tải giỏ hàng…</p>
  </div>
  <div class="cart-drawer-footer" data-cart-footer></div>
</aside>
<script src="<?= e(url('assets/js/app.js?v=' . hash_file('crc32b', __DIR__ . '/../assets/js/app.js'))) ?>" defer></script>
</body>
</html>
    <?php
}
