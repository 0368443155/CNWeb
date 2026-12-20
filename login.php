<?php
    declare(strict_types=1);

    require_once __DIR__ . '/includes/auth.php';

    if(is_logged_in()){
        redirect('index.php');
    }

    $error = '';

    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $username = post_str('username');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === ''){
            $error = 'Vui lòng nhập tên đăng nhập và mật khẩu.';
        }else{
            $sql = 'SELECT id, password_hash, full_name, role, is_active FROM users WHERE username = ?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);

            if($user === null || !password_verify($password, $user['password_hash'])){
                $error = 'Sai tên đăng nhập hoặc mật khẩu.';
            } elseif ((int) $user['is_active'] !== 1){
                $error = 'Tài khoản đã bị khóa.';
            } else{
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                set_flash('success', 'Đăng nhập thành công.');
                redirect('index.php');
            }
        }
    }
?>
<?php
    $pageTitle = 'Đăng nhập';
    require __DIR__ . '/includes/header.php';
?>
<div class="card">
    <h2>Đăng nhập</h2>

    <?php if($error !== ''):?>
        <p class="alert alert-error"><?= e($error) ?></p>
    <?php endif;?>

    <form method="POST" action="">
        <label>
            Tên đăng nhập
            <input type="text" name="username" value="<?= old('username') ?>">
        </label>
        <label>
            Mật khẩu
            <input type="password" name="password">
        </label>
        <button type="submit">Đăng nhập</button>
    </form>

    <p>Chưa có tài khoản? <a href="<?= e(app_url('register.php')) ?>">Đăng ký</a></p>
</div>
<?php require __DIR__. '/includes/footer.php'; ?>