<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

$staff = render_admin_header($pdo, 'Quản lý sách', 'books');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create' || $action === 'update') {
            $tenSach = trim($_POST['TenSach'] ?? '');
            $isbn = trim($_POST['ISBN'] ?? '');
            $giaNhap = (float)($_POST['GiaNhap'] ?? 0);
            $giaBan = (float)($_POST['GiaBan'] ?? 0);
            $soLuongTon = (int)($_POST['SoLuongTon'] ?? 0);
            $moTa = trim($_POST['MoTa'] ?? '');
            $trangThai = $_POST['TrangThai'] ?? 'DangKinhDoanh';
            $tenTheLoai = trim($_POST['TenTheLoai'] ?? '');
            $authorNames = array_values(array_unique(array_filter(array_map('trim', $_POST['TacGiaTen'] ?? []))));

            if ($tenSach === '' || $tenTheLoai === '') {
                throw new RuntimeException('Tên sách và thể loại là bắt buộc.');
            }
            if ($giaNhap < 0 || $giaBan < 0 || $soLuongTon < 0) {
                throw new RuntimeException('Giá nhập, giá bán và tồn kho không được âm.');
            }
            if (!in_array($trangThai, ['DangKinhDoanh', 'NgungKinhDoanh'], true)) {
                throw new RuntimeException('Trạng thái sách không hợp lệ.');
            }

            $isbnVal = $isbn === '' ? null : $isbn;
            if ($isbnVal !== null) {
                $chkSql = 'SELECT MaSach FROM SACH WHERE ISBN = ?';
                $chkParams = [$isbnVal];
                if ($action === 'update') {
                    $chkSql .= ' AND MaSach <> ?';
                    $chkParams[] = (int)($_POST['MaSach'] ?? 0);
                }
                $chk = $pdo->prepare($chkSql);
                $chk->execute($chkParams);
                if ($chk->fetch()) {
                    throw new RuntimeException('Mã ISBN đã tồn tại ở đầu sách khác.');
                }
            }

            $hinhAnh = trim($_POST['ExistingImage'] ?? '');
            if (!empty($_FILES['HinhAnh']['name'])) {
                $hinhAnh = upload_book_image($_FILES['HinhAnh']);
            }
            $hinhAnhVal = $hinhAnh === '' ? null : $hinhAnh;

            $pdo->beginTransaction();
            $findCategory = $pdo->prepare('SELECT MaTheLoai FROM THE_LOAI WHERE LOWER(TenTheLoai) = LOWER(?) LIMIT 1');
            $findCategory->execute([$tenTheLoai]);
            $maTheLoai = (int)($findCategory->fetchColumn() ?: 0);
            if (!$maTheLoai) {
                $pdo->prepare('INSERT INTO THE_LOAI (TenTheLoai) VALUES (?)')->execute([$tenTheLoai]);
                $maTheLoai = (int)$pdo->lastInsertId();
            }
            $authorIds = [];
            $findAuthor = $pdo->prepare('SELECT MaTacGia FROM TAC_GIA WHERE LOWER(TenTacGia) = LOWER(?) LIMIT 1');
            foreach ($authorNames as $authorName) {
                $findAuthor->execute([$authorName]);
                $authorId = (int)($findAuthor->fetchColumn() ?: 0);
                if (!$authorId) {
                    $pdo->prepare('INSERT INTO TAC_GIA (TenTacGia) VALUES (?)')->execute([$authorName]);
                    $authorId = (int)$pdo->lastInsertId();
                }
                $authorIds[] = $authorId;
            }
            if ($action === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO SACH (TenSach, ISBN, GiaNhap, GiaBan, SoLuongTon, MoTa, HinhAnh, TrangThai, MaTheLoai)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$tenSach, $isbnVal, $giaNhap, $giaBan, $soLuongTon, $moTa === '' ? null : $moTa, $hinhAnhVal, $trangThai, $maTheLoai]);
                $maSach = (int)$pdo->lastInsertId();
            } else {
                $maSach = (int)($_POST['MaSach'] ?? 0);
                $stmt = $pdo->prepare(
                    'UPDATE SACH SET TenSach=?, ISBN=?, GiaNhap=?, GiaBan=?, SoLuongTon=?, MoTa=?, HinhAnh=?, TrangThai=?, MaTheLoai=? WHERE MaSach=?'
                );
                $stmt->execute([$tenSach, $isbnVal, $giaNhap, $giaBan, $soLuongTon, $moTa === '' ? null : $moTa, $hinhAnhVal, $trangThai, $maTheLoai, $maSach]);
                $pdo->prepare('DELETE FROM SACH_TAC_GIA WHERE MaSach = ?')->execute([$maSach]);
            }

            $insTg = $pdo->prepare('INSERT INTO SACH_TAC_GIA (MaSach, MaTacGia) VALUES (?, ?)');
            foreach ($authorIds as $tgId) {
                $insTg->execute([$maSach, $tgId]);
            }
            $pdo->commit();
            set_flash('success', $action === 'create' ? 'Đã thêm sách mới.' : 'Đã cập nhật thông tin sách.');
        } elseif ($action === 'toggle_status') {
            $maSach = (int)($_POST['MaSach'] ?? 0);
            $nextStatus = $_POST['NextStatus'] ?? 'NgungKinhDoanh';
            if (!in_array($nextStatus, ['DangKinhDoanh', 'NgungKinhDoanh'], true)) {
                throw new RuntimeException('Trạng thái không hợp lệ.');
            }
            $pdo->prepare('UPDATE SACH SET TrangThai = ? WHERE MaSach = ?')->execute([$nextStatus, $maSach]);
            set_flash('success', 'Đã cập nhật trạng thái kinh doanh.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', $e->getMessage());
    }
    redirect('admin/books.php');
}

