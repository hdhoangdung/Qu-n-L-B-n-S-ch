<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

$staff = render_admin_header($pdo, 'Bán hàng trực tiếp tại quầy', 'pos');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $maKH = (int)($_POST['MaKH'] ?? 0);
        $tenKhachHang = trim($_POST['TenKhachHang'] ?? '');
        $pttt = $_POST['PhuongThucThanhToan'] ?? 'TienMat';
        $tttt = $_POST['TrangThaiThanhToan'] ?? 'DaThanhToan';

        $bookIds = $_POST['MaSach'] ?? [];
        $qtys = $_POST['SoLuong'] ?? [];
        $items = [];
        for ($i = 0, $n = count($bookIds); $i < $n; $i++) {
            $bId = (int)($bookIds[$i] ?? 0);
            $qty = (int)($qtys[$i] ?? 0);
            if ($bId > 0 || trim($_POST['TenSachGoiY'][$i] ?? '') !== '') {
                $items[] = ['MaSach' => $bId, 'SoLuong' => $qty];
            }
        }

        $maDon = create_direct_sale($pdo, (int)$staff['MaNV'], $maKH > 0 ? $maKH : null, $pttt, $tttt, $items, $tenKhachHang);
        set_flash('success', 'Đã tạo đơn bán trực tiếp #' . $maDon . ' thành công và trừ tồn kho.');
        redirect('admin/orders.php?view=' . $maDon);
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
        redirect('admin/pos.php');
    }
}

$customers = $pdo->query("SELECT MaKH, HoTen, SoDienThoai FROM KHACH_HANG WHERE TrangThai = 'HoatDong' ORDER BY HoTen")->fetchAll();
$books = $pdo->query("SELECT MaSach, TenSach, GiaBan, SoLuongTon FROM SACH WHERE TrangThai = 'DangKinhDoanh' AND SoLuongTon > 0 ORDER BY TenSach")->fetchAll();
?>
<div class="card" data-line-items>
  <h2>Tạo đơn bán trực tiếp</h2>
  <p class="text-muted">Phí vận chuyển: 0 ₫. Đơn trực tiếp sẽ trừ kho và chuyển trạng thái <strong>Hoàn thành</strong> ngay khi lập.</p>

  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group">
        <label for="TenKhachHang">Khách hàng (không bắt buộc)</label>
        <input id="TenKhachHang" name="TenKhachHang" data-suggest="pos-customer-options" data-customer-name autocomplete="off" placeholder="Gõ tên hoặc để trống">
        <input type="hidden" name="MaKH" data-customer-id value="0">
      </div>
      <div class="form-group">
        <label for="PhuongThucThanhToan">Phương thức thanh toán</label>
        <select id="PhuongThucThanhToan" name="PhuongThucThanhToan">
          <option value="TienMat">Tiền mặt</option>
          <option value="ChuyenKhoan">Chuyển khoản</option>
        </select>
      </div>
      <div class="form-group">
        <label for="TrangThaiThanhToan">Trạng thái thanh toán</label>
        <select id="TrangThaiThanhToan" name="TrangThaiThanhToan">
          <option value="DaThanhToan">Đã thanh toán</option>
          <option value="ChuaThanhToan">Chưa thanh toán</option>
        </select>
      </div>
    </div>

    <div class="table-wrap" style="margin:0.75rem 0;">
      <table>
        <thead>
          <tr><th>Sách đang bán</th><th class="text-right" style="width:140px;">Đơn giá</th><th style="width:130px;">Số lượng</th><th class="text-right" style="width:150px;">Thành tiền</th><th style="width:80px;"></th></tr>
        </thead>
        <tbody data-lines-body>
          <tr>
            <td>
              <input type="hidden" name="MaSach[]" data-book-id>
              <input name="TenSachGoiY[]" data-suggest="pos-book-options" data-book-name data-book-select autocomplete="off" placeholder="Gõ tên sách" required>
            </td>
            <td class="text-right" data-unit-price>0 ₫</td>
            <td><input type="number" name="SoLuong[]" min="1" value="1" required data-qty></td>
            <td class="text-right" data-line-total>0 ₫</td>
            <td><button class="btn btn-secondary btn-sm" type="button" data-remove-line>Xóa</button></td>
          </tr>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3" class="text-right">Tổng thanh toán</th>
            <th class="text-right" data-grand-total>0 ₫</th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>

    <template data-line-template>
      <tr>
        <td><input type="hidden" name="MaSach[]" data-book-id><input name="TenSachGoiY[]" data-suggest="pos-book-options" data-book-name data-book-select autocomplete="off" placeholder="Gõ tên sách" required></td>
        <td class="text-right" data-unit-price>0 ₫</td>
        <td><input type="number" name="SoLuong[]" min="1" value="1" required data-qty></td>
        <td class="text-right" data-line-total>0 ₫</td>
        <td><button class="btn btn-secondary btn-sm" type="button" data-remove-line>Xóa</button></td>
      </tr>
    </template>
    <datalist id="pos-customer-options" data-suggestion-source><?php foreach ($customers as $c): ?><option value="<?= e($c['HoTen']) ?>" data-id="<?= (int)$c['MaKH'] ?>"><?php endforeach; ?></datalist>
    <datalist id="pos-book-options" data-suggestion-source><?php foreach ($books as $b): ?><option value="<?= e($b['TenSach']) ?>" data-id="<?= (int)$b['MaSach'] ?>" data-price="<?= (float)$b['GiaBan'] ?>" data-stock="<?= (int)$b['SoLuongTon'] ?>"><?= e(format_vnd($b['GiaBan'])) ?> — còn <?= (int)$b['SoLuongTon'] ?></option><?php endforeach; ?></datalist>

    <div class="inline-actions">
      <button class="btn btn-secondary" type="button" data-add-line>+ Thêm sách</button>
      <button class="btn btn-accent" type="submit">Hoàn tất đơn bán trực tiếp</button>
    </div>
  </form>
</div>
<?php render_admin_footer(); ?>
