<?php
    declare(strict_types=1);

    function e(string|int|float|null $value): string{
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    function redirect(string $path): never{
        header('Location: ' . app_url($path));
        exit;
    }

    function post_str(string $key): string{
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    function get_str(string $key): string{
        $value = $_GET[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    function old(string $key, string $default = ''): string{
        if(isset($_POST[$key])){
            $value = post_str($key);
        }else{
            $value = $default;
        }

        return e($value);
    }

    function set_flash(string $type, string $message): void{
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    function get_flash(): ?array{
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    function is_valid_email(string $email): bool{
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    function upload_file(string $field, string $folder, array $allowedExt, int $maxBytes): array{
        $file = $_FILES[$field] ?? null;
        
        // Không chọn file: không phải lỗi
        if($file === null || $file['error'] === UPLOAD_ERR_NO_FILE){
            return ['path' => null, 'error' => ''];
        }

        if($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])){
            return ['path' => null, 'error' => 'Tải file lên thất bại.'];
        }

        if($file['size'] > $maxBytes){
            return ['path' => null, 'error' => 'File vượt quá dung lượng cho phép.'];
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if(!in_array($ext, $allowedExt , true)){
            return ['path' => null, 'error' => 'Định dạng file không được phép.'];
        }

        $newName = bin2hex(random_bytes(8)) . '.' . $ext;
        $relative = 'uploads/' . $folder . '/' . $newName;

        if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/../' . $relative)){
            return ['path' => null, 'error' => 'Không lưu được file lên máy chủ.'];
        }

        return ['path' => $relative, 'error' => ''];
    }