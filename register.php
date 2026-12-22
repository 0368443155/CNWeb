<?php
    declare(strict_types=1);
    require_once __DIR__. '/includes/auth.php';

    if (is_logged_in()){
        redirect('index.php');
    }

    $errors = [];

    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $fullname = post_str('full_name');
        $username = post_str('username');
        $email = post_str('email');
        $studentCode = post_str('student_code');
        $password = $_POST['password'] ?? '';
        $password2 = $_POST['password_confirm'] ?? '';

        if($fullname === '' || $username === '' || $email === '' || $studentCode === ''){
            $errors[] = 'Vui lòng nhập đầy đủ họ tên, tên đăng nhập, email và mã sinh viên.';
        }

        if($email !== '' && !is_valid_email($email)){
            $errors[] = 'Email không đúng định dạng.';
        }

        if(mb_strlen($password, 'UTF-8') < 6){
            $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        }

        if($password !== $password2){
            $errors[] = 'Mật khẩu nhập lại không khớp.';
        }

        if($errors === []){
            $sql = 'SELECT id FROM users WHERE username = ? OR email = ? OR student_code = ?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sss', $username, $email, $studentCode);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if(mysqli_num_rows($result) > 0){
                $errors[] = 'Tên đăng nhập, email hoặc mã sinh viên đã được sử dụng.';
            }else{
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $sql = "INSERT INTO users (username, password_hash, full_name, email, student_code, role)
                        VALUES (?, ?, ?, ?, ?, 'student')";

                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sssss', $username, $hash, $fullname, $email, $studentCode);
                mysqli_stmt_execute($stmt);

                set_flash('success', 'Đăng ký thành công, mời bạn đăng nhập.');
                redirect('login.php');
            }
        }

    }

    $pageTitle = 'Đăng ký';
    require __DIR__. '/includes/header.php';
?>
<div class="card">
    <h2>Đăng ký tài khoản thí sinh</h2>

    <?php if($errors !== []):?>
        <div class="alert alert-error">
            <?php foreach($errors as $err):?>
                <p><?= e($err) ?></p>
            <?php endforeach;?>
        </div>
    <?php endif;?>

    <form method="POST" action="">
        <label>
            Họ và tên
            <input type="text" name="full_name" value="<?= old('full_name') ?>">
        </label>
        <label>
            Tên đăng nhập
            <input type="text" name="username" value="<?= old('username') ?>">
        </label>
        <label>
            Email
            <input type="email" name="email" value="<?= old('email') ?>">
        </label>
        <label>
            Mã sinh viên
            <input type="text" name="student_code" value="<?= old('student_code') ?>">
        </label>
        <label>
            Mật khẩu
            <input type="password" name="password">
        </label>
        <label>
            Nhập lại mật khẩu
            <input type="password" name="password_confirm">
        </label>

        <button type="submit">Đăng ký</button>
    </form>
    <p>Bạn đã có tài khoản? <a href="<?= e(app_url('login.php')) ?>">Đăng nhập</a></p>
</div>
<?php require __DIR__. '/includes/footer.php'; ?>
