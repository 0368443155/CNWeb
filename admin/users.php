<?php
    declare(strict_types=1);
    require_once __DIR__. '/../includes/auth.php';

    require_role('admin');

    $keyword = get_str('q');
    $roleFilter = get_str('role');

    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $targetID = (int) post_str('user_id');

        if($targetID === (int)$_SESSION['user_id']){
            set_flash('error', 'Bạn không thể tự khóa tài khoản của chính mình.');
        }else{
            $sql = 'UPDATE users SET is_active = 1 - is_active WHERE id = ?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'i', $targetID);
            mysqli_stmt_execute($stmt);

            if(mysqli_stmt_affected_rows($stmt) !== 0){
                set_flash('success', 'Đã cập nhật trạng thái tài khoản.');
            }else{
                set_flash('error', 'Không tìm thấy tài khoản.');
            }
        }

        redirect('admin/users.php?' . http_build_query(['q' => $keyword, 'role' => $roleFilter]));
    }

    $where = [];
    $params = [];
    $types = '';
    
    if($keyword !== ''){
        $where[] = '(full_name LIKE ? OR username LIKE ? OR email LIKE ?)';
        $like = '%' . $keyword . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= 'sss';
    }

    if(in_array($roleFilter, ['admin', 'teacher', 'student'], true)){
        $where[] = 'role = ?';
        $params[] = $roleFilter;
        $types .= 's';
    }

    $sql = 'SELECT id, username, full_name, email, student_code, role, is_active FROM users';
    if ($where !== []){
        $sql .= ' WHERE ' . implode(' AND ' , $where);
    }
    $sql .= ' ORDER BY id ASC';
    $stmt = mysqli_prepare($conn, $sql);
    if($params !== []){
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $users = mysqli_fetch_all($result, MYSQLI_ASSOC);

    $roleName = [
        'admin' => 'Quản trị viên',
        'teacher' => 'Giảng viên',
        'student' => 'Thí sinh',
    ];

    $pageTitle = 'Quản lý tài khoản';
    require __DIR__. '/../includes/header.php';
?>
<div class="card">
    <h2>Quản lý tài khoản</h2>
    <form method="GET" action="">
        <input type="text" name="q" placeholder="Họ tên, tên đăng nhập hoặc email"
        value="<?= e($keyword) ?>">
        <select name="role">
            <option value="">-- Tất cả vai trò --</option>
            <?php foreach($roleName  as $value => $name): ?>
                <option value="<?= e($value) ?>" <?= $value === $roleFilter ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach;?>
        </select>
        <button type="submit">Tìm</button>
        <a href="<?= e(app_url('admin/users.php')) ?>">Xóa lọc</a>
    </form>
    <p><a href="<?= e(app_url('admin/user_form.php')) ?>">+ Thêm tài khoản</a></p>
    <?php if($users === []):?>
        <p>Không tìm thấy tài khoản nào.</p>
    <?php else:?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên đăng nhập</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Mã SV</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                    <tr>
                        <td><?= e($u['id']) ?></td>
                        <td><?= e($u['username']) ?></td>
                        <td><?= e($u['full_name']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= e($u['student_code']) ?></td>
                        <td><?= e($roleName[$u['role']] ?? $u['role']) ?></td>
                        <td><?= (int) $u['is_active'] === 1 ? 'Hoạt động' : 'Đã khóa' ?></td>
                        <td>
                            <a href="<?= e(app_url('admin/user_form.php?id=' . $u['id'])) ?>">Sửa</a>
                            <?php if((int) $u['id'] !== (int) $_SESSION['user_id']):?>
                                <form method="post" action="" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?= e($u['id']) ?>">
                                    <button type="submit"><?= (int)$u['is_active'] === 1 ? 'Khóa' : 'Mở Khóa' ?></button>
                                </form>
                            <?php endif;?>
                        </td>
                    </tr>
                <?php endforeach;?>
            </tbody>
        </table>    
    <?php endif;?>
</div>
<?php require __DIR__. '/../includes/footer.php'; ?>