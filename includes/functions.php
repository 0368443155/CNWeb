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