$categories = $pdo->query('SELECT * FROM THE_LOAI ORDER BY TenTheLoai')->fetchAll();
$authors = $pdo->query('SELECT * FROM TAC_GIA ORDER BY TenTacGia')->fetchAll();

$editBook = null;
$editAuthors = [];
$editCategoryName = '';
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM SACH WHERE MaSach = ?');
    $st->execute([(int)$_GET['edit']]);
    $editBook = $st->fetch() ?: null;
    if ($editBook) {
        foreach ($categories as $category) {
            if ((int)$category['MaTheLoai'] === (int)$editBook['MaTheLoai']) { $editCategoryName = $category['TenTheLoai']; break; }
        }
        $stTg = $pdo->prepare('SELECT MaTacGia FROM SACH_TAC_GIA WHERE MaSach = ?');
        $stTg->execute([(int)$editBook['MaSach']]);
        $editAuthors = array_map('intval', $stTg->fetchAll(PDO::FETCH_COLUMN));
    }
}

$q = trim($_GET['q'] ?? '');
$catFilter = (int)($_GET['cat'] ?? 0);
$bookPage = max(1, (int)($_GET['page'] ?? 1));
$bookPerPage = 10;
$sql = 'SELECT DISTINCT s.*, tl.TenTheLoai
        FROM SACH s
        JOIN THE_LOAI tl ON tl.MaTheLoai = s.MaTheLoai
        LEFT JOIN SACH_TAC_GIA stg ON stg.MaSach = s.MaSach
        LEFT JOIN TAC_GIA tg ON tg.MaTacGia = stg.MaTacGia
        WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (s.TenSach LIKE ? OR s.ISBN LIKE ? OR tg.TenTacGia LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($catFilter > 0) {
    $sql .= ' AND s.MaTheLoai = ?';
    $params[] = $catFilter;
}
$countSql = 'SELECT COUNT(DISTINCT s.MaSach) FROM SACH s LEFT JOIN SACH_TAC_GIA stg ON stg.MaSach=s.MaSach LEFT JOIN TAC_GIA tg ON tg.MaTacGia=stg.MaTacGia WHERE 1=1';
$countParams = [];
if ($q !== '') { $countSql .= ' AND (s.TenSach LIKE ? OR s.ISBN LIKE ? OR tg.TenTacGia LIKE ?)'; array_push($countParams, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%'); }
if ($catFilter > 0) { $countSql .= ' AND s.MaTheLoai = ?'; $countParams[] = $catFilter; }
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);
$bookTotal = (int)$countStmt->fetchColumn();
$bookPages = max(1, (int)ceil($bookTotal / $bookPerPage));
$bookPage = min($bookPage, $bookPages);
$sql .= ' ORDER BY s.MaSach ASC LIMIT ' . $bookPerPage . ' OFFSET ' . (($bookPage - 1) * $bookPerPage);
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();
$bookAuthorsMap = fetch_authors_for_books($pdo, array_column($books, 'MaSach'));
?>
<div class="card">
  <h2><?= $editBook ? 'Sửa sách #' . (int)$editBook['MaSach'] : 'Thêm sách mới' ?></h2>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editBook ? 'update' : 'create' ?>">
    <?php if ($editBook): ?>
      <input type="hidden" name="MaSach" value="<?= (int)$editBook['MaSach'] ?>">
      <input type="hidden" name="ExistingImage" value="<?= e($editBook['HinhAnh'] ?? '') ?>">
    <?php endif; ?>

    <div class="form-grid book-entry-grid">
      <div class="form-group">
        <label for="TenSach">Tên sách</label>
        <input id="TenSach" name="TenSach" type="text" required maxlength="200" value="<?= e($editBook['TenSach'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="ISBN">ISBN (tùy chọn)</label>
        <input id="ISBN" name="ISBN" type="text" maxlength="20" value="<?= e($editBook['ISBN'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="TenTheLoai">Thể loại</label>
        <input id="TenTheLoai" name="TenTheLoai" data-suggest="category-options" required autocomplete="off" value="<?= e($editCategoryName) ?>" placeholder="Gõ để tìm hoặc tạo thể loại">
      </div>
      <div class="form-group">
        <label for="GiaNhap">Giá nhập tham chiếu (₫)</label>
        <input id="GiaNhap" data-money-input type="text" inputmode="numeric" required value="<?= e(format_vnd($editBook['GiaNhap'] ?? 0)) ?>"><input type="hidden" name="GiaNhap" data-money-value value="<?= (float)($editBook['GiaNhap'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label for="GiaBan">Giá bán (₫)</label>
        <input id="GiaBan" data-money-input type="text" inputmode="numeric" required value="<?= e(format_vnd($editBook['GiaBan'] ?? 0)) ?>"><input type="hidden" name="GiaBan" data-money-value value="<?= (float)($editBook['GiaBan'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label for="SoLuongTon">Số lượng tồn</label>
        <input id="SoLuongTon" name="SoLuongTon" type="number" min="0" required value="<?= e((string)($editBook['SoLuongTon'] ?? '0')) ?>">
      </div>
      <div class="form-group">
        <label for="TrangThai">Trạng thái</label>
        <select id="TrangThai" name="TrangThai">
          <option value="DangKinhDoanh" <?= (($editBook['TrangThai'] ?? 'DangKinhDoanh') === 'DangKinhDoanh') ? 'selected' : '' ?>>Đang kinh doanh</option>
          <option value="NgungKinhDoanh" <?= (($editBook['TrangThai'] ?? '') === 'NgungKinhDoanh') ? 'selected' : '' ?>>Ngừng kinh doanh</option>
        </select>
      </div>
      <div class="form-group">
        <label for="HinhAnh">Ảnh bìa (JPG/PNG/WebP ≤ 2MB)</label>
        <input id="HinhAnh" name="HinhAnh" type="file" accept="image/jpeg,image/png,image/webp">
      </div>
    </div>

    <div class="form-group">
      <label>Tác giả (gõ để tìm hoặc tạo)</label>
      <div class="author-entry-list" data-author-entries>
      <?php $editAuthorNames = array_values(array_filter(array_map(static fn($a) => in_array((int)$a['MaTacGia'], $editAuthors, true) ? $a['TenTacGia'] : null, $authors))); ?>
      <?php foreach (($editAuthorNames ?: ['']) as $authorName): ?><input name="TacGiaTen[]" data-suggest="author-options" autocomplete="off" value="<?= e($authorName) ?>" placeholder="Nhập tên tác giả"><?php endforeach; ?>
      </div><datalist id="author-options" data-suggestion-source><?php foreach ($authors as $a): ?><option value="<?= e($a['TenTacGia']) ?>"><?php endforeach; ?></datalist>
      <datalist id="category-options" data-suggestion-source><?php foreach ($categories as $c): ?><option value="<?= e($c['TenTheLoai']) ?>"><?php endforeach; ?></datalist>
      <button class="btn btn-secondary btn-sm" type="button" data-add-author-input>+ Thêm tác giả</button>
    </div>

    <div class="form-group">
      <label for="MoTa">Mô tả sách</label>
      <textarea id="MoTa" name="MoTa"><?= e($editBook['MoTa'] ?? '') ?></textarea>
    </div>

    <div class="inline-actions">
      <button class="btn btn-primary" type="submit"><?= $editBook ? 'Lưu cập nhật' : 'Thêm sách' ?></button>
      <?php if ($editBook): ?><a class="btn btn-secondary" href="<?= e(url('admin/books.php')) ?>">Hủy sửa</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="card">
  <div class="flex-between" style="margin-bottom:1rem;">
    <h2>Danh sách đầu sách (<?= $bookTotal ?>)</h2>
    <form method="get" class="inline-actions">
      <input type="text" name="q" placeholder="Tên sách, ISBN, tác giả..." value="<?= e($q) ?>" style="width:220px;">
      <select name="cat" style="width:170px;">
        <option value="0">Tất cả thể loại</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['MaTheLoai'] ?>" <?= $catFilter === (int)$c['MaTheLoai'] ? 'selected' : '' ?>><?= e($c['TenTheLoai']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-secondary btn-sm" type="submit">Lọc</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Mã</th>
          <th>Tên sách</th>
          <th>Thể loại / Tác giả</th>
          <th class="text-right">Giá nhập</th>
          <th class="text-right">Giá bán</th>
          <th class="text-right">Tồn</th>
          <th>Trạng thái</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($books as $b): ?>
        <?php $id = (int)$b['MaSach']; ?>
        <tr>
          <td>#<?= $id ?></td>
          <td>
            <strong><?= e($b['TenSach']) ?></strong><br>
            <span class="text-muted">ISBN: <?= e($b['ISBN'] ?? '—') ?></span>
          </td>
          <td>
            <?= e($b['TenTheLoai']) ?><br>
            <span class="text-muted"><?= e($bookAuthorsMap[$id] ?? '—') ?></span>
          </td>
          <td class="text-right"><?= e(format_vnd($b['GiaNhap'])) ?></td>
          <td class="text-right"><strong><?= e(format_vnd($b['GiaBan'])) ?></strong></td>
          <td class="text-right"><?= (int)$b['SoLuongTon'] ?></td>
          <td><span class="badge <?= e(status_badge_class($b['TrangThai'])) ?>"><?= e(status_label($b['TrangThai'])) ?></span></td>
          <td>
            <div class="inline-actions">
              <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/books.php?edit=' . $id)) ?>">Sửa</a>
              <form method="post" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="MaSach" value="<?= $id ?>">
                <input type="hidden" name="NextStatus" value="<?= $b['TrangThai'] === 'DangKinhDoanh' ? 'NgungKinhDoanh' : 'DangKinhDoanh' ?>">
                <button class="btn btn-sm <?= $b['TrangThai'] === 'DangKinhDoanh' ? 'btn-danger' : 'btn-primary' ?>" type="submit">
                  <?= $b['TrangThai'] === 'DangKinhDoanh' ? 'Ngừng bán' : 'Mở bán lại' ?>
                </button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($bookPages > 1): ?><nav class="pagination" aria-label="Phân trang danh sách sách"><?php for ($i=1;$i<=$bookPages;$i++): ?><a class="pagination-link<?= $i===$bookPage?' active':'' ?>" href="<?= e(url('admin/books.php?' . http_build_query(['q'=>$q,'cat'=>$catFilter,'page'=>$i]))) ?>" <?= $i===$bookPage?'aria-current="page"':'' ?>><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
</div>
<?php render_admin_footer(); ?>
