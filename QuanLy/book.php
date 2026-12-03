<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout_customer.php';

$maSach = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT s.*, tl.TenTheLoai FROM SACH s JOIN THE_LOAI tl ON tl.MaTheLoai = s.MaTheLoai WHERE s.MaSach = ?'
);
$stmt->execute([$maSach]);
$book = $stmt->fetch();

if (!$book) {
    http_response_code(404);
    render_customer_header($pdo, 'Không tìm thấy sách');
    echo '<div class="card"><h1>Không tìm thấy sách</h1><a class="btn btn-secondary" href="' . e(url('index.php')) . '">Về trang chủ</a></div>';
    render_customer_footer();
    exit;
}

$customer = current_customer($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['review', 'review_update', 'review_delete'], true)) {
    verify_csrf();
    $cust = require_customer($pdo);
    try {
        $action = (string)$_POST['action'];
        $reviewId = (int)($_POST['MaDanhGia'] ?? 0);
        if ($action === 'review_delete') {
            $delete = $pdo->prepare('DELETE FROM DANH_GIA WHERE MaDanhGia = ? AND MaKH = ? AND MaSach = ?');
            $delete->execute([$reviewId, (int)$cust['MaKH'], $maSach]);
            if ($delete->rowCount() !== 1) throw new RuntimeException('Không tìm thấy đánh giá của bạn.');
            set_flash('success', 'Đã xóa đánh giá của bạn.');
        } elseif ($action === 'review_update') {
            $stars = (int)($_POST['SoSao'] ?? 0);
            if ($stars < 1 || $stars > 5) throw new RuntimeException('Số sao đánh giá phải từ 1 đến 5.');
            $owned = $pdo->prepare('SELECT 1 FROM DANH_GIA WHERE MaDanhGia = ? AND MaKH = ? AND MaSach = ?');
            $owned->execute([$reviewId, (int)$cust['MaKH'], $maSach]);
            if (!$owned->fetchColumn()) throw new RuntimeException('Không tìm thấy đánh giá của bạn.');
            $comment = trim((string)($_POST['BinhLuan'] ?? ''));
            $update = $pdo->prepare('UPDATE DANH_GIA SET SoSao = ?, BinhLuan = ?, NgayDanhGia = ? WHERE MaDanhGia = ? AND MaKH = ? AND MaSach = ?');
            $update->execute([$stars, $comment === '' ? null : $comment, db_now(), $reviewId, (int)$cust['MaKH'], $maSach]);
            set_flash('success', 'Đã cập nhật đánh giá của bạn.');
        } else {
            submit_review($pdo, (int)$cust['MaKH'], $maSach, (int)($_POST['SoSao'] ?? 0), $_POST['BinhLuan'] ?? '');
            set_flash('success', 'Cảm ơn bạn đã gửi đánh giá cho cuốn sách này!');
        }
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect('book.php?id=' . $maSach);
}

$authorsMap = fetch_authors_for_books($pdo, [$maSach]);
$reviewsStmt = $pdo->prepare(
    'SELECT dg.*, kh.HoTen FROM DANH_GIA dg JOIN KHACH_HANG kh ON kh.MaKH = dg.MaKH WHERE dg.MaSach = ? ORDER BY dg.NgayDanhGia DESC'
);
$reviewsStmt->execute([$maSach]);
$reviews = $reviewsStmt->fetchAll();

$avgStars = 0.0;
if (!empty($reviews)) {
    $avgStars = array_sum(array_column($reviews, 'SoSao')) / count($reviews);
}
$canReview = $customer ? can_customer_review_book($pdo, (int)$customer['MaKH'], $maSach) : false;
$ownedReviewStmt = $pdo->prepare('SELECT MaDanhGia FROM DANH_GIA WHERE MaKH = ? AND MaSach = ? LIMIT 1');
if ($customer) $ownedReviewStmt->execute([(int)$customer['MaKH'], $maSach]);
$ownedReviewId = $customer ? (int)($ownedReviewStmt->fetchColumn() ?: 0) : 0;
$editReviewId = (int)($_GET['edit_review'] ?? 0);

render_customer_header($pdo, $book['TenSach'], 'home');
?>
<div class="book-detail-back">
  <a href="<?= e(url('index.php')) ?>">← Quay lại danh mục sách</a>
</div>

<div class="card detail-grid book-detail-card">
  <div>
    <img class="detail-cover" src="<?= e(book_cover_src($book['HinhAnh'])) ?>" alt="<?= e($book['TenSach']) ?>" fetchpriority="high">
  </div>
  <div>
    <span class="badge badge-primary"><?= e($book['TenTheLoai']) ?></span>
    <span class="badge <?= e(status_badge_class($book['TrangThai'])) ?>"><?= e(status_label($book['TrangThai'])) ?></span>
    <h1 style="margin-top:0.5rem;"><?= e($book['TenSach']) ?></h1>
    <p class="text-muted">
      Tác giả: <strong><?= e($authorsMap[$maSach] ?? 'Đang cập nhật') ?></strong> •
      ISBN: <?= e($book['ISBN'] ?? 'Không có') ?>
    </p>
    <p class="detail-price">
      <?= e(format_vnd($book['GiaBan'])) ?>
    </p>
    <p>Tình trạng kho: <strong><?= (int)$book['SoLuongTon'] > 0 ? 'Còn ' . (int)$book['SoLuongTon'] . ' cuốn' : 'Tạm hết hàng' ?></strong></p>
    <p><?= nl2br(e($book['MoTa'] ?? 'Chưa có mô tả chi tiết cho cuốn sách này.')) ?></p>

    <?php if ($book['TrangThai'] === 'DangKinhDoanh' && (int)$book['SoLuongTon'] > 0): ?>
      <form method="post" action="<?= e(url('cart.php')) ?>" class="detail-purchase-row inline-actions" data-cart-add data-login-url="<?= e(url('login.php')) ?>" data-register-url="<?= e(url('register.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="MaSach" value="<?= $maSach ?>">
        <label class="quantity-label" for="SoLuong">Số lượng</label>
        <div class="quantity-stepper" data-quantity-stepper>
          <button class="quantity-step" type="button" data-quantity-change="-1" aria-label="Giảm số lượng">−</button>
          <input id="SoLuong" name="SoLuong" type="number" min="1" max="<?= (int)$book['SoLuongTon'] ?>" value="1" inputmode="numeric" aria-label="Số lượng sách">
          <button class="quantity-step" type="button" data-quantity-change="1" aria-label="Tăng số lượng">+</button>
        </div>
        <?php if ($customer): ?>
          <button class="btn btn-primary" type="submit">Thêm vào giỏ hàng</button>
        <?php else: ?>
          <button class="btn btn-primary" type="button" data-cart-guest-open data-login-url="<?= e(url('login.php')) ?>" data-register-url="<?= e(url('register.php')) ?>">Thêm vào giỏ hàng</button>
        <?php endif; ?>
      </form>
    <?php elseif ($book['TrangThai'] !== 'DangKinhDoanh'): ?>
      <div class="alert alert-warning">Sản phẩm này hiện đã ngừng kinh doanh.</div>
    <?php endif; ?>
  </div>
</div>

<section class="card reviews-section" id="danh-gia" aria-labelledby="reviews-title">
  <div class="flex-between" style="margin-bottom:1rem;">
    <h2 id="reviews-title">Đánh giá của khách hàng (<?= count($reviews) ?>)</h2>
    <?php if (!empty($reviews)): ?>
      <span class="badge badge-warning">Trung bình: <?= number_format($avgStars, 1) ?> / 5 ★</span>
    <?php endif; ?>
  </div>

  <?php if ($canReview): ?>
    <form method="post" style="padding:1rem;background:var(--color-background);border-radius:var(--radius-md);margin-bottom:1rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="review">
      <h3>Viết đánh giá của bạn</h3>
      <div class="form-group">
        <label for="SoSao">Số sao</label>
        <div class="star-rating" data-star-rating role="radiogroup" aria-label="Chọn số sao">
          <input type="hidden" id="SoSao" name="SoSao" value="5" required>
          <?php for ($star = 1; $star <= 5; $star++): ?><button class="rating-star<?= $star <= 5 ? ' is-active' : '' ?>" type="button" role="radio" aria-checked="<?= $star === 5 ? 'true' : 'false' ?>" aria-label="<?= $star ?> sao" data-star="<?= $star ?>">★</button><?php endfor; ?>
          <span class="rating-label" data-rating-label>5 sao — Tuyệt vời</span>
        </div>
      </div>
      <div class="form-group">
        <label for="BinhLuan">Bình luận</label>
        <textarea id="BinhLuan" name="BinhLuan" placeholder="Chia sẻ cảm nhận của bạn về cuốn sách..."></textarea>
      </div>
      <button class="btn btn-primary" type="submit">Gửi đánh giá</button>
    </form>
  <?php elseif ($customer): ?>
    <p class="text-muted">Chỉ khách hàng đã mua sách trong đơn hàng <strong>Hoàn thành</strong> mới có thể gửi đánh giá (mỗi sách 1 lần).</p>
  <?php endif; ?>

  <?php if (empty($reviews)): ?>
    <p class="text-muted">Chưa có đánh giá nào cho cuốn sách này.</p>
  <?php else: ?>
    <?php foreach ($reviews as $rv): ?>
      <div class="review-entry">
        <div class="flex-between">
          <strong><?= e($rv['HoTen']) ?></strong>
          <span class="badge badge-warning"><?= (int)$rv['SoSao'] ?> / 5 ★</span>
        </div>
        <div class="text-muted review-date"><?= e($rv['NgayDanhGia']) ?></div>
        <?php if ($rv['BinhLuan']): ?>
          <p style="margin:0.35rem 0 0;"><?= nl2br(e($rv['BinhLuan'])) ?></p>
        <?php endif; ?>
        <?php if ($customer && $ownedReviewId === (int)$rv['MaDanhGia']): ?>
          <?php if ($editReviewId === (int)$rv['MaDanhGia']): ?>
            <form method="post" class="review-edit-form">
              <?= csrf_field() ?><input type="hidden" name="action" value="review_update"><input type="hidden" name="MaDanhGia" value="<?= (int)$rv['MaDanhGia'] ?>">
              <div class="star-rating" data-star-rating role="radiogroup" aria-label="Chọn số sao">
                <input type="hidden" name="SoSao" value="<?= (int)$rv['SoSao'] ?>" required>
                <?php for ($star = 1; $star <= 5; $star++): ?><button class="rating-star<?= $star <= (int)$rv['SoSao'] ? ' is-active' : '' ?>" type="button" role="radio" aria-checked="<?= $star === (int)$rv['SoSao'] ? 'true' : 'false' ?>" aria-label="<?= $star ?> sao" data-star="<?= $star ?>">★</button><?php endfor; ?>
                <span class="rating-label" data-rating-label><?= (int)$rv['SoSao'] ?> sao</span>
              </div>
              <textarea name="BinhLuan" aria-label="Nội dung đánh giá"><?= e($rv['BinhLuan'] ?? '') ?></textarea>
              <button class="btn btn-primary btn-sm" type="submit">Lưu thay đổi</button>
              <a class="btn btn-secondary btn-sm" href="<?= e(url('book.php?id=' . $maSach . '#danh-gia')) ?>">Hủy</a>
            </form>
          <?php else: ?>
            <div class="review-actions"><a class="btn btn-secondary btn-sm" href="<?= e(url('book.php?id=' . $maSach . '&edit_review=' . (int)$rv['MaDanhGia'] . '#danh-gia')) ?>">Sửa đánh giá</a>
              <form method="post" data-confirm="Bạn có chắc muốn xóa đánh giá này?" data-confirm-title="Xóa đánh giá">
                <?= csrf_field() ?><input type="hidden" name="action" value="review_delete"><input type="hidden" name="MaDanhGia" value="<?= (int)$rv['MaDanhGia'] ?>"><button class="btn btn-secondary btn-sm" type="submit">Xóa đánh giá</button>
              </form></div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php render_customer_footer(); ?>
