<?php
declare(strict_types=1);

const ONLINE_SHIPPING_FEE = 30000.00;

function db_for_update(PDO $pdo): string
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
}

function db_now(): string
{
    return date('Y-m-d H:i:s');
}

function is_username_taken(PDO $pdo, string $username, ?string $excludeTable = null, ?int $excludeId = null): bool
{
    $username = trim($username);

    $sqlKh = 'SELECT MaKH FROM KHACH_HANG WHERE TenDangNhap = ?';
    $paramsKh = [$username];
    if ($excludeTable === 'KHACH_HANG' && $excludeId !== null) {
        $sqlKh .= ' AND MaKH <> ?';
        $paramsKh[] = $excludeId;
    }
    $stmtKh = $pdo->prepare($sqlKh);
    $stmtKh->execute($paramsKh);
    if ($stmtKh->fetch()) {
        return true;
    }

    $sqlNv = 'SELECT MaNV FROM NHAN_VIEN WHERE TenDangNhap = ?';
    $paramsNv = [$username];
    if ($excludeTable === 'NHAN_VIEN' && $excludeId !== null) {
        $sqlNv .= ' AND MaNV <> ?';
        $paramsNv[] = $excludeId;
    }
    $stmtNv = $pdo->prepare($sqlNv);
    $stmtNv->execute($paramsNv);
    return (bool)$stmtNv->fetch();
}

function register_customer(PDO $pdo, string $hoTen, string $sdt, string $tenDangNhap, string $matKhau): int
{
    $hoTen = trim($hoTen);
    $sdt = trim($sdt);
    $tenDangNhap = trim($tenDangNhap);

    if ($hoTen === '' || $sdt === '' || $tenDangNhap === '' || $matKhau === '') {
        throw new RuntimeException('Vui lòng nhập đầy đủ thông tin đăng ký.');
    }
    if (strlen($matKhau) < 6) {
        throw new RuntimeException('Mật khẩu phải có ít nhất 6 ký tự.');
    }
    if (is_username_taken($pdo, $tenDangNhap)) {
        throw new RuntimeException('Tên đăng nhập đã tồn tại. Vui lòng chọn tên khác.');
    }

    $hash = password_hash($matKhau, PASSWORD_BCRYPT);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO KHACH_HANG (HoTen, SoDienThoai, TenDangNhap, MatKhau, TrangThai) VALUES (?, ?, ?, ?, 'HoatDong')"
        );
        $stmt->execute([$hoTen, $sdt, $tenDangNhap, $hash]);
        $maKH = (int)$pdo->lastInsertId();

        $stmtCart = $pdo->prepare('INSERT INTO GIO_HANG (MaKH) VALUES (?)');
        $stmtCart->execute([$maKH]);

        $pdo->commit();
        return $maKH;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function ensure_customer_cart(PDO $pdo, int $maKH): int
{
    $stmt = $pdo->prepare('SELECT MaGioHang FROM GIO_HANG WHERE MaKH = ?');
    $stmt->execute([$maKH]);
    $row = $stmt->fetch();
    if ($row) {
        return (int)$row['MaGioHang'];
    }

    $ins = $pdo->prepare('INSERT INTO GIO_HANG (MaKH) VALUES (?)');
    $ins->execute([$maKH]);
    return (int)$pdo->lastInsertId();
}

