<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout_customer.php';

$isCartAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
    || ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json'
    || ($_POST['ajax'] ?? '') === '1'
    || (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($_GET['fragment'] ?? '') === '1');
$customer = current_customer($pdo);
if (!$customer && $isCartAjax) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'authenticated' => false,
        'error' => 'Đăng nhập để thêm sách vào giỏ hàng.',
        'loginUrl' => url('login.php'),
        'registerUrl' => url('register.php'),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
$customer ??= require_customer($pdo);
$maKH = (int)$customer['MaKH'];

function send_cart_json(PDO $pdo, int $maKH, string $message = ''): never
{
    $items = get_cart_items($pdo, $maKH);
    $cartItems = array_map(static fn(array $item): array => [
        'id' => (int)$item['MaSach'],
        'name' => (string)$item['TenSach'],
        'quantity' => (int)$item['SoLuong'],
        'stock' => (int)$item['SoLuongTon'],
        'price' => (float)$item['GiaBan'],
        'cover' => book_cover_src($item['HinhAnh']),
    ], $items);
    $count = array_sum(array_column($cartItems, 'quantity'));
    $subtotal = array_sum(array_map(static fn(array $item): float => $item['price'] * $item['quantity'], $cartItems));

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'authenticated' => true,
        'items' => $cartItems,
        'count' => $count,
        'subtotal' => $subtotal,
        'message' => $message,
        'cartUrl' => url('cart.php'),
        'checkoutUrl' => url('checkout.php'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['fragment'] ?? '') === '1') {
    send_cart_json($pdo, $maKH);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $maSach = (int)($_POST['MaSach'] ?? 0);
    $error = '';
    try {
        if ($action === 'add') {
            $qty = (int)($_POST['SoLuong'] ?? 1);
            add_to_cart($pdo, $maKH, $maSach, $qty);
            $message = 'Đã thêm sách vào giỏ hàng.';
        } elseif ($action === 'update') {
            $qty = (int)($_POST['SoLuong'] ?? 1);
            update_cart_item($pdo, $maKH, $maSach, $qty);
            $message = 'Đã cập nhật số lượng trong giỏ.';
        } elseif ($action === 'remove') {
            remove_from_cart($pdo, $maKH, $maSach);
            $message = 'Đã xóa sách khỏi giỏ hàng.';
        } else {
            throw new RuntimeException('Thao tác giỏ hàng không hợp lệ.');
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
    if ($isCartAjax) {
        if ($error !== '') {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => $error], JSON_UNESCAPED_UNICODE);
            exit;
        }
        send_cart_json($pdo, $maKH, $message);
    }
    set_flash($error === '' ? ($action === 'remove' ? 'info' : 'success') : 'danger', $error ?: $message);
    redirect('cart.php');
}

$items = get_cart_items($pdo, $maKH);
$subTotal = 0.0;
foreach ($items as $it) {
    $subTotal += (int)$it['SoLuong'] * (float)$it['GiaBan'];
}

render_customer_header($pdo, 'Giỏ hàng', 'cart');
?>
<h1>Giỏ hàng của bạn</h1>

<?php if (empty($items)): ?>
  <div class="card" data-reveal="up">
    <p class="text-muted">Giỏ hàng đang trống.</p>
    <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Khám phá danh mục sách</a>
  </div>
<?php else: ?>
  <div class="card" data-reveal="up">
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Sách</th><th class="text-right">Đơn giá</th><th style="width:190px;">Số lượng</th><th class="text-right">Thành tiền</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <?php
            $line = (int)$it['SoLuong'] * (float)$it['GiaBan'];
            $unavailable = $it['TrangThai'] !== 'DangKinhDoanh' || (int)$it['SoLuongTon'] < (int)$it['SoLuong'];
          ?>
          <tr>
            <td>
              <a href="<?= e(url('book.php?id=' . (int)$it['MaSach'])) ?>"><strong><?= e($it['TenSach']) ?></strong></a><br>
              <span class="text-muted">Tồn kho hiện tại: <?= (int)$it['SoLuongTon'] ?></span>
              <?php if ($unavailable): ?>
                <div class="badge badge-danger" style="margin-top:0.25rem;">Cần kiểm tra lại trạng thái/tồn kho</div>
              <?php endif; ?>
            </td>
            <td class="text-right"><?= e(format_vnd($it['GiaBan'])) ?></td>
            <td>
              <form method="post" class="inline-actions">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="MaSach" value="<?= (int)$it['MaSach'] ?>">
                <input type="number" name="SoLuong" min="1" max="<?= max(1, (int)$it['SoLuongTon']) ?>" value="<?= (int)$it['SoLuong'] ?>" style="width:80px;" aria-label="Số lượng">
                <button class="btn btn-secondary btn-sm" type="submit">Lưu</button>
              </form>
            </td>
            <td class="text-right"><strong><?= e(format_vnd($line)) ?></strong></td>
            <td>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="MaSach" value="<?= (int)$it['MaSach'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Xóa</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3" class="text-right">Tạm tính tiền sách</th>
            <th class="text-right"><?= e(format_vnd($subTotal)) ?></th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>
    <div class="flex-between" style="margin-top:1rem;">
      <a class="btn btn-secondary" href="<?= e(url('index.php')) ?>">← Tiếp tục chọn sách</a>
      <a class="btn btn-accent" href="<?= e(url('checkout.php')) ?>">Tiến hành đặt hàng (Phí ship <?= e(format_vnd(ONLINE_SHIPPING_FEE)) ?>)</a>
    </div>
  </div>
<?php endif; ?>
<?php render_customer_footer(); ?>
