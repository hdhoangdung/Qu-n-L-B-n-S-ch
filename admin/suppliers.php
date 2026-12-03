<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

$staff = render_admin_header($pdo, 'Quản lý nhà cung cấp', 'suppliers');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create' || $action === 'update') {
            $ten = trim($_POST['TenNCC'] ?? '');
            $sdt = trim($_POST['SoDienThoai'] ?? '');
            $diaChi = trim($_POST['DiaChi'] ?? '');
            if ($ten === '') {
                throw new RuntimeException('Tên nhà cung cấp không được để trống.');
            }
            if ($action === 'create') {
                $pdo->prepare('INSERT INTO NHA_CUNG_CAP (TenNCC, SoDienThoai, DiaChi) VALUES (?, ?, ?)')
                    ->execute([$ten, $sdt === '' ? null : $sdt, $diaChi === '' ? null : $diaChi]);
                set_flash('success', 'Đã thêm nhà cung cấp.');
            } else {
                $id = (int)($_POST['MaNCC'] ?? 0);
                $pdo->prepare('UPDATE NHA_CUNG_CAP SET TenNCC = ?, SoDienThoai = ?, DiaChi = ? WHERE MaNCC = ?')
                    ->execute([$ten, $sdt === '' ? null : $sdt, $diaChi === '' ? null : $diaChi, $id]);
                set_flash('success', 'Đã cập nhật nhà cung cấp.');
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['MaNCC'] ?? 0);
            $cnt = $pdo->prepare('SELECT COUNT(*) FROM PHIEU_NHAP WHERE MaNCC = ?');
            $cnt->execute([$id]);
            if ((int)$cnt->fetchColumn() > 0) {
                throw new RuntimeException('Không thể xóa nhà cung cấp đã có phiếu nhập.');
            }
            $pdo->prepare('DELETE FROM NHA_CUNG_CAP WHERE MaNCC = ?')->execute([$id]);
            set_flash('success', 'Đã xóa nhà cung cấp.');
        }
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect('admin/suppliers.php');
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT ncc.*, COUNT(pn.MaPhieuNhap) AS SoPhieu
        FROM NHA_CUNG_CAP ncc
        LEFT JOIN PHIEU_NHAP pn ON pn.MaNCC = ncc.MaNCC';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE ncc.TenNCC LIKE ? OR ncc.SoDienThoai LIKE ?';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= ' GROUP BY ncc.MaNCC, ncc.TenNCC, ncc.SoDienThoai, ncc.DiaChi ORDER BY ncc.MaNCC DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$suppliers = $stmt->fetchAll();

$editRow = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM NHA_CUNG_CAP WHERE MaNCC = ?');
    $st->execute([(int)$_GET['edit']]);
    $editRow = $st->fetch() ?: null;
}
?>
<div class="card">
  <h2><?= $editRow ? 'Sửa nhà cung cấp #' . (int)$editRow['MaNCC'] : 'Thêm nhà cung cấp mới' ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
    <?php if ($editRow): ?><input type="hidden" name="MaNCC" value="<?= (int)$editRow['MaNCC'] ?>"><?php endif; ?>
    <div class="form-grid">
      <div class="form-group">
        <label for="TenNCC">Tên nhà cung cấp</label>
        <input id="TenNCC" name="TenNCC" type="text" required maxlength="150" value="<?= e($editRow['TenNCC'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="SoDienThoai">Số điện thoại</label>
        <input id="SoDienThoai" name="SoDienThoai" type="tel" maxlength="20" value="<?= e($editRow['SoDienThoai'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="DiaChi">Địa chỉ</label>
        <input id="DiaChi" name="DiaChi" type="text" maxlength="255" value="<?= e($editRow['DiaChi'] ?? '') ?>">
      </div>
    </div>
    <div class="inline-actions">
      <button class="btn btn-primary" type="submit"><?= $editRow ? 'Lưu thay đổi' : 'Thêm nhà cung cấp' ?></button>
      <?php if ($editRow): ?><a class="btn btn-secondary" href="<?= e(url('admin/suppliers.php')) ?>">Hủy</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="card">
  <div class="flex-between" style="margin-bottom:1rem;">
    <h2>Danh sách nhà cung cấp</h2>
    <form method="get" class="inline-actions">
      <input type="text" name="q" placeholder="Tìm nhà cung cấp..." value="<?= e($q) ?>" style="width:220px;">
      <button class="btn btn-secondary btn-sm" type="submit">Tìm</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã</th><th>Tên nhà cung cấp</th><th>Điện thoại</th><th>Địa chỉ</th><th class="text-right">Số phiếu nhập</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($suppliers as $s): ?>
        <tr>
          <td>#<?= (int)$s['MaNCC'] ?></td>
          <td><strong><?= e($s['TenNCC']) ?></strong></td>
          <td><?= e($s['SoDienThoai'] ?? '—') ?></td>
          <td><?= e($s['DiaChi'] ?? '—') ?></td>
          <td class="text-right"><?= (int)$s['SoPhieu'] ?></td>
          <td>
            <div class="inline-actions">
              <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/suppliers.php?edit=' . (int)$s['MaNCC'])) ?>">Sửa</a>
              <?php if ((int)$s['SoPhieu'] === 0): ?>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="MaNCC" value="<?= (int)$s['MaNCC'] ?>">
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Xóa nhà cung cấp này?">Xóa</button>
                </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_admin_footer(); ?>
