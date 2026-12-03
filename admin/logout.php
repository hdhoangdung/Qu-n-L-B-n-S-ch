<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

unset($_SESSION['staff_id']);
set_flash('info', 'Đã đăng xuất khỏi trang quản trị.');
redirect('admin/login.php');
