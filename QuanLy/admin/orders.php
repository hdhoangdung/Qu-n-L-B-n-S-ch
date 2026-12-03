<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

$staff = render_admin_header($pdo, 'Quản lý đơn hàng', 'orders');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $maDon = (int)($_POST['MaDonHang'] ?? 0);
    try {
        if ($action === 'confirm') {
            confirm_online_order($pdo, $maDon, (int)$staff['MaNV']);
            set_flash('success', "Đã xác nhận đơn #{$maDon}, trừ tồn kho và chuyển sang Đang giao.");
        } elseif ($action === 'complete') {
            $markPaid = ($_POST['mark_paid'] ?? '1') === '1';
            complete_online_order($pdo, $maDon, (int)$staff['MaNV'], $markPaid);
            set_flash('success', "Đã hoàn thành đơn hàng #{$maDon}.");
        } elseif ($action === 'mark_paid') {
            mark_order_paid($pdo, $maDon);
            set_flash('success', "Đã cập nhật đơn #{$maDon} thành Đã thanh toán.");
        } elseif ($action === 'cancel') {
            cancel_order($pdo, $maDon, 'staff', (int)$staff['MaNV']);
            set_flash('success', "Đã hủy đơn #{$maDon} và hoàn kho (nếu đơn đã trừ kho).");
        }
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect('admin/orders.php?view=' . $maDon);
}

$viewOrder = null;
$viewDetails = [];
if (isset($_GET['view'])) {
    $st = $pdo->prepare(
        'SELECT dh.*, kh.HoTen AS TenKhachHang, nv.HoTen AS TenNhanVien
         FROM DON_HANG dh
         LEFT JOIN KHACH_HANG kh ON kh.MaKH = dh.MaKH
         LEFT JOIN NHAN_VIEN nv ON nv.MaNV = dh.MaNV
         WHERE dh.MaDonHang = ?'
    );
    $st->execute([(int)$_GET['view']]);
    $viewOrder = $st->fetch() ?: null;
    if ($viewOrder) {
        $stD = $pdo->prepare(
            'SELECT ct.*, s.TenSach, s.SoLuongTon FROM CHI_TIET_DON_HANG ct JOIN SACH s ON s.MaSach = ct.MaSach WHERE ct.MaDonHang = ?'
        );
        $stD->execute([(int)$viewOrder['MaDonHang']]);
        $viewDetails = $stD->fetchAll();
    }
}

$statusFilter = $_GET['status'] ?? '';
$channelFilter = $_GET['channel'] ?? '';
$sql = 'SELECT dh.*, kh.HoTen AS TenKhachHang, nv.HoTen AS TenNhanVien
        FROM DON_HANG dh
        LEFT JOIN KHACH_HANG kh ON kh.MaKH = dh.MaKH
        LEFT JOIN NHAN_VIEN nv ON nv.MaNV = dh.MaNV
        WHERE 1=1';
