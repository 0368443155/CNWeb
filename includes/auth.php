<?php
    declare(strict_types=1);

    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/functions.php';

    if(session_status() === PHP_SESSION_NONE){
        session_start();
    }

    function is_logged_in(): bool{
        return isset($_SESSION['user_id']);
    }

    function role_menu(string $role): array{
        return match ($role){
            'admin' => [
                'Quản lý tài khoản' => 'admin/users.php',
            ],
            'teacher' => [
                'Tổng quan và bài thi' => 'teacher/index.php',
                'Ngân hàng câu hỏi' => 'teacher/questions.php',
                'Quản lý đề thi' => 'teacher/exams.php',
                'Quản lý ca thi' => 'teacher/sessions.php',
                'Chấm bài Viết và Nói' => 'teacher/grading.php',
            ],
            'student' => [
                'Lịch thi của tôi' => 'student/index.php',
            ],
            default => [],
        };
    }

    function require_login(): void{
        if(!is_logged_in()){
            set_flash('error', 'Bạn cần đăng nhập để xem trang này.');
            redirect('login.php');
        }
    }

    function require_role(string $role): void{
        require_login();
        if($_SESSION['role'] !== $role){
            set_flash('error', 'Bạn không có quyền vào trang đó.');
            redirect('home.php');
        }
    }