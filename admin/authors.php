<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

$staff = render_admin_header($pdo, 'Quản lý tác giả', 'authors');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $ten = trim($_POST['TenTacGia'] ?? '');
            if ($ten === '') {
                throw new RuntimeException('Tên tác giả không được để trống.');
            }
            $pdo->prepare('INSERT INTO TAC_GIA (TenTacGia) VALUES (?)')->execute([$ten]);
            set_flash('success', 'Đã thêm tác giả.');
        } elseif ($action === 'update') {
            $id = (int)($_POST['MaTacGia'] ?? 0);
            $ten = trim($_POST['TenTacGia'] ?? '');
            if ($id <= 0 || $ten === '') {
                throw new RuntimeException('Dữ liệu cập nhật không hợp lệ.');
            }
            $pdo->prepare('UPDATE TAC_GIA SET TenTacGia = ? WHERE MaTacGia = ?')->execute([$ten, $id]);
            set_flash('success', 'Đã cập nhật tác giả.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['MaTacGia'] ?? 0);
            $cnt = $pdo->prepare('SELECT COUNT(*) FROM SACH_TAC_GIA WHERE MaTacGia = ?');
            $cnt->execute([$id]);
            if ((int)$cnt->fetchColumn() > 0) {
                throw new RuntimeException('Không thể xóa tác giả vì vẫn còn sách liên kết.');
            }
            $pdo->prepare('DELETE FROM TAC_GIA WHERE MaTacGia = ?')->execute([$id]);
            set_flash('success', 'Đã xóa tác giả.');
        }
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect('admin/authors.php');
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT tg.MaTacGia, tg.TenTacGia, COUNT(stg.MaSach) AS SoSach
        FROM TAC_GIA tg
        LEFT JOIN SACH_TAC_GIA stg ON stg.MaTacGia = tg.MaTacGia';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE tg.TenTacGia LIKE ?';
    $params[] = '%' . $q . '%';
}
$sql .= ' GROUP BY tg.MaTacGia, tg.TenTacGia ORDER BY tg.MaTacGia DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$authors = $stmt->fetchAll();

$editRow = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM TAC_GIA WHERE MaTacGia = ?');
    $st->execute([(int)$_GET['edit']]);
    $editRow = $st->fetch() ?: null;
}
?>
<div class="card">
  <h2><?= $editRow ? 'Sửa tác giả #' . (int)$editRow['MaTacGia'] : 'Thêm tác giả mới' ?></h2>
  <form method="post" class="inline-actions" style="align-items:flex-end;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
    <?php if ($editRow): ?>
      <input type="hidden" name="MaTacGia" value="<?= (int)$editRow['MaTacGia'] ?>">
    <?php endif; ?>
    <div class="form-group" style="flex:1;min-width:240px;margin-bottom:0;">
      <label for="TenTacGia">Tên tác giả</label>
      <input id="TenTacGia" name="TenTacGia" type="text" required maxlength="150" value="<?= e($editRow['TenTacGia'] ?? '') ?>">
    </div>
    <button class="btn btn-primary" type="submit"><?= $editRow ? 'Lưu thay đổi' : 'Thêm tác giả' ?></button>
    <?php if ($editRow): ?>
      <a class="btn btn-secondary" href="<?= e(url('admin/authors.php')) ?>">Hủy</a>
    <?php endif; ?>
  </form>
</div>

<div class="card">
  <div class="flex-between" style="margin-bottom:1rem;">
    <h2>Danh sách tác giả</h2>
    <form method="get" class="inline-actions">
      <input type="text" name="q" placeholder="Tìm tác giả..." value="<?= e($q) ?>" aria-label="Tìm tác giả" style="width:220px;">
      <button class="btn btn-secondary btn-sm" type="submit">Tìm</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã</th><th>Tên tác giả</th><th class="text-right">Số sách</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($authors as $a): ?>
        <tr>
          <td>#<?= (int)$a['MaTacGia'] ?></td>
          <td><strong><?= e($a['TenTacGia']) ?></strong></td>
          <td class="text-right"><?= (int)$a['SoSach'] ?></td>
          <td>
            <div class="inline-actions">
              <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/authors.php?edit=' . (int)$a['MaTacGia'])) ?>">Sửa</a>
              <?php if ((int)$a['SoSach'] === 0): ?>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="MaTacGia" value="<?= (int)$a['MaTacGia'] ?>">
                  <button class="btn btn-danger btn-sm" type="submit" data-confirm="Xóa tác giả này?">Xóa</button>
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
