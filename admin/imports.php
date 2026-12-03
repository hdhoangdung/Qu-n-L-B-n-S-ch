<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

$staff = render_admin_header($pdo, 'Nhập sách từ nhà cung cấp', 'imports');

if (empty($_SESSION['import_nonce'])) {
    $_SESSION['import_nonce'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nonce = $_POST['import_nonce'] ?? '';
    if (!is_string($nonce) || !hash_equals($_SESSION['import_nonce'], $nonce)) {
        set_flash('warning', 'Phiếu nhập đã được xử lý trước đó (tránh cộng kho 2 lần).');
        redirect('admin/imports.php');
    }

    try {
        $maNCC = (int)($_POST['MaNCC'] ?? 0);
        $bookIds = $_POST['MaSach'] ?? [];
        $bookNames = $_POST['TenSach'] ?? [];
        $qtys = $_POST['SoLuong'] ?? [];
        $prices = $_POST['DonGiaNhap'] ?? [];

        $items = [];
        for ($i = 0, $n = count($bookIds); $i < $n; $i++) {
            $bId = (int)($bookIds[$i] ?? 0);
            $bookName = trim($bookNames[$i] ?? '');
            $qty = (int)($qtys[$i] ?? 0);
            $price = (float)($prices[$i] ?? -1);
            if ($bId > 0 || $bookName !== '') {
                $items[] = ['MaSach' => $bId, 'TenSach' => $bookName, 'SoLuong' => $qty, 'DonGiaNhap' => $price];
            }
        }

        $maPhieu = create_import_receipt($pdo, $maNCC, (int)$staff['MaNV'], $items);
        $_SESSION['import_nonce'] = bin2hex(random_bytes(16));
        set_flash('success', 'Đã lập phiếu nhập #' . $maPhieu . ' và cập nhật tồn kho thành công.');
        redirect('admin/imports.php?view=' . $maPhieu);
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
        redirect('admin/imports.php');
    }
}

$suppliers = $pdo->query('SELECT * FROM NHA_CUNG_CAP ORDER BY TenNCC')->fetchAll();
$books = $pdo->query('SELECT MaSach, TenSach, GiaNhap, SoLuongTon FROM SACH ORDER BY TenSach')->fetchAll();

$viewDetail = null;
$viewLines = [];
if (isset($_GET['view'])) {
    $st = $pdo->prepare(
        'SELECT pn.*, ncc.TenNCC, nv.HoTen AS TenNhanVien
         FROM PHIEU_NHAP pn
         JOIN NHA_CUNG_CAP ncc ON ncc.MaNCC = pn.MaNCC
         JOIN NHAN_VIEN nv ON nv.MaNV = pn.MaNV
         WHERE pn.MaPhieuNhap = ?'
    );
    $st->execute([(int)$_GET['view']]);
    $viewDetail = $st->fetch() ?: null;
    if ($viewDetail) {
        $stL = $pdo->prepare(
            'SELECT ct.*, s.TenSach FROM CHI_TIET_PHIEU_NHAP ct JOIN SACH s ON s.MaSach = ct.MaSach WHERE ct.MaPhieuNhap = ?'
        );
        $stL->execute([(int)$viewDetail['MaPhieuNhap']]);
        $viewLines = $stL->fetchAll();
    }
}

$history = $pdo->query(
    'SELECT pn.*, ncc.TenNCC, nv.HoTen AS TenNhanVien
     FROM PHIEU_NHAP pn
     JOIN NHA_CUNG_CAP ncc ON ncc.MaNCC = pn.MaNCC
     JOIN NHAN_VIEN nv ON nv.MaNV = pn.MaNV
     ORDER BY pn.MaPhieuNhap DESC
     LIMIT 30'
)->fetchAll();
?>
<?php if ($viewDetail): ?>
<div class="card">
  <div class="flex-between" style="margin-bottom:0.75rem;">
    <h2>Chi tiết phiếu nhập #<?= (int)$viewDetail['MaPhieuNhap'] ?></h2>
    <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/imports.php')) ?>">Đóng</a>
  </div>
  <p class="text-muted">
    Nhà cung cấp: <strong><?= e($viewDetail['TenNCC']) ?></strong> •
    Nhân viên lập: <strong><?= e($viewDetail['TenNhanVien']) ?></strong> •
    Ngày nhập: <?= e($viewDetail['NgayNhap']) ?>
  </p>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Sách</th><th class="text-right">Số lượng</th><th class="text-right">Đơn giá nhập</th><th class="text-right">Thành tiền</th></tr></thead>
      <tbody>
      <?php foreach ($viewLines as $line): ?>
        <tr>
          <td><?= e($line['TenSach']) ?></td>
          <td class="text-right"><?= (int)$line['SoLuong'] ?></td>
          <td class="text-right"><?= e(format_vnd($line['DonGiaNhap'])) ?></td>
          <td class="text-right"><strong><?= e(format_vnd((int)$line['SoLuong'] * (float)$line['DonGiaNhap'])) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><th colspan="3" class="text-right">Tổng tiền phiếu nhập</th><th class="text-right"><?= e(format_vnd($viewDetail['TongTien'])) ?></th></tr>
      </tfoot>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="card" data-line-items>
  <div class="flex-between" style="gap:1rem;flex-wrap:wrap;">
    <h2>Lập phiếu nhập sách mới</h2>
    <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/books.php')) ?>">+ Tạo đầu sách, tác giả hoặc thể loại</a>
  </div>
  <p class="text-muted">Gõ tên sách để chọn gợi ý; nếu chưa có, tên sách sẽ được tạo tự động khi lưu phiếu nhập.</p>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="import_nonce" value="<?= e($_SESSION['import_nonce']) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label for="MaNCC">Nhà cung cấp</label>
        <select id="MaNCC" name="MaNCC" required>
          <option value="">-- Chọn nhà cung cấp --</option>
          <?php foreach ($suppliers as $sup): ?>
            <option value="<?= (int)$sup['MaNCC'] ?>"><?= e($sup['TenNCC']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Nhân viên lập phiếu</label>
        <input type="text" value="<?= e($staff['HoTen']) ?>" disabled>
      </div>
    </div>

    <div class="table-wrap" style="margin:0.75rem 0;">
      <table>
        <thead>
          <tr><th>Sách</th><th style="width:130px;">Số lượng</th><th style="width:170px;">Đơn giá nhập (₫)</th><th class="text-right" style="width:150px;">Thành tiền</th><th style="width:80px;"></th></tr>
        </thead>
        <tbody data-lines-body>
          <tr>
            <td>
              <input type="hidden" name="MaSach[]" data-book-id>
              <input name="TenSach[]" data-suggest="import-book-options" data-book-name autocomplete="off" placeholder="Gõ tên sách hoặc tạo mới" required>
            </td>
            <td><input type="number" name="SoLuong[]" min="1" value="1" required data-qty></td>
            <td><input data-money-input type="text" inputmode="numeric" value="50.000 ₫" required><input type="hidden" name="DonGiaNhap[]" data-money-value value="50000" data-price></td>
            <td class="text-right" data-line-total>50.000 ₫</td>
            <td><button class="btn btn-secondary btn-sm" type="button" data-remove-line>Xóa</button></td>
          </tr>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3" class="text-right">Tổng tiền dự kiến</th>
            <th class="text-right" data-grand-total>50.000 ₫</th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>

    <template data-line-template>
      <tr>
        <td>
          <input type="hidden" name="MaSach[]" data-book-id>
          <input name="TenSach[]" data-suggest="import-book-options" data-book-name autocomplete="off" placeholder="Gõ tên sách hoặc tạo mới" required>
        </td>
        <td><input type="number" name="SoLuong[]" min="1" value="1" required data-qty></td>
        <td><input data-money-input type="text" inputmode="numeric" value="50.000 ₫" required><input type="hidden" name="DonGiaNhap[]" data-money-value value="50000" data-price></td>
        <td class="text-right" data-line-total>50.000 ₫</td>
        <td><button class="btn btn-secondary btn-sm" type="button" data-remove-line>Xóa</button></td>
      </tr>
    </template>
    <datalist id="import-book-options" data-suggestion-source><?php foreach ($books as $b): ?><option value="<?= e($b['TenSach']) ?>" data-id="<?= (int)$b['MaSach'] ?>"><?php endforeach; ?></datalist>

    <div class="inline-actions">
      <button class="btn btn-secondary" type="button" data-add-line>+ Thêm dòng sách</button>
      <button class="btn btn-primary" type="submit" data-confirm="Xác nhận lưu phiếu nhập và cộng tồn kho?">Lưu phiếu nhập &amp; Cộng kho</button>
    </div>
  </form>
</div>

<div class="card">
  <h2>Lịch sử phiếu nhập</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã phiếu</th><th>Nhà cung cấp</th><th>Nhân viên</th><th>Ngày nhập</th><th class="text-right">Tổng tiền</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($history as $h): ?>
        <tr>
          <td>#<?= (int)$h['MaPhieuNhap'] ?></td>
          <td><?= e($h['TenNCC']) ?></td>
          <td><?= e($h['TenNhanVien']) ?></td>
          <td><?= e($h['NgayNhap']) ?></td>
          <td class="text-right"><strong><?= e(format_vnd($h['TongTien'])) ?></strong></td>
          <td><a class="btn btn-secondary btn-sm" href="<?= e(url('admin/imports.php?view=' . (int)$h['MaPhieuNhap'])) ?>">Chi tiết</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_admin_footer(); ?>
