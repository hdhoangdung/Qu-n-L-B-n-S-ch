<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout_customer.php';

$q = trim($_GET['q'] ?? '');
$catId = (int)($_GET['cat'] ?? 0);
$authorId = (int)($_GET['author'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;

$categories = $pdo->query('SELECT * FROM THE_LOAI ORDER BY TenTheLoai')->fetchAll();
$authors = $pdo->query('SELECT * FROM TAC_GIA ORDER BY TenTacGia')->fetchAll();

$totalActiveBooks = (int)$pdo->query("SELECT COUNT(*) FROM SACH WHERE TrangThai = 'DangKinhDoanh'")->fetchColumn();
$totalCategories = count($categories);

$where = " WHERE s.TrangThai = 'DangKinhDoanh'";
$params = [];

if ($q !== '') {
    $where .= ' AND s.TenSach LIKE ?';
    $params[] = '%' . $q . '%';
}
if ($catId > 0) {
    $where .= ' AND s.MaTheLoai = ?';
    $params[] = $catId;
}
if ($authorId > 0) {
    $where .= ' AND stg.MaTacGia = ?';
    $params[] = $authorId;
}
$countStmt = $pdo->prepare(
    'SELECT COUNT(DISTINCT s.MaSach) FROM SACH s LEFT JOIN SACH_TAC_GIA stg ON stg.MaSach = s.MaSach' . $where
);
$countStmt->execute($params);
$totalBooks = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalBooks / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT DISTINCT s.*, tl.TenTheLoai
        FROM SACH s
        JOIN THE_LOAI tl ON tl.MaTheLoai = s.MaTheLoai
        LEFT JOIN SACH_TAC_GIA stg ON stg.MaSach = s.MaSach' . $where .
        ' ORDER BY s.MaSach DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$bookIds = array_column($books, 'MaSach');
$bookAuthors = fetch_authors_for_books($pdo, $bookIds);

// Lấy điểm đánh giá trung bình thực tế từ DANH_GIA
$ratingMap = [];
if (!empty($bookIds)) {
    $ph = implode(',', array_fill(0, count($bookIds), '?'));
    $rStmt = $pdo->prepare(
        "SELECT MaSach, AVG(SoSao) AS AvgSao, COUNT(*) AS SoDanhGia
         FROM DANH_GIA
         WHERE MaSach IN ($ph)
         GROUP BY MaSach"
    );
    $rStmt->execute($bookIds);
    foreach ($rStmt->fetchAll() as $r) {
        $ratingMap[(int)$r['MaSach']] = [
            'avg' => (float)$r['AvgSao'],
            'count' => (int)$r['SoDanhGia'],
        ];
    }
}

$customer = current_customer($pdo);
render_customer_header($pdo, 'Danh mục sách', 'home', true);
?>

<section class="hero-editorial">
  <div class="container">
    <div class="hero-grid">
      <div class="hero-anim-left">
        <span class="eyebrow">Hiệu Sách Minh Tâm • Trực tiếp &amp; Online</span>
        <h1>Những trang sách mở ra thế giới mới</h1>
        <p class="hero-subtitle">
          Tuyển chọn sách văn học, kỹ năng, kinh tế và công nghệ. Đặt mua trực tuyến dễ dàng hoặc ghé chọn trực tiếp tại cửa hàng với kho sách đồng bộ.
        </p>
        <div class="hero-ctas">
          <a class="btn-hero-light" href="#tu-sach">Khám phá tủ sách</a>
          <?php if ($customer): ?>
            <a class="btn-hero-outline" href="<?= e(url('orders.php')) ?>">Đơn hàng của tôi</a>
          <?php else: ?>
            <a class="btn-hero-outline" href="<?= e(url('register.php')) ?>">Đăng ký thành viên</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="hero-showcase-card hero-anim-right" aria-label="Thông tin dịch vụ">
        <div class="hero-showcase-stat">
          <div>
            <div data-reveal="up" data-count-up="<?= (int)$totalActiveBooks ?>" data-count-suffix="+" style="font-family:var(--font-heading);font-size:2rem;color:#FFFFFF;"><?= (int)$totalActiveBooks ?>+</div>
            <div style="font-size:0.84rem;color:var(--color-on-dark-muted);">Đầu sách đang bán</div>
          </div>
          <div>
            <div style="font-family:var(--font-heading);font-size:2rem;color:#FFFFFF;">30.000 ₫</div>
            <div style="font-size:0.84rem;color:var(--color-on-dark-muted);">Phí giao hàng đồng giá</div>
          </div>
        </div>
      </div>
    </div>

    <div class="hero-strip hero-anim-up hero-anim-up--delayed">
      <span>Thể loại sách nổi bật tại cửa hàng (<?= $totalCategories ?> chuyên mục)</span>
      <div class="hero-strip-items">
        <div class="hero-strip-track">
          <?php for ($copy = 0; $copy < 2; $copy++): ?>
            <div class="hero-strip-group" <?= $copy === 1 ? 'aria-hidden="true" inert' : '' ?>>
              <?php foreach (array_slice($categories, 0, 5) as $cat): ?>
                <a class="hero-strip-pill" <?= $copy === 1 ? 'tabindex="-1"' : '' ?> href="<?= e(url('index.php?cat=' . (int)$cat['MaTheLoai'] . '#tu-sach')) ?>">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                  <span><?= e($cat['TenTheLoai']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endfor; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section id="tu-sach" class="container editorial-section" style="padding-top:1rem;">
  <div class="section-header-split" data-reveal="up">
    <div>
      <span class="eyebrow">Danh mục hiện có</span>
      <h2 style="margin-bottom:0.25rem;">Tủ sách chọn lọc</h2>
    </div>
    <p class="text-muted" style="margin:0;max-width:420px;">
      Tìm kiếm theo tên sách, lọc theo thể loại hoặc tác giả yêu thích của bạn.
    </p>
  </div>

  <form method="get" action="<?= e(url('index.php')) ?>#tu-sach" class="filter-bar" data-reveal="up" aria-label="Tìm kiếm và lọc sách">
    <input type="text" name="q" placeholder="Tìm theo tên sách..." value="<?= e($q) ?>" aria-label="Tìm theo tên sách">
    <select name="cat" aria-label="Lọc theo thể loại">
      <option value="0">Tất cả thể loại</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['MaTheLoai'] ?>" <?= $catId === (int)$c['MaTheLoai'] ? 'selected' : '' ?>><?= e($c['TenTheLoai']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="author" aria-label="Lọc theo tác giả">
      <option value="0">Tất cả tác giả</option>
      <?php foreach ($authors as $a): ?>
        <option value="<?= (int)$a['MaTacGia'] ?>" <?= $authorId === (int)$a['MaTacGia'] ? 'selected' : '' ?>><?= e($a['TenTacGia']) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="inline-actions">
      <button class="btn btn-primary" type="submit">Tìm kiếm</button>
      <?php if ($q !== '' || $catId > 0 || $authorId > 0): ?>
        <a class="btn btn-secondary" href="<?= e(url('index.php#tu-sach')) ?>">Đặt lại</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (empty($books)): ?>
    <div class="card card-sand" data-reveal="up">
      <p class="text-muted" style="margin:0;">Không tìm thấy cuốn sách nào phù hợp với điều kiện lọc.</p>
    </div>
  <?php else: ?>
    <div class="book-grid">
      <?php foreach ($books as $idx => $b): ?>
        <?php
          $id = (int)$b['MaSach'];
          $delay = ($idx % 3) * 80;
          $rating = $ratingMap[$id] ?? null;
        ?>
        <article class="book-card" data-reveal="up" data-delay="<?= $delay ?>">
          <a class="book-cover-wrap" href="<?= e(url('book.php?id=' . $id)) ?>">
            <img class="book-cover" src="<?= e(book_cover_src($b['HinhAnh'])) ?>" alt="<?= e($b['TenSach']) ?>" loading="lazy">
          </a>

          <div class="book-meta-row">
            <span class="genre-pill"><?= e($b['TenTheLoai']) ?></span>
            <span class="rating-meta">
              <svg class="star-icon" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
              <?php if ($rating): ?>
                <?= number_format($rating['avg'], 1, ',', '') ?> (<?= $rating['count'] ?>)
              <?php else: ?>
                Chưa có đánh giá
              <?php endif; ?>
            </span>
          </div>

          <div class="book-body">
            <h3 class="book-title"><a href="<?= e(url('book.php?id=' . $id)) ?>"><?= e($b['TenSach']) ?></a></h3>
            <div class="book-meta">Tác giả: <?= e($bookAuthors[$id] ?? 'Đang cập nhật') ?></div>
            <?php if (!empty($b['MoTa'])): ?>
              <p class="book-excerpt"><?= e($b['MoTa']) ?></p>
            <?php endif; ?>
            <div class="book-meta">
              <?= (int)$b['SoLuongTon'] > 0 ? 'Còn ' . (int)$b['SoLuongTon'] . ' cuốn' : '<span class="badge badge-danger">Tạm hết hàng</span>' ?>
            </div>

            <div class="book-footer-row">
              <span class="book-price"><?= e(format_vnd($b['GiaBan'])) ?></span>
              <div class="inline-actions">
                <?php if ((int)$b['SoLuongTon'] > 0): ?>
                  <form method="post" action="<?= e(url('cart.php')) ?>" data-cart-add data-login-url="<?= e(url('login.php')) ?>" data-register-url="<?= e(url('register.php')) ?>" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="MaSach" value="<?= $id ?>">
                    <input type="hidden" name="SoLuong" value="1">
                    <?php if ($customer): ?>
                      <button class="btn btn-primary btn-sm" type="submit">+ Giỏ</button>
                    <?php else: ?>
                      <button class="btn btn-primary btn-sm" type="button" data-cart-guest-open data-login-url="<?= e(url('login.php')) ?>" data-register-url="<?= e(url('register.php')) ?>">+ Giỏ</button>
                    <?php endif; ?>
                  </form>
                <?php endif; ?>
                <a class="link-arrow" href="<?= e(url('book.php?id=' . $id)) ?>">
                  <span>Chi tiết</span>
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if ($totalPages > 1): ?>
      <nav class="pagination" aria-label="Phân trang tủ sách">
        <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
          <?php $pageQuery = http_build_query(['q' => $q, 'cat' => $catId, 'author' => $authorId, 'page' => $pageNumber]); ?>
          <a class="pagination-link<?= $pageNumber === $page ? ' active' : '' ?>" href="<?= e(url('index.php?' . $pageQuery . '#tu-sach')) ?>" <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>><?= $pageNumber ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>

<section id="ve-hieu-sach" class="about-band">
  <div class="container about-grid">
    <div data-reveal="left">
      <span class="eyebrow">Về hiệu sách</span>
      <h2>Kết hợp trải nghiệm mua tại quầy và đặt sách trực tuyến</h2>
      <p class="text-muted">
        Hiệu Sách Minh Tâm vận hành trên một kho dữ liệu thống nhất: dù bạn ghé mua trực tiếp tại cửa hàng hay đặt qua website, số lượng tồn kho và đơn giá đều được kiểm soát chính xác theo từng giao dịch.
      </p>
      <div class="inline-actions" style="margin-top:1.25rem;">
        <a class="btn btn-primary" href="#tu-sach">Xem danh mục sách</a>
        <a class="btn btn-secondary" href="#hoi-dap">Xem quy trình đặt hàng</a>
      </div>
    </div>

    <div class="about-visual" data-reveal="right">
      <img src="<?= e(url('assets/images/litera/book-stack.webp')) ?>" alt="Những cuốn sách được xếp trên bàn trong một góc đọc ấm cúng" loading="lazy" decoding="async">
      <span class="about-visual-caption">Một góc nhỏ dành cho những trang sách hay</span>
    </div>
    <div class="about-stats-stack">
      <div class="editorial-stat-card" data-reveal="up">
        <div class="editorial-stat-num">1 Kho</div>
        <h3 style="font-size:1.1rem;margin-bottom:0.35rem;">Đồng bộ tức thì</h3>
        <p class="text-muted" style="margin:0;">Hạn chế sai lệch tồn kho giữa đơn bán tại quầy và đơn đặt hàng online.</p>
      </div>
      <div class="editorial-stat-card" data-reveal="up" data-delay="200">
        <div class="editorial-stat-num">30.000 ₫</div>
        <h3 style="font-size:1.1rem;margin-bottom:0.35rem;">Phí ship cố định</h3>
        <p class="text-muted" style="margin:0;">Áp dụng rõ ràng cho mọi đơn giao hàng toàn quốc, không phụ phí ẩn.</p>
      </div>
      <div class="editorial-stat-card" data-reveal="up" data-delay="400">
        <div class="editorial-stat-num">100%</div>
        <h3 style="font-size:1.1rem;margin-bottom:0.35rem;">Giữ nguyên đơn giá</h3>
        <p class="text-muted" style="margin:0;">Đơn hàng luôn giữ đúng mức giá tại thời điểm khách hàng đặt mua.</p>
      </div>
      <div class="editorial-stat-card" data-reveal="up" data-delay="600">
        <div class="editorial-stat-num">★ Thực tế</div>
        <h3 style="font-size:1.1rem;margin-bottom:0.35rem;">Đánh giá xác thực</h3>
        <p class="text-muted" style="margin:0;">Chỉ bạn đọc đã hoàn thành đơn mua mới có thể gửi nhận xét về sách.</p>
      </div>
    </div>
  </div>
</section>

<section class="reading-cta" data-reveal="up">
  <div class="container reading-cta-inner">
    <div>
      <span class="eyebrow">Sẵn sàng đọc</span>
      <h2>Chọn câu chuyện tiếp theo của bạn</h2>
      <p>Sách có sẵn tại cửa hàng, đặt trực tuyến dễ dàng và giao tận nơi.</p>
    </div>
    <div class="hero-ctas">
      <a class="btn-hero-light" href="#tu-sach">Khám phá tủ sách</a>
      <?php if (!$customer): ?>
        <a class="btn-hero-outline" href="<?= e(url('register.php')) ?>">Đăng ký thành viên</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section id="hoi-dap" class="container editorial-section">
  <div class="faq-grid" data-faq>
    <div data-reveal="left">
      <span class="eyebrow">Hỏi đáp</span>
      <h2>Những thắc mắc thường gặp khi mua sách</h2>
      <p class="text-muted">
        Thông tin về phí vận chuyển, quy trình xác nhận đơn, hủy đơn và đánh giá sách tại Hiệu Sách Minh Tâm.
      </p>
    </div>

    <div class="faq-list" data-reveal="right">
      <div class="faq-item is-open">
        <button class="faq-trigger" type="button" aria-expanded="true">
          <span>Phí vận chuyển cho đơn hàng Online được tính như thế nào?</span>
          <svg class="faq-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="faq-panel">
          <div class="faq-panel-inner">
            <div class="faq-panel-body">
              Mọi đơn đặt hàng Online đều áp dụng phí giao hàng đồng giá <strong>30.000 ₫/đơn</strong>. Nếu bạn đến mua trực tiếp tại quầy, phí vận chuyển là 0 ₫.
            </div>
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-trigger" type="button" aria-expanded="false">
          <span>Khi nào tôi có thể tự hủy đơn hàng trên website?</span>
          <svg class="faq-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="faq-panel">
          <div class="faq-panel-inner">
            <div class="faq-panel-body">
              Bạn có thể tự hủy đơn hàng trong mục <strong>Đơn hàng</strong> khi đơn đang ở trạng thái <strong>Chờ xác nhận</strong>. Khi đơn đã chuyển sang <strong>Đang giao</strong>, vui lòng liên hệ nhân viên cửa hàng để được hỗ trợ hủy và hoàn kho.
            </div>
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-trigger" type="button" aria-expanded="false">
          <span>Điều kiện để viết đánh giá cho một cuốn sách là gì?</span>
          <svg class="faq-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="faq-panel">
          <div class="faq-panel-inner">
            <div class="faq-panel-body">
              Tài khoản khách hàng cần đăng nhập và có ít nhất một đơn hàng chứa cuốn sách đó ở trạng thái <strong>Hoàn thành</strong>. Mỗi khách hàng được đánh giá một lần cho mỗi đầu sách.
            </div>
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-trigger" type="button" aria-expanded="false">
          <span>Cửa hàng hỗ trợ những phương thức thanh toán nào?</span>
          <svg class="faq-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="faq-panel">
          <div class="faq-panel-inner">
            <div class="faq-panel-body">
              Bạn có thể chọn <strong>Tiền mặt</strong> (tại quầy hoặc COD khi nhận hàng) hoặc <strong>Chuyển khoản ngân hàng</strong> khi đặt đơn.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php render_customer_footer(true); ?>
