<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout_admin.php';

require_admin($pdo);
$staff = render_admin_header($pdo, 'Báo cáo doanh thu, tồn kho & lợi nhuận', 'reports');

$defaultFrom = date('Y-m-01');
$defaultTo = date('Y-m-d');
$from = $_GET['from'] ?? $defaultFrom;
$to = $_GET['to'] ?? $defaultTo;
$validFrom = is_string($from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && strtotime($from) !== false;
$validTo = is_string($to) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) && strtotime($to) !== false;
if (!$validFrom || !$validTo || $from > $to) {
    $from = $defaultFrom;
    $to = $defaultTo;
}
$fromDt = $from . ' 00:00:00';
$toDt = $to . ' 23:59:59';

// Tổng quan đơn hoàn thành + đã thanh toán trong kỳ
$summaryStmt = $pdo->prepare(
    "SELECT COUNT(*) AS SoDon, COALESCE(SUM(TongTien), 0) AS DoanhThu
     FROM DON_HANG
     WHERE TrangThaiDonHang = 'HoanThanh' AND TrangThaiThanhToan = 'DaThanhToan' AND NgayDat BETWEEN ? AND ?"
);
$summaryStmt->execute([$fromDt, $toDt]);
$summary = $summaryStmt->fetch();

$qtySoldStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(ct.SoLuong), 0) AS TongSachBan,
            COALESCE(SUM((ct.DonGia - s.GiaNhap) * ct.SoLuong), 0) AS LoiNhuanUocTinh
     FROM CHI_TIET_DON_HANG ct
     JOIN DON_HANG dh ON dh.MaDonHang = ct.MaDonHang
     JOIN SACH s ON s.MaSach = ct.MaSach
     WHERE dh.TrangThaiDonHang = 'HoanThanh' AND dh.NgayDat BETWEEN ? AND ?"
);
$qtySoldStmt->execute([$fromDt, $toDt]);
$salesMetrics = $qtySoldStmt->fetch();

// Doanh thu theo ngày
$byDayStmt = $pdo->prepare(
    "SELECT DATE(NgayDat) AS Ngay, COUNT(*) AS SoDon, SUM(TongTien) AS DoanhThu
     FROM DON_HANG
     WHERE TrangThaiDonHang = 'HoanThanh' AND TrangThaiThanhToan = 'DaThanhToan' AND NgayDat BETWEEN ? AND ?
     GROUP BY DATE(NgayDat)
     ORDER BY Ngay DESC"
);
$byDayStmt->execute([$fromDt, $toDt]);
$byDay = $byDayStmt->fetchAll();
$maxDayRevenue = max(1, ...array_map(static fn(array $row): float => (float)$row['DoanhThu'], $byDay ?: [['DoanhThu' => 0]]));

// Doanh thu theo tháng
$byMonth = $pdo->query(
    "SELECT DATE_FORMAT(NgayDat, '%Y-%m') AS Thang, COUNT(*) AS SoDon, SUM(TongTien) AS DoanhThu
     FROM DON_HANG
     WHERE TrangThaiDonHang = 'HoanThanh' AND TrangThaiThanhToan = 'DaThanhToan'
     GROUP BY DATE_FORMAT(NgayDat, '%Y-%m')
     ORDER BY Thang DESC
     LIMIT 12"
)->fetchAll();
$byMonth = array_reverse($byMonth);
$maxMonthRevenue = max(1, ...array_map(static fn(array $row): float => (float)$row['DoanhThu'], $byMonth ?: [['DoanhThu' => 0]]));

// Doanh thu theo hình thức mua
$byChannelStmt = $pdo->prepare(
    "SELECT HinhThucMua, COUNT(*) AS SoDon, SUM(TongTien) AS DoanhThu
     FROM DON_HANG
     WHERE TrangThaiDonHang = 'HoanThanh' AND TrangThaiThanhToan = 'DaThanhToan' AND NgayDat BETWEEN ? AND ?
     GROUP BY HinhThucMua"
);
$byChannelStmt->execute([$fromDt, $toDt]);
$byChannel = $byChannelStmt->fetchAll();

// Doanh thu theo nhân viên
$byStaffStmt = $pdo->prepare(
    "SELECT nv.HoTen, COUNT(dh.MaDonHang) AS SoDon, SUM(dh.TongTien) AS DoanhThu
     FROM DON_HANG dh
     JOIN NHAN_VIEN nv ON nv.MaNV = dh.MaNV
     WHERE dh.TrangThaiDonHang = 'HoanThanh' AND dh.TrangThaiThanhToan = 'DaThanhToan' AND dh.NgayDat BETWEEN ? AND ?
     GROUP BY nv.MaNV, nv.HoTen
     ORDER BY DoanhThu DESC"
);
$byStaffStmt->execute([$fromDt, $toDt]);
$byStaff = $byStaffStmt->fetchAll();

