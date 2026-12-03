<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout_customer.php';

$customer = require_customer($pdo);
$maKH = (int)$customer['MaKH'];
$items = get_cart_items($pdo, $maKH);

if (empty($items)) {
    set_flash('warning', 'Giỏ hàng của bạn đang trống.');
    redirect('cart.php');
}

$subTotal = 0.0;
foreach ($items as $it) {
    $subTotal += (int)$it['SoLuong'] * (float)$it['GiaBan'];
}
$grandTotal = $subTotal + ONLINE_SHIPPING_FEE;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $maDon = place_online_order(
            $pdo,
            $maKH,
            $_POST['TenNguoiNhan'] ?? '',
            $_POST['SDTNguoiNhan'] ?? '',
            $_POST['DiaChiGiaoHang'] ?? '',
            $_POST['PhuongThucThanhToan'] ?? 'TienMat'
        );
        set_flash('success', 'Đặt hàng thành công! Mã đơn hàng #' . $maDon . ' đang chờ nhân viên xác nhận.');
        redirect('orders.php?view=' . $maDon);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

render_customer_header($pdo, 'Đặt hàng online', 'cart');
?>
<h1>Xác nhận đặt hàng online</h1>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="form-grid">
  <section class="card" data-reveal="left">
    <h2>Thông tin người nhận</h2>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="TenNguoiNhan">Họ tên người nhận</label>
        <input id="TenNguoiNhan" name="TenNguoiNhan" type="text" required value="<?= e($_POST['TenNguoiNhan'] ?? $customer['HoTen']) ?>">
      </div>
      <div class="form-group">
        <label for="SDTNguoiNhan">Số điện thoại nhận hàng</label>
        <input id="SDTNguoiNhan" name="SDTNguoiNhan" type="tel" required value="<?= e($_POST['SDTNguoiNhan'] ?? $customer['SoDienThoai']) ?>">
      </div>
      <div class="form-group">
        <label for="DiaChiGiaoHang">Địa chỉ giao hàng</label>
        <textarea id="DiaChiGiaoHang" name="DiaChiGiaoHang" required placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành..."><?= e($_POST['DiaChiGiaoHang'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label for="PhuongThucThanhToan">Phương thức thanh toán</label>
        <select id="PhuongThucThanhToan" name="PhuongThucThanhToan">
          <option value="TienMat" <?= (($_POST['PhuongThucThanhToan'] ?? '') === 'TienMat') ? 'selected' : '' ?>>Tiền mặt khi nhận hàng (COD)</option>
          <option value="ChuyenKhoan" <?= (($_POST['PhuongThucThanhToan'] ?? '') === 'ChuyenKhoan') ? 'selected' : '' ?>>Chuyển khoản ngân hàng</option>
        </select>
      </div>
      <button class="btn btn-accent" style="width:100%;" type="submit">Đặt hàng (<?= e(format_vnd($grandTotal)) ?>)</button>
    </form>
  </section>

  <section class="card" data-reveal="right">
    <h2>Tóm tắt đơn hàng</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Sách</th><th class="text-right">SL</th><th class="text-right">Thành tiền</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><?= e($it['TenSach']) ?><br><span class="text-muted"><?= e(format_vnd($it['GiaBan'])) ?></span></td>
            <td class="text-right"><?= (int)$it['SoLuong'] ?></td>
            <td class="text-right"><?= e(format_vnd((int)$it['SoLuong'] * (float)$it['GiaBan'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="2">Tạm tính tiền sách</td><td class="text-right"><?= e(format_vnd($subTotal)) ?></td></tr>
          <tr><td colspan="2">Phí vận chuyển (đồng giá Online)</td><td class="text-right"><?= e(format_vnd(ONLINE_SHIPPING_FEE)) ?></td></tr>
          <tr><th colspan="2">Tổng thanh toán</th><th class="text-right" style="color:var(--color-accent);"><?= e(format_vnd($grandTotal)) ?></th></tr>
        </tfoot>
      </table>
    </div>
    <p class="text-muted" style="margin-top:0.75rem;">Đơn mới tạo sẽ ở trạng thái <strong>Chờ xác nhận</strong>. Bạn có thể tự hủy đơn trước khi nhân viên xác nhận giao hàng.</p>
  </section>
</div>
<?php render_customer_footer(); ?>