function add_to_cart(PDO $pdo, int $maKH, int $maSach, int $soLuong): void
{
    if ($soLuong <= 0) {
        throw new RuntimeException('Số lượng phải lớn hơn 0.');
    }

    $custStmt = $pdo->prepare('SELECT TrangThai FROM KHACH_HANG WHERE MaKH = ?');
    $custStmt->execute([$maKH]);
    $cust = $custStmt->fetch();
    if (!$cust || $cust['TrangThai'] !== 'HoatDong') {
        throw new RuntimeException('Tài khoản khách hàng không hoạt động.');
    }

    $bookStmt = $pdo->prepare('SELECT MaSach, TenSach, SoLuongTon, TrangThai FROM SACH WHERE MaSach = ?');
    $bookStmt->execute([$maSach]);
    $book = $bookStmt->fetch();
    if (!$book) {
        throw new RuntimeException('Không tìm thấy sách.');
    }
    if ($book['TrangThai'] !== 'DangKinhDoanh') {
        throw new RuntimeException('Sách này đã ngừng kinh doanh, không thể thêm vào giỏ.');
    }

    $maGioHang = ensure_customer_cart($pdo, $maKH);

    $itemStmt = $pdo->prepare('SELECT SoLuong FROM CHI_TIET_GIO_HANG WHERE MaGioHang = ? AND MaSach = ?');
    $itemStmt->execute([$maGioHang, $maSach]);
    $existing = $itemStmt->fetch();

    $newQty = ($existing ? (int)$existing['SoLuong'] : 0) + $soLuong;
    if ($newQty > (int)$book['SoLuongTon']) {
        throw new RuntimeException('Số lượng trong giỏ vượt quá tồn kho hiện tại (' . (int)$book['SoLuongTon'] . ' cuốn).');
    }

    if ($existing) {
        $upd = $pdo->prepare('UPDATE CHI_TIET_GIO_HANG SET SoLuong = ? WHERE MaGioHang = ? AND MaSach = ?');
        $upd->execute([$newQty, $maGioHang, $maSach]);
    } else {
        $ins = $pdo->prepare('INSERT INTO CHI_TIET_GIO_HANG (MaGioHang, MaSach, SoLuong) VALUES (?, ?, ?)');
        $ins->execute([$maGioHang, $maSach, $newQty]);
    }
}

function update_cart_item(PDO $pdo, int $maKH, int $maSach, int $soLuong): void
{
    if ($soLuong <= 0) {
        remove_from_cart($pdo, $maKH, $maSach);
        return;
    }

    $maGioHang = ensure_customer_cart($pdo, $maKH);
    $bookStmt = $pdo->prepare('SELECT SoLuongTon, TrangThai FROM SACH WHERE MaSach = ?');
    $bookStmt->execute([$maSach]);
    $book = $bookStmt->fetch();
    if (!$book || $book['TrangThai'] !== 'DangKinhDoanh') {
        throw new RuntimeException('Sách không còn kinh doanh.');
    }
    if ($soLuong > (int)$book['SoLuongTon']) {
        throw new RuntimeException('Số lượng vượt quá tồn kho hiện có (' . (int)$book['SoLuongTon'] . ' cuốn).');
    }

    $upd = $pdo->prepare('UPDATE CHI_TIET_GIO_HANG SET SoLuong = ? WHERE MaGioHang = ? AND MaSach = ?');
    $upd->execute([$soLuong, $maGioHang, $maSach]);
}

function remove_from_cart(PDO $pdo, int $maKH, int $maSach): void
{
    $maGioHang = ensure_customer_cart($pdo, $maKH);
    $del = $pdo->prepare('DELETE FROM CHI_TIET_GIO_HANG WHERE MaGioHang = ? AND MaSach = ?');
    $del->execute([$maGioHang, $maSach]);
}

function get_cart_items(PDO $pdo, int $maKH): array
{
    $maGioHang = ensure_customer_cart($pdo, $maKH);
    $stmt = $pdo->prepare(
        'SELECT ct.MaSach, ct.SoLuong, s.TenSach, s.GiaBan, s.SoLuongTon, s.HinhAnh, s.TrangThai
         FROM CHI_TIET_GIO_HANG ct
         JOIN SACH s ON s.MaSach = ct.MaSach
         WHERE ct.MaGioHang = ?
         ORDER BY s.TenSach'
    );
    $stmt->execute([$maGioHang]);
    return $stmt->fetchAll();
}

/**
 * Tạo phiếu nhập và cộng tồn kho + cập nhật GiaNhap trong cùng 1 transaction.
 * @param array<int, array{MaSach:int, SoLuong:int, DonGiaNhap:float}> $items
 */
