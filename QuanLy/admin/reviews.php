<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

$staff = render_admin_header($pdo, 'Đánh giá sách từ khách hàng', 'reviews');

$reviews = $pdo->query(
    'SELECT dg.*, s.TenSach, kh.HoTen AS TenKhachHang
     FROM DANH_GIA dg
     JOIN SACH s ON s.MaSach = dg.MaSach
     JOIN KHACH_HANG kh ON kh.MaKH = dg.MaKH
     ORDER BY dg.NgayDanhGia DESC
     LIMIT 100'
)->fetchAll();
?>
<div class="card">
  <h2>Danh sách đánh giá (<?= count($reviews) ?>)</h2>
  <?php if (empty($reviews)): ?>
    <p class="text-muted">Chưa có đánh giá nào từ khách hàng.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Mã</th><th>Sách</th><th>Khách hàng</th><th>Số sao</th><th>Bình luận</th><th>Thời điểm</th></tr></thead>
        <tbody>
        <?php foreach ($reviews as $r): ?>
          <tr>
            <td>#<?= (int)$r['MaDanhGia'] ?></td>
            <td><strong><?= e($r['TenSach']) ?></strong></td>
            <td><?= e($r['TenKhachHang']) ?></td>
            <td><span class="badge badge-warning"><?= (int)$r['SoSao'] ?> / 5 ★</span></td>
            <td><?= e($r['BinhLuan'] ?? '—') ?></td>
            <td><?= e($r['NgayDanhGia']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php render_admin_footer(); ?>