// Sách bán chạy
$topBooksStmt = $pdo->prepare(
    "SELECT s.MaSach, s.TenSach, SUM(ct.SoLuong) AS DaBan, SUM(ct.SoLuong * ct.DonGia) AS DoanhThuSach
     FROM CHI_TIET_DON_HANG ct
     JOIN DON_HANG dh ON dh.MaDonHang = ct.MaDonHang
     JOIN SACH s ON s.MaSach = ct.MaSach
     WHERE dh.TrangThaiDonHang = 'HoanThanh' AND dh.TrangThaiThanhToan = 'DaThanhToan' AND dh.NgayDat BETWEEN ? AND ?
     GROUP BY s.MaSach, s.TenSach
     ORDER BY DaBan DESC
     LIMIT 10"
);
$topBooksStmt->execute([$fromDt, $toDt]);
$topBooks = $topBooksStmt->fetchAll();

$inventoryPage = max(1, (int)($_GET['inventory_page'] ?? 1));
$inventoryPerPage = 10;
$inventoryTotal = (int)$pdo->query('SELECT COUNT(*) FROM SACH')->fetchColumn();
$inventoryPages = max(1, (int)ceil($inventoryTotal / $inventoryPerPage));
$inventoryPage = min($inventoryPage, $inventoryPages);
$inventoryOffset = ($inventoryPage - 1) * $inventoryPerPage;
$inventoryStmt = $pdo->query('SELECT MaSach, TenSach, SoLuongTon, GiaNhap, GiaBan, TrangThai FROM SACH ORDER BY SoLuongTon ASC, MaSach ASC LIMIT ' . $inventoryPerPage . ' OFFSET ' . $inventoryOffset);
$inventory = $inventoryStmt->fetchAll();
?>
<div class="card">
  <form method="get" class="inline-actions" style="align-items:flex-end;">
    <div class="form-group" style="margin-bottom:0;">
      <label for="from">Từ ngày</label>
      <div class="date-picker"><input id="from" type="text" data-date-picker value="<?= e(date('d/m/Y', strtotime($from))) ?>" autocomplete="off" aria-haspopup="dialog"><input type="hidden" name="from" data-date-value value="<?= e($from) ?>"></div>
    </div>
    <div class="form-group" style="margin-bottom:0;">
      <label for="to">Đến ngày</label>
      <div class="date-picker"><input id="to" type="text" data-date-picker value="<?= e(date('d/m/Y', strtotime($to))) ?>" autocomplete="off" aria-haspopup="dialog"><input type="hidden" name="to" data-date-value value="<?= e($to) ?>"></div>
    </div>
    <button class="btn btn-primary" type="submit">Xem báo cáo</button>
  </form>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Đơn hoàn thành &amp; đã thu tiền</div>
    <div class="stat-value"><?= (int)$summary['SoDon'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Tổng doanh thu đã thu</div>
    <div class="stat-value"><?= e(format_vnd($summary['DoanhThu'])) ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Tổng sách đã bán (đơn hoàn thành)</div>
    <div class="stat-value"><?= (int)$salesMetrics['TongSachBan'] ?> cuốn</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Lợi nhuận ước tính (*)</div>
    <div class="stat-value"><?= e(format_vnd($salesMetrics['LoiNhuanUocTinh'])) ?></div>
  </div>
</div>

<div class="alert alert-info">
  (*) Lưu ý: Lợi nhuận ước tính được tính bằng <code>(DonGia bán - GiaNhap hiện tại của sách) × SoLuong</code> trên các đơn <strong>Hoàn thành</strong>. Đây là giá trị ước tính tham khảo theo phạm vi đề tài, không phải giá vốn lịch sử kế toán. Doanh thu tính trên đơn <strong>Hoàn thành</strong> và <strong>Đã thanh toán</strong>.
</div>

<section class="card report-trend" aria-label="Biểu đồ doanh thu">
  <div class="flex-between"><div><span class="eyebrow">Xu hướng</span><h2>Doanh thu theo thời gian</h2></div><span class="badge badge-primary">Đơn đã hoàn thành và thanh toán</span></div>
  <div class="report-chart-grid">
    <div><h3>Theo ngày trong kỳ</h3><?php if (!$byDay): ?><p class="text-muted">Chưa có doanh thu trong khoảng ngày này.</p><?php endif; ?>
      <?php foreach (array_slice(array_reverse($byDay), -14) as $row): $percent = (int)round((float)$row['DoanhThu'] / $maxDayRevenue * 100); ?>
        <div class="report-bar-row"><span><?= e(date('d/m', strtotime($row['Ngay']))) ?></span><div class="report-bar-track"><i style="width:<?= $percent ?>%"></i></div><strong><?= e(format_vnd($row['DoanhThu'])) ?></strong></div>
      <?php endforeach; ?>
    </div>
    <div><h3>12 tháng gần nhất</h3><?php if (!$byMonth): ?><p class="text-muted">Chưa có dữ liệu doanh thu.</p><?php endif; ?>
      <?php foreach ($byMonth as $row): $percent = (int)round((float)$row['DoanhThu'] / $maxMonthRevenue * 100); ?>
        <div class="report-bar-row"><span><?= e(date('m/Y', strtotime($row['Thang'] . '-01'))) ?></span><div class="report-bar-track"><i style="width:<?= $percent ?>%"></i></div><strong><?= e(format_vnd($row['DoanhThu'])) ?></strong></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<div class="form-grid">
  <section class="card">
    <h2>Doanh thu theo hình thức mua</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Hình thức</th><th class="text-right">Số đơn</th><th class="text-right">Doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($byChannel as $row): ?>
          <tr>
            <td><?= e(status_label($row['HinhThucMua'])) ?></td>
            <td class="text-right"><?= (int)$row['SoDon'] ?></td>
            <td class="text-right"><strong><?= e(format_vnd($row['DoanhThu'])) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <h2>Doanh thu theo nhân viên phụ trách</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Nhân viên</th><th class="text-right">Số đơn</th><th class="text-right">Doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($byStaff as $row): ?>
          <tr>
            <td><?= e($row['HoTen']) ?></td>
            <td class="text-right"><?= (int)$row['SoDon'] ?></td>
            <td class="text-right"><strong><?= e(format_vnd($row['DoanhThu'])) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<div class="form-grid" style="margin-top:1rem;">
  <section class="card">
    <h2>Doanh thu theo ngày</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ngày</th><th class="text-right">Số đơn</th><th class="text-right">Doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($byDay as $row): ?>
          <tr>
            <td><?= e($row['Ngay']) ?></td>
            <td class="text-right"><?= (int)$row['SoDon'] ?></td>
            <td class="text-right"><strong><?= e(format_vnd($row['DoanhThu'])) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <h2>Doanh thu 12 tháng gần nhất</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Tháng</th><th class="text-right">Số đơn</th><th class="text-right">Doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($byMonth as $row): ?>
          <tr>
            <td><?= e($row['Thang']) ?></td>
            <td class="text-right"><?= (int)$row['SoDon'] ?></td>
            <td class="text-right"><strong><?= e(format_vnd($row['DoanhThu'])) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<div class="form-grid" style="margin-top:1rem;">
  <section class="card">
    <h2>Top 10 sách bán chạy</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Sách</th><th class="text-right">Số lượng bán</th><th class="text-right">Tiền sách</th></tr></thead>
        <tbody>
        <?php foreach ($topBooks as $row): ?>
          <tr>
            <td><?= e($row['TenSach']) ?></td>
            <td class="text-right"><strong><?= (int)$row['DaBan'] ?></strong></td>
            <td class="text-right"><?= e(format_vnd($row['DoanhThuSach'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card" id="inventory">
    <div class="flex-between"><h2>Báo cáo tồn kho hiện tại (<?= $inventoryTotal ?>)</h2><span class="text-muted">Trang <?= $inventoryPage ?> / <?= $inventoryPages ?></span></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Sách</th><th class="text-right">Tồn kho</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($inventory as $row): ?>
          <tr>
            <td><?= e($row['TenSach']) ?></td>
            <td class="text-right"><strong><?= (int)$row['SoLuongTon'] ?></strong></td>
            <td><span class="badge <?= e(status_badge_class($row['TrangThai'])) ?>"><?= e(status_label($row['TrangThai'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($inventoryPages > 1): ?><nav class="pagination" aria-label="Phân trang báo cáo tồn kho"><?php for ($i=1;$i<=$inventoryPages;$i++): ?><a class="pagination-link<?= $i===$inventoryPage?' active':'' ?>" href="<?= e(url('admin/reports.php?' . http_build_query(['from'=>$from,'to'=>$to,'inventory_page'=>$i]) . '#inventory')) ?>" <?= $i===$inventoryPage?'aria-current="page"':'' ?>><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
  </section>
</div>
<?php render_admin_footer(); ?>