function create_import_receipt(PDO $pdo, int $maNCC, int $maNV, array $items): int
{
    if (empty($items)) {
        throw new RuntimeException('Phiếu nhập phải có ít nhất một dòng sách.');
    }

    $nccStmt = $pdo->prepare('SELECT MaNCC FROM NHA_CUNG_CAP WHERE MaNCC = ?');
    $nccStmt->execute([$maNCC]);
    if (!$nccStmt->fetch()) {
        throw new RuntimeException('Nhà cung cấp không tồn tại.');
    }

    $nvStmt = $pdo->prepare("SELECT MaNV FROM NHAN_VIEN WHERE MaNV = ? AND TrangThai = 'HoatDong'");
    $nvStmt->execute([$maNV]);
    if (!$nvStmt->fetch()) {
        throw new RuntimeException('Nhân viên lập phiếu không hợp lệ hoặc đã bị khóa.');
    }

    $seenBooks = [];
    $normalized = [];
    $tongTien = 0.0;

    foreach ($items as $item) {
        $maSach = (int)($item['MaSach'] ?? 0);
        $tenSach = trim((string)($item['TenSach'] ?? ''));
        $soLuong = (int)($item['SoLuong'] ?? 0);
        $donGiaNhap = (float)($item['DonGiaNhap'] ?? -1);

        if (($maSach <= 0 && $tenSach === '') || $soLuong <= 0 || $donGiaNhap < 0) {
            throw new RuntimeException('Dữ liệu dòng nhập không hợp lệ (số lượng > 0, đơn giá >= 0).');
        }
        $key = $maSach > 0 ? 'id:' . $maSach : 'name:' . mb_strtolower($tenSach, 'UTF-8');
        if (isset($seenBooks[$key])) {
            throw new RuntimeException('Không được nhập trùng cùng một đầu sách trong một phiếu nhập.');
        }
        $seenBooks[$key] = true;
        $tongTien += $soLuong * $donGiaNhap;
        $normalized[] = [
            'MaSach' => $maSach,
            'TenSach' => $tenSach,
            'SoLuong' => $soLuong,
            'DonGiaNhap' => $donGiaNhap,
        ];
    }

    $forUpdate = db_for_update($pdo);
    $pdo->beginTransaction();
    try {
        $insPn = $pdo->prepare(
            'INSERT INTO PHIEU_NHAP (MaNCC, MaNV, NgayNhap, TongTien) VALUES (?, ?, ?, ?)'
        );
        $insPn->execute([$maNCC, $maNV, db_now(), round($tongTien, 2)]);
        $maPhieuNhap = (int)$pdo->lastInsertId();

        $selBook = $pdo->prepare('SELECT MaSach FROM SACH WHERE MaSach = ?' . $forUpdate);
        $findBook = $pdo->prepare('SELECT MaSach FROM SACH WHERE LOWER(TenSach) = LOWER(?) LIMIT 1');
        $findCategory = $pdo->prepare('SELECT MaTheLoai FROM THE_LOAI WHERE LOWER(TenTheLoai)=LOWER(?) LIMIT 1');
        $insDetail = $pdo->prepare(
            'INSERT INTO CHI_TIET_PHIEU_NHAP (MaPhieuNhap, MaSach, SoLuong, DonGiaNhap) VALUES (?, ?, ?, ?)'
        );
        $updBook = $pdo->prepare(
            'UPDATE SACH SET SoLuongTon = SoLuongTon + ?, GiaNhap = ? WHERE MaSach = ?'
        );

        foreach ($normalized as $row) {
            $maSach = (int)$row['MaSach'];
            if (!$maSach) {
                $findBook->execute([$row['TenSach']]);
                $maSach = (int)($findBook->fetchColumn() ?: 0);
                if (!$maSach) {
                    $findCategory->execute(['Chưa phân loại']);
                    $categoryId = (int)($findCategory->fetchColumn() ?: 0);
                    if (!$categoryId) {
                        $pdo->prepare('INSERT INTO THE_LOAI (TenTheLoai) VALUES (?)')->execute(['Chưa phân loại']);
                        $categoryId = (int)$pdo->lastInsertId();
                    }
                    $pdo->prepare('INSERT INTO SACH (TenSach, GiaNhap, GiaBan, SoLuongTon, MoTa, TrangThai, MaTheLoai) VALUES (?, ?, ?, 0, ?, ?, ?)')
                        ->execute([$row['TenSach'], $row['DonGiaNhap'], $row['DonGiaNhap'], 'Tự tạo từ phiếu nhập sách.', 'DangKinhDoanh', $categoryId]);
                    $maSach = (int)$pdo->lastInsertId();
                }
            } else {
                $selBook->execute([$maSach]);
                if (!$selBook->fetch()) throw new RuntimeException('Sách mã #' . $maSach . ' không tồn tại.');
            }
            $insDetail->execute([$maPhieuNhap, $maSach, $row['SoLuong'], round($row['DonGiaNhap'], 2)]);
            $updBook->execute([$row['SoLuong'], round($row['DonGiaNhap'], 2), $maSach]);
        }

        $pdo->commit();
        return $maPhieuNhap;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Bán hàng trực tiếp tại quầy (TrucTiep): bắt buộc MaNV, MaKH có thể NULL, PhiVanChuyen = 0, trừ kho & HoanThanh ngay.
 * @param array<int, array{MaSach:int, SoLuong:int}> $items
 */
function create_direct_sale(
    PDO $pdo,
    int $maNV,
    ?int $maKH,
    string $phuongThucThanhToan,
    string $trangThaiThanhToan,
    array $items,
    ?string $tenKhachHang = null
): int {
    if (empty($items)) {
        throw new RuntimeException('Đơn hàng phải có ít nhất một sách.');
    }
    if (!in_array($phuongThucThanhToan, ['TienMat', 'ChuyenKhoan'], true)) {
        throw new RuntimeException('Phương thức thanh toán không hợp lệ.');
    }
    if (!in_array($trangThaiThanhToan, ['ChuaThanhToan', 'DaThanhToan'], true)) {
        throw new RuntimeException('Trạng thái thanh toán không hợp lệ.');
    }

    $nvStmt = $pdo->prepare("SELECT MaNV FROM NHAN_VIEN WHERE MaNV = ? AND TrangThai = 'HoatDong'");
    $nvStmt->execute([$maNV]);
    if (!$nvStmt->fetch()) {
        throw new RuntimeException('Nhân viên bán hàng không hợp lệ hoặc đã bị khóa.');
    }

    if ($maKH !== null) {
        $khStmt = $pdo->prepare('SELECT MaKH FROM KHACH_HANG WHERE MaKH = ?');
        $khStmt->execute([$maKH]);
        if (!$khStmt->fetch()) {
            throw new RuntimeException('Khách hàng được chọn không tồn tại.');
        }
    }

    // Gộp số lượng nếu cùng một MaSach được chọn nhiều lần
    $merged = [];
    foreach ($items as $item) {
        $maSach = (int)($item['MaSach'] ?? 0);
        $soLuong = (int)($item['SoLuong'] ?? 0);
        if ($maSach <= 0 || $soLuong <= 0) {
            throw new RuntimeException('Sách và số lượng bán phải hợp lệ (> 0).');
        }
        $merged[$maSach] = ($merged[$maSach] ?? 0) + $soLuong;
    }

    $forUpdate = db_for_update($pdo);
    $pdo->beginTransaction();
    try {
        $selBook = $pdo->prepare(
            'SELECT MaSach, TenSach, GiaBan, SoLuongTon, TrangThai FROM SACH WHERE MaSach = ?' . $forUpdate
        );
        $orderLines = [];
        $tongTien = 0.0;

        foreach ($merged as $maSach => $qty) {
            $selBook->execute([$maSach]);
            $book = $selBook->fetch();
            if (!$book) {
                throw new RuntimeException('Không tìm thấy sách #' . $maSach);
            }
            if ($book['TrangThai'] !== 'DangKinhDoanh') {
                throw new RuntimeException('Sách "' . $book['TenSach'] . '" đã ngừng kinh doanh.');
            }
            if ((int)$book['SoLuongTon'] < $qty) {
                throw new RuntimeException('Sách "' . $book['TenSach'] . '" không đủ tồn kho (còn ' . (int)$book['SoLuongTon'] . ').');
            }
            $donGia = (float)$book['GiaBan'];
            $tongTien += $qty * $donGia;
            $orderLines[] = ['MaSach' => $maSach, 'SoLuong' => $qty, 'DonGia' => $donGia];
        }

        $insOrder = $pdo->prepare(
            "INSERT INTO DON_HANG (MaKH, MaNV, NgayDat, HinhThucMua, TongTien, PhuongThucThanhToan, TrangThaiThanhToan, TrangThaiDonHang, TenNguoiNhan, SDTNguoiNhan, DiaChiGiaoHang, PhiVanChuyen, DaTruKho)
             VALUES (?, ?, ?, 'TrucTiep', ?, ?, ?, 'HoanThanh', ?, NULL, NULL, 0.00, 1)"
        );
        $insOrder->execute([$maKH, $maNV, db_now(), round($tongTien, 2), $phuongThucThanhToan, $trangThaiThanhToan, trim((string)$tenKhachHang) ?: null]);
        $maDonHang = (int)$pdo->lastInsertId();

        $insDetail = $pdo->prepare('INSERT INTO CHI_TIET_DON_HANG (MaDonHang, MaSach, SoLuong, DonGia) VALUES (?, ?, ?, ?)');
        $deductStock = $pdo->prepare('UPDATE SACH SET SoLuongTon = SoLuongTon - ? WHERE MaSach = ?');

        foreach ($orderLines as $line) {
            $insDetail->execute([$maDonHang, $line['MaSach'], $line['SoLuong'], round($line['DonGia'], 2)]);
            $deductStock->execute([$line['SoLuong'], $line['MaSach']]);
        }

        $pdo->commit();
        return $maDonHang;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Khách đặt hàng Online: MaNV = NULL, PhiVanChuyen = 30.000đ, TrangThai = ChoXacNhan, DaTruKho = 0.
 */
function place_online_order(
    PDO $pdo,
    int $maKH,
    string $tenNguoiNhan,
    string $sdtNguoiNhan,
    string $diaChiGiaoHang,
    string $phuongThucThanhToan
): int {
    $tenNguoiNhan = trim($tenNguoiNhan);
    $sdtNguoiNhan = trim($sdtNguoiNhan);
    $diaChiGiaoHang = trim($diaChiGiaoHang);

    if ($tenNguoiNhan === '' || $sdtNguoiNhan === '' || $diaChiGiaoHang === '') {
        throw new RuntimeException('Vui lòng nhập đầy đủ họ tên người nhận, số điện thoại và địa chỉ giao hàng.');
    }
    if (!in_array($phuongThucThanhToan, ['TienMat', 'ChuyenKhoan'], true)) {
        throw new RuntimeException('Phương thức thanh toán không hợp lệ.');
    }

    $custStmt = $pdo->prepare("SELECT MaKH FROM KHACH_HANG WHERE MaKH = ? AND TrangThai = 'HoatDong'");
    $custStmt->execute([$maKH]);
    if (!$custStmt->fetch()) {
        throw new RuntimeException('Tài khoản khách hàng không hợp lệ hoặc đã bị khóa.');
    }

    $maGioHang = ensure_customer_cart($pdo, $maKH);
    $forUpdate = db_for_update($pdo);

    $pdo->beginTransaction();
    try {
        $cartStmt = $pdo->prepare(
            'SELECT ct.MaSach, ct.SoLuong, s.TenSach, s.GiaBan, s.SoLuongTon, s.TrangThai
             FROM CHI_TIET_GIO_HANG ct
             JOIN SACH s ON s.MaSach = ct.MaSach
             WHERE ct.MaGioHang = ?' . $forUpdate
        );
        $cartStmt->execute([$maGioHang]);
        $cartItems = $cartStmt->fetchAll();

        if (empty($cartItems)) {
            throw new RuntimeException('Giỏ hàng đang trống, không thể đặt hàng.');
        }

        $subTotal = 0.0;
        foreach ($cartItems as $item) {
            if ($item['TrangThai'] !== 'DangKinhDoanh') {
                throw new RuntimeException('Sách "' . $item['TenSach'] . '" đã ngừng kinh doanh. Vui lòng xóa khỏi giỏ.');
            }
            if ((int)$item['SoLuongTon'] < (int)$item['SoLuong']) {
                throw new RuntimeException('Sách "' . $item['TenSach'] . '" chỉ còn ' . (int)$item['SoLuongTon'] . ' cuốn trong kho.');
            }
            $subTotal += (int)$item['SoLuong'] * (float)$item['GiaBan'];
        }

        $tongTien = $subTotal + ONLINE_SHIPPING_FEE;

        $insOrder = $pdo->prepare(
            "INSERT INTO DON_HANG (MaKH, MaNV, NgayDat, HinhThucMua, TongTien, PhuongThucThanhToan, TrangThaiThanhToan, TrangThaiDonHang, TenNguoiNhan, SDTNguoiNhan, DiaChiGiaoHang, PhiVanChuyen, DaTruKho)
             VALUES (?, NULL, ?, 'Online', ?, ?, 'ChuaThanhToan', 'ChoXacNhan', ?, ?, ?, ?, 0)"
        );
        $insOrder->execute([
            $maKH,
            db_now(),
            round($tongTien, 2),
            $phuongThucThanhToan,
            $tenNguoiNhan,
            $sdtNguoiNhan,
            $diaChiGiaoHang,
            ONLINE_SHIPPING_FEE,
        ]);
        $maDonHang = (int)$pdo->lastInsertId();

        $insDetail = $pdo->prepare('INSERT INTO CHI_TIET_DON_HANG (MaDonHang, MaSach, SoLuong, DonGia) VALUES (?, ?, ?, ?)');
        foreach ($cartItems as $item) {
            $insDetail->execute([
                $maDonHang,
                (int)$item['MaSach'],
                (int)$item['SoLuong'],
                round((float)$item['GiaBan'], 2),
            ]);
        }

        $clearCart = $pdo->prepare('DELETE FROM CHI_TIET_GIO_HANG WHERE MaGioHang = ?');
        $clearCart->execute([$maGioHang]);

        $pdo->commit();
        return $maDonHang;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Nhân viên/Quản trị viên xác nhận đơn Online: gán MaNV, trừ kho, chuyển DangGiao, DaTruKho = 1.
 */
function confirm_online_order(PDO $pdo, int $maDonHang, int $maNV): void
{
    $nvStmt = $pdo->prepare("SELECT MaNV FROM NHAN_VIEN WHERE MaNV = ? AND TrangThai = 'HoatDong'");
    $nvStmt->execute([$maNV]);
    if (!$nvStmt->fetch()) {
        throw new RuntimeException('Nhân viên xác nhận không hợp lệ hoặc đã bị khóa.');
    }

    $forUpdate = db_for_update($pdo);
    $pdo->beginTransaction();
    try {
        $ordStmt = $pdo->prepare('SELECT * FROM DON_HANG WHERE MaDonHang = ?' . $forUpdate);
        $ordStmt->execute([$maDonHang]);
        $order = $ordStmt->fetch();

        if (!$order) {
            throw new RuntimeException('Không tìm thấy đơn hàng.');
        }
        if ($order['HinhThucMua'] !== 'Online') {
            throw new RuntimeException('Chỉ đơn hàng Online mới cần xác nhận.');
        }
        if ($order['TrangThaiDonHang'] !== 'ChoXacNhan' || (int)$order['DaTruKho'] === 1) {
            throw new RuntimeException('Đơn hàng không ở trạng thái chờ xác nhận hoặc đã trừ kho.');
        }

        $detStmt = $pdo->prepare('SELECT MaSach, SoLuong FROM CHI_TIET_DON_HANG WHERE MaDonHang = ?');
        $detStmt->execute([$maDonHang]);
        $details = $detStmt->fetchAll();
        if (empty($details)) {
            throw new RuntimeException('Đơn hàng không có chi tiết sách.');
        }

        $selBook = $pdo->prepare('SELECT TenSach, SoLuongTon, TrangThai FROM SACH WHERE MaSach = ?' . $forUpdate);
        foreach ($details as $d) {
            $selBook->execute([(int)$d['MaSach']]);
            $book = $selBook->fetch();
            if (!$book || $book['TrangThai'] !== 'DangKinhDoanh') {
                throw new RuntimeException('Có sách trong đơn đã ngừng kinh doanh, không thể xác nhận.');
            }
            if ((int)$book['SoLuongTon'] < (int)$d['SoLuong']) {
                throw new RuntimeException('Sách "' . $book['TenSach'] . '" không đủ tồn kho để xác nhận (còn ' . (int)$book['SoLuongTon'] . ').');
            }
        }

        $deduct = $pdo->prepare('UPDATE SACH SET SoLuongTon = SoLuongTon - ? WHERE MaSach = ?');
        foreach ($details as $d) {
            $deduct->execute([(int)$d['SoLuong'], (int)$d['MaSach']]);
        }

        $updOrder = $pdo->prepare(
            "UPDATE DON_HANG SET MaNV = ?, TrangThaiDonHang = 'DangGiao', DaTruKho = 1 WHERE MaDonHang = ?"
        );
        $updOrder->execute([$maNV, $maDonHang]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function complete_online_order(PDO $pdo, int $maDonHang, int $maNV, bool $markPaid = true): void
{
    $nvStmt = $pdo->prepare("SELECT MaNV FROM NHAN_VIEN WHERE MaNV = ? AND TrangThai = 'HoatDong'");
    $nvStmt->execute([$maNV]);
    if (!$nvStmt->fetch()) {
        throw new RuntimeException('Nhân viên xử lý không hợp lệ.');
    }

    $forUpdate = db_for_update($pdo);
    $pdo->beginTransaction();
    try {
        $ordStmt = $pdo->prepare('SELECT * FROM DON_HANG WHERE MaDonHang = ?' . $forUpdate);
        $ordStmt->execute([$maDonHang]);
        $order = $ordStmt->fetch();
        if (!$order) {
            throw new RuntimeException('Không tìm thấy đơn hàng.');
        }
        if ($order['TrangThaiDonHang'] !== 'DangGiao') {
            throw new RuntimeException('Chỉ đơn đang giao mới có thể chuyển sang hoàn thành.');
        }

        $assignedNv = $order['MaNV'] !== null ? (int)$order['MaNV'] : $maNV;
        $paymentStatus = $markPaid ? 'DaThanhToan' : $order['TrangThaiThanhToan'];

        $upd = $pdo->prepare(
            "UPDATE DON_HANG SET MaNV = ?, TrangThaiDonHang = 'HoanThanh', TrangThaiThanhToan = ? WHERE MaDonHang = ?"
        );
        $upd->execute([$assignedNv, $paymentStatus, $maDonHang]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function mark_order_paid(PDO $pdo, int $maDonHang): void
{
    $stmt = $pdo->prepare("SELECT TrangThaiDonHang FROM DON_HANG WHERE MaDonHang = ?");
    $stmt->execute([$maDonHang]);
    $order = $stmt->fetch();
    if (!$order) {
        throw new RuntimeException('Không tìm thấy đơn hàng.');
    }
    if ($order['TrangThaiDonHang'] === 'DaHuy') {
        throw new RuntimeException('Không thể cập nhật thanh toán cho đơn đã hủy.');
    }
    $upd = $pdo->prepare("UPDATE DON_HANG SET TrangThaiThanhToan = 'DaThanhToan' WHERE MaDonHang = ?");
    $upd->execute([$maDonHang]);
}

/**
 * Hủy đơn & hoàn kho an toàn theo cờ DaTruKho.
 * $actorRole: 'customer' | 'staff'
 */
function cancel_order(PDO $pdo, int $maDonHang, string $actorRole, int $actorId): void
{
    if (!in_array($actorRole, ['customer', 'staff'], true)) {
        throw new RuntimeException('Vai trò hủy đơn không hợp lệ.');
    }

    if ($actorRole === 'staff') {
        $nvStmt = $pdo->prepare("SELECT MaNV FROM NHAN_VIEN WHERE MaNV = ? AND TrangThai = 'HoatDong'");
        $nvStmt->execute([$actorId]);
        if (!$nvStmt->fetch()) {
            throw new RuntimeException('Tài khoản nhân viên không hợp lệ.');
        }
    }

    $forUpdate = db_for_update($pdo);
    $pdo->beginTransaction();
    try {
        $ordStmt = $pdo->prepare('SELECT * FROM DON_HANG WHERE MaDonHang = ?' . $forUpdate);
        $ordStmt->execute([$maDonHang]);
        $order = $ordStmt->fetch();

        if (!$order) {
            throw new RuntimeException('Không tìm thấy đơn hàng.');
        }
        if ($order['TrangThaiDonHang'] === 'HoanThanh') {
            throw new RuntimeException('Không thể hủy đơn hàng đã hoàn thành.');
        }
        if ($order['TrangThaiDonHang'] === 'DaHuy') {
            throw new RuntimeException('Đơn hàng đã được hủy trước đó.');
        }

        if ($actorRole === 'customer') {
            if ((int)$order['MaKH'] !== $actorId) {
                throw new RuntimeException('Bạn không có quyền hủy đơn hàng này.');
            }
            if ($order['TrangThaiDonHang'] !== 'ChoXacNhan') {
                throw new RuntimeException('Khách hàng chỉ được tự hủy đơn khi đang ở trạng thái Chờ xác nhận.');
            }
        }

        if ((int)$order['DaTruKho'] === 1) {
            $detStmt = $pdo->prepare('SELECT MaSach, SoLuong FROM CHI_TIET_DON_HANG WHERE MaDonHang = ?');
            $detStmt->execute([$maDonHang]);
            $details = $detStmt->fetchAll();

            $restore = $pdo->prepare('UPDATE SACH SET SoLuongTon = SoLuongTon + ? WHERE MaSach = ?');
            foreach ($details as $d) {
                $restore->execute([(int)$d['SoLuong'], (int)$d['MaSach']]);
            }
        }

        $newMaNV = $order['MaNV'];
        if ($actorRole === 'staff' && $newMaNV === null) {
            $newMaNV = $actorId;
        }

        $upd = $pdo->prepare(
            "UPDATE DON_HANG SET TrangThaiDonHang = 'DaHuy', DaTruKho = 0, MaNV = ? WHERE MaDonHang = ?"
        );
        $upd->execute([$newMaNV, $maDonHang]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function can_customer_review_book(PDO $pdo, int $maKH, int $maSach): bool
{
    $stmt = $pdo->prepare(
        "SELECT 1
         FROM DON_HANG dh
         JOIN CHI_TIET_DON_HANG ct ON ct.MaDonHang = dh.MaDonHang
         WHERE dh.MaKH = ? AND ct.MaSach = ? AND dh.TrangThaiDonHang = 'HoanThanh'
         LIMIT 1"
    );
    $stmt->execute([$maKH, $maSach]);
    if (!$stmt->fetch()) {
        return false;
    }

    $dup = $pdo->prepare('SELECT 1 FROM DANH_GIA WHERE MaKH = ? AND MaSach = ? LIMIT 1');
    $dup->execute([$maKH, $maSach]);
    return !$dup->fetch();
}

function submit_review(PDO $pdo, int $maKH, int $maSach, int $soSao, ?string $binhLuan): int
{
    if ($soSao < 1 || $soSao > 5) {
        throw new RuntimeException('Số sao đánh giá phải từ 1 đến 5.');
    }

    $custStmt = $pdo->prepare("SELECT MaKH FROM KHACH_HANG WHERE MaKH = ? AND TrangThai = 'HoatDong'");
    $custStmt->execute([$maKH]);
    if (!$custStmt->fetch()) {
        throw new RuntimeException('Tài khoản khách hàng không hoạt động.');
    }

    $bookStmt = $pdo->prepare('SELECT MaSach FROM SACH WHERE MaSach = ?');
    $bookStmt->execute([$maSach]);
    if (!$bookStmt->fetch()) {
        throw new RuntimeException('Sách không tồn tại.');
    }

    $boughtStmt = $pdo->prepare(
        "SELECT 1
         FROM DON_HANG dh
         JOIN CHI_TIET_DON_HANG ct ON ct.MaDonHang = dh.MaDonHang
         WHERE dh.MaKH = ? AND ct.MaSach = ? AND dh.TrangThaiDonHang = 'HoanThanh'
         LIMIT 1"
    );
    $boughtStmt->execute([$maKH, $maSach]);
    if (!$boughtStmt->fetch()) {
        throw new RuntimeException('Bạn chỉ có thể đánh giá sách từ đơn hàng đã hoàn thành.');
    }

    $dupStmt = $pdo->prepare('SELECT 1 FROM DANH_GIA WHERE MaKH = ? AND MaSach = ? LIMIT 1');
    $dupStmt->execute([$maKH, $maSach]);
    if ($dupStmt->fetch()) {
        throw new RuntimeException('Bạn đã đánh giá cuốn sách này rồi.');
    }

    $cleanComment = trim((string)$binhLuan);
    $ins = $pdo->prepare(
        'INSERT INTO DANH_GIA (MaKH, MaSach, SoSao, BinhLuan, NgayDanhGia) VALUES (?, ?, ?, ?, ?)'
    );
    $ins->execute([$maKH, $maSach, $soSao, $cleanComment === '' ? null : $cleanComment, db_now()]);
    return (int)$pdo->lastInsertId();
}

/**
 * Lấy bản đồ [MaSach => 'Tác giả A, Tác giả B'] cho danh sách mã sách.
 * @param int[] $bookIds
 * @return array<int, string>
 */
function fetch_authors_for_books(PDO $pdo, array $bookIds): array
{
    $bookIds = array_values(array_unique(array_map('intval', $bookIds)));
    if (empty($bookIds)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($bookIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT stg.MaSach, tg.TenTacGia
         FROM SACH_TAC_GIA stg
         JOIN TAC_GIA tg ON tg.MaTacGia = stg.MaTacGia
         WHERE stg.MaSach IN ($placeholders)
         ORDER BY tg.TenTacGia"
    );
    $stmt->execute($bookIds);

    $grouped = [];
    foreach ($stmt->fetchAll() as $row) {
        $grouped[(int)$row['MaSach']][] = $row['TenTacGia'];
    }

    $result = [];
    foreach ($grouped as $id => $names) {
        $result[$id] = implode(', ', $names);
    }
    return $result;
}
