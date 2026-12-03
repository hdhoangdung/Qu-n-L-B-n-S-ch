<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

require_admin($pdo);
$staff = render_admin_header($pdo, 'Quản lý khách hàng', 'customers');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'toggle_status') {
        $maKH = (int)($_POST['MaKH'] ?? 0);
        $next = $_POST['NextStatus'] ?? '';
        if ($maKH > 0 && in_array($next, ['HoatDong', 'DaKhoa'], true)) {
            $pdo->prepare('UPDATE KHACH_HANG SET TrangThai = ? WHERE MaKH = ?')->execute([$next, $maKH]);
            set_flash('success', $next === 'DaKhoa' ? 'Đã khóa tài khoản khách hàng.' : 'Đã mở khóa tài khoản khách hàng.');
        }
    }
    redirect('admin/customers.php');
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT kh.MaKH, kh.HoTen, kh.SoDienThoai, kh.TenDangNhap, kh.TrangThai, COUNT(dh.MaDonHang) AS SoDon
        FROM KHACH_HANG kh
        LEFT JOIN DON_HANG dh ON dh.MaKH = kh.MaKH';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE kh.HoTen LIKE ? OR kh.TenDangNhap LIKE ? OR kh.SoDienThoai LIKE ?';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= ' GROUP BY kh.MaKH, kh.HoTen, kh.SoDienThoai, kh.TenDangNhap, kh.TrangThai ORDER BY kh.MaKH DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();
?>
<div class="card">
  <div class="flex-between" style="margin-bottom:1rem;">
    <h2>Danh sách khách hàng (<?= count($customers) ?>)</h2>
    <form method="get" class="inline-actions">
      <input type="text" name="q" placeholder="Tên, SĐT, username..." value="<?= e($q) ?>" style="width:240px;">
      <button class="btn btn-secondary btn-sm" type="submit">Tìm</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã</th><th>Họ tên</th><th>Số điện thoại</th><th>Tên đăng nhập</th><th class="text-right">Số đơn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td>#<?= (int)$c['MaKH'] ?></td>
          <td><strong><?= e($c['HoTen']) ?></strong></td>
          <td><?= e($c['SoDienThoai']) ?></td>
          <td><?= e($c['TenDangNhap']) ?></td>
          <td class="text-right"><?= (int)$c['SoDon'] ?></td>
          <td><span class="badge <?= e(status_badge_class($c['TrangThai'])) ?>"><?= e(status_label($c['TrangThai'])) ?></span></td>
          <td>
            <form method="post" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_status">
              <input type="hidden" name="MaKH" value="<?= (int)$c['MaKH'] ?>">
              <input type="hidden" name="NextStatus" value="<?= $c['TrangThai'] === 'HoatDong' ? 'DaKhoa' : 'HoatDong' ?>">
              <button class="btn btn-sm <?= $c['TrangThai'] === 'HoatDong' ? 'btn-danger' : 'btn-primary' ?>"
                      type="submit"
                      data-confirm="<?= $c['TrangThai'] === 'HoatDong' ? 'Khóa tài khoản khách hàng này?' : 'Mở khóa tài khoản này?' ?>">
                <?= $c['TrangThai'] === 'HoatDong' ? 'Khóa tài khoản' : 'Mở khóa' ?>
              </button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_admin_footer(); ?>
