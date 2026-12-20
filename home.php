<?php
    declare(strict_types=1);
    require_once __DIR__. '/includes/auth.php';

    require_login();

    $role = $_SESSION['role'];
    $menu = role_menu($role);

    $roleNames = [
        'admin' => 'Quản trị viên',
        'teacher' => 'Giảng viên',
        'student' => 'Thí sinh',
    ];

    $pageTitle = 'Trang chính';
    require __DIR__. '/includes/header.php';
?>
<div class="card">
    <h2>Xin chào, <?= e($_SESSION['full_name']) ?></h2>
    <p>Vai trò: <strong><?= e($roleNames[$role] ?? $role) ?></strong></p>
</div>

<div class="card">
    <h3>Chức năng của bạn</h3>
    <ul>
        <?php foreach ($menu as $label => $path):?>
            <li><a href="<?= e(app_url($path)) ?>"><?= e($label) ?></a></li>
        <?php endforeach;?>
    </ul>
</div>
<?php require __DIR__. '/includes/footer.php';?>