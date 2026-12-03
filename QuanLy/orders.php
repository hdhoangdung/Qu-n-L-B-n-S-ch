<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout_customer.php';

$customer = require_customer($pdo);
$maKH = (int)$customer['MaKH'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    verify_csrf();
    $maDon = (int)($_POST['MaDonHang'] ?? 0);
    try {
        cancel_order($pdo, $maDon, 'customer', $maKH);
        set_flash('success', "Đã hủy đơn hàng #{$maDon}.");
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect('orders.php?view=' . $maDon);
}

$viewOrder = null;
$viewDetails = [];
if (isset($_GET['view'])) {
    $st = $pdo->prepare('SELECT * FROM DON_HANG WHERE MaDonHang = ? AND MaKH = ?');
    $st->execute([(int)$_GET['view'], $maKH]);
    $viewOrder = $st->fetch() ?: null;
    if ($viewOrder) {
        $stD = $pdo->prepare(
            'SELECT ct.*, s.TenSach FROM CHI_TIET_DON_HANG ct JOIN SACH s ON s.MaSach = ct.MaSach WHERE ct.MaDonHang = ?'
        );
        $stD->execute([(int)$viewOrder['MaDonHang']]);
        $viewDetails = $stD->fetchAll();
    }
}

$stmt = $pdo->prepare('SELECT * FROM DON_HANG WHERE MaKH = ? ORDER BY MaDonHang DESC');
$stmt->execute([$maKH]);
$orders = $stmt->fetchAll();

render_customer_header($pdo, 'Đơn hàng của tôi', 'orders');
?>
<h1>Lịch sử đơn hàng của tôi</h1>

<?php if ($viewOrder): ?>
<div class="card" data-reveal="up">
  <div class="flex-between" style="margin-bottom:0.75rem;">
    <h2>Chi tiết đơn #<?= (int)$viewOrder['MaDonHang'] ?></h2>
    <a class="btn btn-secondary btn-sm" href="<?= e(url('orders.php')) ?>">Đóng</a>
  </div>
  <p>
    <strong>Trạng thái:</strong> <span class="badge <?= e(status_badge_class($viewOrder['TrangThaiDonHang'])) ?>"><?= e(status_label($viewOrder['TrangThaiDonHang'])) ?></span>
    • <strong>Thanh toán:</strong> <?= e(status_label($viewOrder['PhuongThucThanhToan'])) ?> (<span class="badge <?= e(status_badge_class($viewOrder['TrangThaiThanhToan'])) ?>"><?= e(status_label($viewOrder['TrangThaiThanhToan'])) ?></span>)
    • <strong>Ngày đặt:</strong> <?= e($viewOrder['NgayDat']) ?>
  </p>
  <?php if ($viewOrder['HinhThucMua'] === 'Online'): ?>
    <p class="text-muted">Người nhận: <?= e($viewOrder['TenNguoiNhan']) ?> (<?= e($viewOrder['SDTNguoiNhan']) ?>) — <?= e($viewOrder['DiaChiGiaoHang']) ?></p>
  <?php endif; ?>

  <div class="table-wrap" style="margin:0.75rem 0;">
    <table>
      <thead><tr><th>Sách</th><th class="text-right">Đơn giá</th><th class="text-right">SL</th><th class="text-right">Thành tiền</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($viewDetails as $d): ?>
        <tr>
          <td><a href="<?= e(url('book.php?id=' . (int)$d['MaSach'])) ?>"><?= e($d['TenSach']) ?></a></td>
          <td class="text-right"><?= e(format_vnd($d['DonGia'])) ?></td>
          <td class="text-right"><?= (int)$d['SoLuong'] ?></td>
          <td class="text-right"><strong><?= e(format_vnd((int)$d['SoLuong'] * (float)$d['DonGia'])) ?></strong></td>
          <td class="text-right">
            <?php if ($viewOrder['TrangThaiDonHang'] === 'HoanThanh'): ?>
              <a class="btn btn-secondary btn-sm" href="<?= e(url('book.php?id=' . (int)$d['MaSach'])) ?>">Đánh giá</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><th colspan="3" class="text-right">Phí vận chuyển</th><th class="text-right"><?= e(format_vnd($viewOrder['PhiVanChuyen'])) ?></th><th></th></tr>
        <tr><th colspan="3" class="text-right">Tổng tiền</th><th class="text-right"><?= e(format_vnd($viewOrder['TongTien'])) ?></th><th></th></tr>
      </tfoot>
    </table>
  </div>

  <?php if ($viewOrder['TrangThaiDonHang'] === 'ChoXacNhan'): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="cancel">
      <input type="hidden" name="MaDonHang" value="<?= (int)$viewOrder['MaDonHang'] ?>">
      <button class="btn btn-danger" type="submit" data-confirm="Bạn chắc chắn muốn hủy đơn hàng này?">Hủy đơn hàng</button>
    </form>
  <?php elseif ($viewOrder['TrangThaiDonHang'] === 'DangGiao'): ?>
    <p class="text-muted">Đơn đang giao hàng. Nếu cần hủy đơn, vui lòng liên hệ nhân viên cửa hàng để được hỗ trợ.</p>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="card" data-reveal="up">
  <?php if (empty($orders)): ?>
    <p class="text-muted">Bạn chưa có đơn hàng nào.</p>
    <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Mua sắm ngay</a>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Mã đơn</th><th>Hình thức</th><th>Ngày đặt</th><th class="text-right">Tổng tiền</th><th>Trạng thái</th><th>Thanh toán</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td>#<?= (int)$o['MaDonHang'] ?></td>
            <td><?= e(status_label($o['HinhThucMua'])) ?></td>
            <td><?= e($o['NgayDat']) ?></td>
            <td class="text-right"><strong><?= e(format_vnd($o['TongTien'])) ?></strong></td>
            <td><span class="badge <?= e(status_badge_class($o['TrangThaiDonHang'])) ?>"><?= e(status_label($o['TrangThaiDonHang'])) ?></span></td>
            <td><span class="badge <?= e(status_badge_class($o['TrangThaiThanhToan'])) ?>"><?= e(status_label($o['TrangThaiThanhToan'])) ?></span></td>
            <td>
              <div class="inline-actions">
                <a class="btn btn-secondary btn-sm" href="<?= e(url('orders.php?view=' . (int)$o['MaDonHang'])) ?>">Chi tiết</a>
                <?php if ($o['TrangThaiDonHang'] === 'ChoXacNhan'): ?>
                  <form method="post" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="MaDonHang" value="<?= (int)$o['MaDonHang'] ?>">
                    <button class="btn btn-danger btn-sm" type="submit" data-confirm="Hủy đơn #<?= (int)$o['MaDonHang'] ?>?">Hủy</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php render_customer_footer(); ?>
