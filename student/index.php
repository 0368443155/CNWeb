<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('student');

// Trang chủ thống nhất (index.php) đã hiển thị lịch thi và mã dự thi cho Thí sinh
redirect('index.php');
