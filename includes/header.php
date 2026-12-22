<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$flash = get_flash();
$pageTitle = $pageTitle ?? 'Trang chủ';
$isLoggedIn = is_logged_in();
$userRole = $_SESSION['role'] ?? '';
$fullName = $_SESSION['full_name'] ?? '';
$navMenu = $isLoggedIn ? role_menu($userRole) : [];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Thi thử Tiếng Anh</title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= e(app_url('index.php')) ?>">Thi thử Tiếng Anh Online</a>
    <nav>
        <a href="<?= e(app_url('index.php')) ?>">Trang chủ</a>
        <?php if ($isLoggedIn): ?>
            <?php foreach ($navMenu as $label => $path): ?>
                <a href="<?= e(app_url($path)) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <span class="topbar-user">Xin chào, <strong><?= e($fullName) ?></strong></span>
            <a href="<?= e(app_url('logout.php')) ?>">Đăng xuất</a>
        <?php else: ?>
            <a href="<?= e(app_url('login.php')) ?>">Đăng nhập</a>
            <a href="<?= e(app_url('register.php')) ?>">Đăng ký</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
    <?php if ($flash !== null): ?>
        <p class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></p>
    <?php endif; ?>
