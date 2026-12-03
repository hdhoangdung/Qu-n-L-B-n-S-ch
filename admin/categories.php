<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

$staff = render_admin_header($pdo, 'Quản lý thể loại', 'categories');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $ten = trim($_POST['TenTheLoai'] ?? '');
            if ($ten === '') {
                throw new RuntimeException('Tên thể loại không được để trống.');
            }
            $chk = $pdo->prepare('SELECT 1 FROM THE_LOAI WHERE TenTheLoai = ?');
            $chk->execute([$ten]);
            if ($chk->fetch()) {
                throw new RuntimeException('Tên thể loại đã tồn tại.');
            }
            $pdo->prepare('INSERT INTO THE_LOAI (TenTheLoai) VALUES (?)')->execute([$ten]);
            set_flash('success', 'Đã thêm thể loại mới.');
        } elseif ($action === 'update') {
            $id = (int)($_POST['MaTheLoai'] ?? 0);
            $ten = trim($_POST['TenTheLoai'] ?? '');
            if ($id <= 0 || $ten === '') {
                throw new RuntimeException('Dữ liệu cập nhật không hợp lệ.');
            }
            $chk = $pdo->prepare('SELECT 1 FROM THE_LOAI WHERE TenTheLoai = ? AND MaTheLoai <> ?');
            $chk->execute([$ten, $id]);
            if ($chk->fetch()) {
                throw new RuntimeException('Tên thể loại đã tồn tại.');
            }
            $pdo->prepare('UPDATE THE_LOAI SET TenTheLoai = ? WHERE MaTheLoai = ?')->execute([$ten, $id]);
            set_flash('success', 'Đã cập nhật thể loại.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['MaTheLoai'] ?? 0);
            $cnt = $pdo->prepare('SELECT COUNT(*) FROM SACH WHERE MaTheLoai = ?');
            $cnt->execute([$id]);
            if ((int)$cnt->fetchColumn() > 0) {
                throw new RuntimeException('Không thể xóa thể loại vì vẫn còn sách đang thuộc thể loại này.');
            }
            $pdo->prepare('DELETE FROM THE_LOAI WHERE MaTheLoai = ?')->execute([$id]);
            set_flash('success', 'Đã xóa thể loại.');
        }
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect('admin/categories.php');
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT tl.MaTheLoai, tl.TenTheLoai, COUNT(s.MaSach) AS SoSach
        FROM THE_LOAI tl
        LEFT JOIN SACH s ON s.MaTheLoai = tl.MaTheLoai';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE tl.TenTheLoai LIKE ?';
    $params[] = '%' . $q . '%';
}
$sql .= ' GROUP BY tl.MaTheLoai, tl.TenTheLoai ORDER BY tl.MaTheLoai DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll();

$editRow = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM THE_LOAI WHERE MaTheLoai = ?');
    $st->execute([(int)$_GET['edit']]);
    $editRow = $st->fetch() ?: null;
}
?>
<div class="card">
  <h2><?= $editRow ? 'Sửa thể loại #' . (int)$editRow['MaTheLoai'] : 'Thêm thể loại mới' ?></h2>
  <form method="post" class="inline-actions" style="align-items:flex-end;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
    <?php if ($editRow): ?>
      <input type="hidden" name="MaTheLoai" value="<?= (int)$editRow['MaTheLoai'] ?>">
    <?php endif; ?>
    <div class="form-group" style="flex:1;min-width:240px;margin-bottom:0;">
      <label for="TenTheLoai">Tên thể loại</label>
      <input id="TenTheLoai" name="TenTheLoai" type="text" required maxlength="100" value="<?= e($editRow['TenTheLoai'] ?? '') ?>">
    </div>
    <button class="btn btn-primary" type="submit"><?= $editRow ? 'Lưu thay đổi' : 'Thêm thể loại' ?></button>
    <?php if ($editRow): ?>
      <a class="btn btn-secondary" href="<?= e(url('admin/categories.php')) ?>">Hủy</a>
    <?php endif; ?>
  </form>
</div>

<div class="card">
  <div class="flex-between" style="margin-bottom:1rem;">
    <h2>Danh sách thể loại</h2>
    <form method="get" class="inline-actions">
      <input type="text" name="q" placeholder="Tìm thể loại..." value="<?= e($q) ?>" aria-label="Tìm thể loại" style="width:220px;">
      <button class="btn btn-secondary btn-sm" type="submit">Tìm</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã</th><th>Tên thể loại</th><th class="text-right">Số đầu sách</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td>#<?= (int)$c['MaTheLoai'] ?></td>
          <td><strong><?= e($c['TenTheLoai']) ?></strong></td>
          <td class="text-right"><?= (int)$c['SoSach'] ?></td>
          <td>
            <div class="inline-actions">
              <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/categories.php?edit=' . (int)$c['MaTheLoai'])) ?>">Sửa</a>
              <?php if ((int)$c['SoSach'] === 0): ?>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="MaTheLoai" value="<?= (int)$c['MaTheLoai'] ?>">
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Xóa thể loại này?">Xóa</button>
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
