<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

unset($_SESSION['customer_id']);
set_flash('info', 'Bạn đã đăng xuất.');
redirect('index.php');
