<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

$staff = render_admin_header($pdo, 'Tổng quan hệ thống', 'dashboard');
$isAdmin = is_admin($staff);

$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM DON_HANG WHERE TrangThaiDonHang = 'ChoXacNhan'")->fetchColumn();
$shippingCount = (int)$pdo->query("SELECT COUNT(*) FROM DON_HANG WHERE TrangThaiDonHang = 'DangGiao'")->fetchColumn();
$activeBooks = (int)$pdo->query("SELECT COUNT(*) FROM SACH WHERE TrangThai = 'DangKinhDoanh'")->fetchColumn();
$lowStockBooks = $pdo->query("SELECT MaSach, TenSach, SoLuongTon FROM SACH WHERE TrangThai = 'DangKinhDoanh' AND SoLuongTon <= 5 ORDER BY SoLuongTon ASC LIMIT 10")->fetchAll();

$todayRevenue = 0.0;
if ($isAdmin) {
    $todayRevenue = (float)$pdo->query(
        "SELECT COALESCE(SUM(TongTien), 0) FROM DON_HANG WHERE TrangThaiDonHang = 'HoanThanh' AND TrangThaiThanhToan = 'DaThanhToan' AND DATE(NgayDat) = CURDATE()"
    )->fetchColumn();
}

$pendingOrders = $pdo->query(
    "SELECT dh.MaDonHang, dh.NgayDat, dh.TongTien, dh.TenNguoiNhan, dh.SDTNguoiNhan
     FROM DON_HANG dh
     WHERE dh.TrangThaiDonHang = 'ChoXacNhan'
     ORDER BY dh.NgayDat ASC
     LIMIT 10"
)->fetchAll();
?>
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Đơn online chờ xác nhận</div>
    <div class="stat-value"><?= $pendingCount ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Đơn đang giao</div>
    <div class="stat-value"><?= $shippingCount ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Đầu sách đang kinh doanh</div>
    <div class="stat-value"><?= $activeBooks ?></div>
  </div>
  <?php if ($isAdmin): ?>
  <div class="stat-card">
    <div class="stat-label">Doanh thu đã thu hôm nay</div>
    <div class="stat-value"><?= e(format_vnd($todayRevenue)) ?></div>
  </div>
  <?php endif; ?>
</div>

<div class="form-grid">
  <section class="card">
    <div class="flex-between" style="margin-bottom:0.75rem;">
      <h2>Đơn chờ xác nhận mới nhất</h2>
      <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/orders.php?status=ChoXacNhan')) ?>">Xem tất cả</a>
    </div>
    <?php if (empty($pendingOrders)): ?>
      <p class="text-muted">Hiện không có đơn online nào chờ xác nhận.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Mã đơn</th><th>Người nhận</th><th>Ngày đặt</th><th class="text-right">Tổng tiền</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($pendingOrders as $o): ?>
            <tr>
              <td>#<?= (int)$o['MaDonHang'] ?></td>
              <td><?= e($o['TenNguoiNhan']) ?><br><span class="text-muted"><?= e($o['SDTNguoiNhan']) ?></span></td>
              <td><?= e($o['NgayDat']) ?></td>
              <td class="text-right"><?= e(format_vnd($o['TongTien'])) ?></td>
              <td><a class="btn btn-primary btn-sm" href="<?= e(url('admin/orders.php?view=' . (int)$o['MaDonHang'])) ?>">Xử lý</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="flex-between" style="margin-bottom:0.75rem;">
      <h2>Sách sắp hết hàng (tồn ≤ 5)</h2>
      <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/imports.php')) ?>">Nhập thêm</a>
    </div>
    <?php if (empty($lowStockBooks)): ?>
      <p class="text-muted">Tất cả đầu sách đang có tồn kho ổn định.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Mã</th><th>Tên sách</th><th class="text-right">Tồn kho</th></tr></thead>
          <tbody>
          <?php foreach ($lowStockBooks as $b): ?>
            <tr>
              <td>#<?= (int)$b['MaSach'] ?></td>
              <td><?= e($b['TenSach']) ?></td>
              <td class="text-right"><span class="badge <?= (int)$b['SoLuongTon'] === 0 ? 'badge-danger' : 'badge-warning' ?>"><?= (int)$b['SoLuongTon'] ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php render_admin_footer(); ?>
