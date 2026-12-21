<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$userId = (int) $_SESSION['user_id'];
$submissionId = (int) ($_POST['submission_id'] ?? 0);

// Kiểm tra bài làm có đúng là của thí sinh đang đăng nhập không
$sql = 'SELECT s.id, s.status
        FROM submissions s
        JOIN registrations r ON r.id = s.registration_id
        WHERE s.id = ? AND r.user_id = ?';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $submissionId, $userId);
mysqli_stmt_execute($stmt);
$baiLam = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($baiLam === null) {
    set_flash('error', 'Không tìm thấy bài thi của bạn.');
    redirect('index.php');
}

if ($baiLam['status'] !== 'submitted') {
    cham_trac_nghiem($conn, $submissionId);
    set_flash('success', 'Nộp bài thành công! Điểm Nghe và Đọc đã được chấm tự động.');
}

redirect('student/result.php?submission_id=' . $submissionId);
