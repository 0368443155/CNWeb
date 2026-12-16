<?php
// Khởi tạo session nếu chưa bắt đầu
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Đảm bảo đã có hàm app_url() từ config/db.php
if (!function_exists('app_url')) {
    require_once __DIR__ . '/../config/db.php';
}

$pageTitle = $pageTitle ?? 'Hệ thống Thi thử Tiếng Anh Trực tuyến';
$isLoggedIn = !empty($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? '';
$fullName = $_SESSION['full_name'] ?? '';

// Xác định trang chính theo vai trò người dùng
$dashboardUrl = app_url('index.php');
$dashboardLabel = 'Trang cá nhân';

if ($userRole === 'student') {
    $dashboardUrl = app_url('student/index.php');
    $dashboardLabel = 'Trang Thí sinh';
} elseif ($userRole === 'teacher') {
    $dashboardUrl = app_url('teacher/index.php');
    $dashboardLabel = 'Trang Giảng viên';
} elseif ($userRole === 'admin') {
    $dashboardUrl = app_url('admin/users.php');
    $dashboardLabel = 'Trang Quản trị';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>" class="brand">
                Thi thử Tiếng Anh Online
            </a>

            <nav class="nav">
                <a href="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>">Trang chủ</a>

                <?php if ($isLoggedIn): ?>
                    <span class="nav-user">
                        Xin chào, <strong><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></strong>
                    </span>
                    <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">
                        <?= htmlspecialchars($dashboardLabel, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <a href="<?= htmlspecialchars(app_url('logout.php'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline">
                        Đăng xuất
                    </a>
                <?php else: ?>
                    <a href="<?= htmlspecialchars(app_url('login.php'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline">
                        Đăng nhập
                    </a>
                    <a href="<?= htmlspecialchars(app_url('register.php'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">
                        Đăng ký
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container main-content">
