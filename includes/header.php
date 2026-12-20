<?php
    $flash = get_flash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Trang chủ') ?> - Thi thử Tiếng Anh</title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/base.css')) ?>">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= e(app_url('index.php')) ?>">Thi thử Tiếng Anh</a>
    <nav>
        <?php if (is_logged_in()):?>
            <a href="<?= e(app_url('home.php')) ?>">Trang chính</a>
            <span>Xin chào, <?= e($_SESSION['full_name']) ?></span>
            <a href="<?= e(app_url('logout.php')) ?>">Đăng xuất</a>
        <?php else: ?>
            <a href="<?= e(app_url('login.php')) ?>">Đăng nhập</a>
            <a href="<?= e(app_url('register.php')) ?>">Đăng ký</a>
        <?php endif;?>
    </nav>
</header>
    <main class="container">
        <?php if($flash !== null):?>
            <p class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></p>
        <?php endif;?>
    