$params = [];
if (in_array($statusFilter, ['ChoXacNhan', 'DangGiao', 'HoanThanh', 'DaHuy'], true)) {
    $sql .= ' AND dh.TrangThaiDonHang = ?';
    $params[] = $statusFilter;
}
if (in_array($channelFilter, ['Online', 'TrucTiep'], true)) {
    $sql .= ' AND dh.HinhThucMua = ?';
    $params[] = $channelFilter;
}
$sql .= ' ORDER BY dh.MaDonHang DESC LIMIT 100';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>
<?php if ($viewOrder): ?>
<div class="card">
  <div class="flex-between" style="margin-bottom:0.75rem;">
    <h2>Chi tiết đơn hàng #<?= (int)$viewOrder['MaDonHang'] ?></h2>
    <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/orders.php')) ?>">Đóng</a>
  </div>
  <div class="form-grid" style="margin-bottom:1rem;">
    <div>
      <p><strong>Hình thức:</strong> <span class="badge <?= e(status_badge_class($viewOrder['HinhThucMua'])) ?>"><?= e(status_label($viewOrder['HinhThucMua'])) ?></span></p>
      <p><strong>Trạng thái đơn:</strong> <span class="badge <?= e(status_badge_class($viewOrder['TrangThaiDonHang'])) ?>"><?= e(status_label($viewOrder['TrangThaiDonHang'])) ?></span></p>
      <p><strong>Thanh toán:</strong> <?= e(status_label($viewOrder['PhuongThucThanhToan'])) ?> — <span class="badge <?= e(status_badge_class($viewOrder['TrangThaiThanhToan'])) ?>"><?= e(status_label($viewOrder['TrangThaiThanhToan'])) ?></span></p>
      <p><strong>Đã trừ kho:</strong> <?= (int)$viewOrder['DaTruKho'] === 1 ? 'Có' : 'Chưa' ?></p>
    </div>
    <div>
      <p><strong>Khách hàng:</strong> <?= e($viewOrder['TenKhachHang'] ?? 'Khách vãng lai') ?></p>
      <p><strong>Nhân viên phụ trách:</strong> <?= e($viewOrder['TenNhanVien'] ?? 'Chưa tiếp nhận') ?></p>
      <p><strong>Ngày đặt:</strong> <?= e($viewOrder['NgayDat']) ?></p>
      <?php if ($viewOrder['HinhThucMua'] === 'Online'): ?>
        <p><strong>Giao tới:</strong> <?= e($viewOrder['TenNguoiNhan']) ?> (<?= e($viewOrder['SDTNguoiNhan']) ?>) — <?= e($viewOrder['DiaChiGiaoHang']) ?></p>
      <?php endif; ?>
    </div>
  </div>

  <div class="table-wrap" style="margin-bottom:1rem;">
    <table>
      <thead><tr><th>Sách</th><th class="text-right">Đơn giá</th><th class="text-right">SL</th><th class="text-right">Tồn hiện tại</th><th class="text-right">Thành tiền</th></tr></thead>
      <tbody>
      <?php foreach ($viewDetails as $d): ?>
        <tr>
          <td><?= e($d['TenSach']) ?></td>
          <td class="text-right"><?= e(format_vnd($d['DonGia'])) ?></td>
          <td class="text-right"><?= (int)$d['SoLuong'] ?></td>
          <td class="text-right"><?= (int)$d['SoLuongTon'] ?></td>
          <td class="text-right"><strong><?= e(format_vnd((int)$d['SoLuong'] * (float)$d['DonGia'])) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><th colspan="4" class="text-right">Phí vận chuyển</th><th class="text-right"><?= e(format_vnd($viewOrder['PhiVanChuyen'])) ?></th></tr>
        <tr><th colspan="4" class="text-right">Tổng tiền</th><th class="text-right"><?= e(format_vnd($viewOrder['TongTien'])) ?></th></tr>
      </tfoot>
    </table>
  </div>

  <div class="inline-actions">
    <?php if ($viewOrder['TrangThaiDonHang'] === 'ChoXacNhan'): ?>
      <form method="post" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="confirm">
        <input type="hidden" name="MaDonHang" value="<?= (int)$viewOrder['MaDonHang'] ?>">
        <button class="btn btn-primary" type="submit" data-confirm="Xác nhận đơn, gán bạn phụ trách và trừ tồn kho?">Xác nhận &amp; Giao hàng</button>
      </form>
    <?php endif; ?>
    <?php if ($viewOrder['TrangThaiDonHang'] === 'DangGiao'): ?>
      <form method="post" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="complete">
        <input type="hidden" name="MaDonHang" value="<?= (int)$viewOrder['MaDonHang'] ?>">
        <input type="hidden" name="mark_paid" value="1">
        <button class="btn btn-primary" type="submit">Hoàn thành &amp; Đã thu tiền</button>
      </form>
    <?php endif; ?>
    <?php if ($viewOrder['TrangThaiThanhToan'] === 'ChuaThanhToan' && $viewOrder['TrangThaiDonHang'] !== 'DaHuy'): ?>
      <form method="post" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mark_paid">
        <input type="hidden" name="MaDonHang" value="<?= (int)$viewOrder['MaDonHang'] ?>">
        <button class="btn btn-secondary" type="submit">Đánh dấu đã thanh toán</button>
      </form>
    <?php endif; ?>
    <?php if (in_array($viewOrder['TrangThaiDonHang'], ['ChoXacNhan', 'DangGiao'], true)): ?>
      <form method="post" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <input type="hidden" name="MaDonHang" value="<?= (int)$viewOrder['MaDonHang'] ?>">
        <button class="btn btn-danger" type="submit" data-confirm="Hủy đơn hàng này? Nếu đơn đã trừ kho sẽ hoàn lại tồn kho.">Hủy đơn hàng</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="flex-between" style="margin-bottom:1rem;">
    <h2>Danh sách đơn hàng</h2>
    <form method="get" class="inline-actions">
      <select name="channel" style="width:150px;">
        <option value="">Tất cả hình thức</option>
        <option value="Online" <?= $channelFilter === 'Online' ? 'selected' : '' ?>>Online</option>
        <option value="TrucTiep" <?= $channelFilter === 'TrucTiep' ? 'selected' : '' ?>>Trực tiếp</option>
      </select>
      <select name="status" style="width:170px;">
        <option value="">Tất cả trạng thái</option>
        <option value="ChoXacNhan" <?= $statusFilter === 'ChoXacNhan' ? 'selected' : '' ?>>Chờ xác nhận</option>
        <option value="DangGiao" <?= $statusFilter === 'DangGiao' ? 'selected' : '' ?>>Đang giao</option>
        <option value="HoanThanh" <?= $statusFilter === 'HoanThanh' ? 'selected' : '' ?>>Hoàn thành</option>
        <option value="DaHuy" <?= $statusFilter === 'DaHuy' ? 'selected' : '' ?>>Đã hủy</option>
      </select>
      <button class="btn btn-secondary btn-sm" type="submit">Lọc</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã</th><th>Hình thức</th><th>Khách hàng</th><th>Nhân viên</th><th>Ngày đặt</th><th class="text-right">Tổng tiền</th><th>Trạng thái</th><th>Thanh toán</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td>#<?= (int)$o['MaDonHang'] ?></td>
          <td><span class="badge <?= e(status_badge_class($o['HinhThucMua'])) ?>"><?= e(status_label($o['HinhThucMua'])) ?></span></td>
          <td><?= e($o['TenKhachHang'] ?? 'Khách vãng lai') ?></td>
          <td><?= e($o['TenNhanVien'] ?? '—') ?></td>
          <td><?= e($o['NgayDat']) ?></td>
          <td class="text-right"><strong><?= e(format_vnd($o['TongTien'])) ?></strong></td>
          <td><span class="badge <?= e(status_badge_class($o['TrangThaiDonHang'])) ?>"><?= e(status_label($o['TrangThaiDonHang'])) ?></span></td>
          <td><span class="badge <?= e(status_badge_class($o['TrangThaiThanhToan'])) ?>"><?= e(status_label($o['TrangThaiThanhToan'])) ?></span></td>
          <td><a class="btn btn-secondary btn-sm" href="<?= e(url('admin/orders.php?view=' . (int)$o['MaDonHang'])) ?>">Chi tiết</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_admin_footer(); ?>
