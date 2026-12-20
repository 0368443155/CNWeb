<?php
    declare(strict_types=1);
    require_once __DIR__. '/../includes/auth.php';

    require_role('admin');

    $id = (int) get_str('id');
    $isEdit = $id > 0;

    $roleNames = [
        'admin'   => 'Quản trị viên',
        'teacher' => 'Giảng viên',
        'student' => 'Thí sinh',
    ];

    $user = [
        'username' => '',
        'full_name' => '',
        'email' => '',
        'student_code' => '',
        'role' => 'student',
    ];

    if($isEdit){
        $sql = 'SELECT id, username, full_name, email, student_code, role FROM users WHERE id = ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $found = mysqli_fetch_assoc($result);

        if($found === null){
            set_flash('error', 'Không tìm thấy tài khoản.');
            redirect('admin/users.php');
        }

        $user = $found;
        $user['student_code'] = (string) $user['student_code'];
    }

    $errors = [];

    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $user['full_name'] = post_str('full_name');
        $user['username'] = post_str('username');
        $user['email'] = post_str('email');
        $user['student_code'] = post_str('student_code');
        $user['role'] = post_str('role');
        $password = $_POST['password'] ?? '';

        if ($user['full_name'] === '' || $user['username'] === '' || $user['email'] === ''){
            $errors[] = 'Vui lòng nhập họ tên, tên đăng nhập và email.';
        }
        if($user['email'] !== '' && !is_valid_email($user['email'])){
            $errors[] = 'Email không đúng định dạng.';
        }
        if(!in_array($user['role'], ['admin', 'teacher', 'student'], true)){
            $errors[] = 'Vai trò không hợp lệ.';
        }

        // Thêm mới
        if(!$isEdit || $password !== ''){
            if(mb_strlen($password, 'UTF-8') < 6){
                $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
            }
        }

        // Admin không thể tự hạ quyền của mình
        if($isEdit && $id === (int) $_SESSION['user_id'] && $user['role'] !== 'admin'){
            $errors[] = 'Bạn không thể tự hạ quyền tài khoản của chính mình.';
        }

        // Mã SV trống thì lưu NULL
        $studentCode = $user['student_code'] === '' ? null : $user['student_code'];

        if($errors === []){
            $sql = 'SELECT id FROM users WHERE (username = ? OR email = ? OR student_code = ?) AND id <> ?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sssi', $user['username'], $user['email'], $studentCode, $id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if(mysqli_num_rows($result) > 0){
                $errors[] = 'Tên đăng nhập, email hoặc mã sinh viên đã được tài khoản khác sử dụng.';
            }elseif ($isEdit){
                if($password === ''){
                    $sql = 'UPDATE users SET username = ?, full_name = ?, email = ?, student_code = ?, role = ? WHERE id = ?';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'sssssi', $user['username'], $user['full_name'], $user['email'], $studentCode, $user['role'], $id);  
                } else{
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = 'UPDATE users SET username = ?, full_name = ?, email = ?, student_code = ?, role = ?, password_hash = ? WHERE id = ?';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'ssssssi', $user['username'], $user['full_name'], $user['email'], $studentCode, $user['role'], $hash, $id);
                }

                mysqli_stmt_execute($stmt);
                set_flash('success', 'Đã cập nhật tài khoản.');
                redirect('admin/users.php');
            }else{
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $sql = 'INSERT INTO users (username, password_hash, full_name, email, student_code, role) VALUES (?, ?, ?, ?, ?, ?)';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssssss', $user['username'], $hash, $user['full_name'], $user['email'], $studentCode, $user['role']);
                mysqli_stmt_execute($stmt);
                set_flash('success', 'Đã thêm tài khoản.');
                redirect('admin/users.php');
            }
        }
    }

    $pageTitle = $isEdit ? 'Sửa tài khoản' : 'Thêm tài khoản';
    require __DIR__. '/../includes/header.php';
?>
<div class="card">
    <h2><?= e($pageTitle) ?></h2>

    <?php if($errors !== []):?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= e($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif;?>

    <form method="POST" action="">
        <label>Họ và tên
            <input type="text" name="full_name" value="<?= e($user['full_name']) ?>">
        </label>
        <label>Tên đăng nhập
            <input type="text" name="username" value="<?= e($user['username']) ?>">
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($user['email']) ?>">
        </label>
        <label>Mã sinh viên (bỏ trống nếu không phải thí sinh)
            <input type="text" name="student_code" value="<?= e($user['student_code']) ?>">
        </label>
        <label>Vai trò
            <select name="role">
                <?php foreach($roleNames as $value => $name):?>
                    <option value="<?= e($value) ?>" <?= $value === $user['role'] ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach;?>
            </select>
        </label>
        <label>
            <?= $isEdit ? 'Mật khẩu mới (bỏ trống nếu giữ nguyên)' : 'Mật khẩu (ít nhất 6 kí tự)' ?>
            <input type="password" name="password">
        </label>
        <button type="submit"><?= $isEdit ? 'Lưu thay đổi' : 'Thêm tài khoản' ?></button>
        <a href="<?= e(app_url('admin/users.php')) ?>">Quay lại</a>
    </form>
</div>
<?php require __DIR__. '/../includes/footer.php'; ?>
