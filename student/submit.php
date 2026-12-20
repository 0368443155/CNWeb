<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Yêu cầu nộp bài không hợp lệ.');
    redirect('index.php');
}

$userId = (int) $_SESSION['user_id'];
$submissionId = isset($_POST['submission_id']) ? (int) $_POST['submission_id'] : 0;

if ($submissionId <= 0) {
    set_flash('error', 'Không tìm thấy bài thi cần nộp.');
    redirect('index.php');
}

// Kiểm tra bài làm đúng thuộc về thí sinh đang đăng nhập
$sql = 'SELECT s.id, s.status
        FROM submissions s
        JOIN registrations r ON r.id = s.registration_id
        WHERE s.id = ? AND r.user_id = ?';
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $submissionId, $userId);
mysqli_stmt_execute($stmt);
$submission = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($submission === null) {
    set_flash('error', 'Bạn không có quyền nộp bài thi này.');
    redirect('index.php');
}

if ($submission['status'] === 'submitted') {
    redirect('student/result.php?submission_id=' . $submissionId);
}

// Chốt nộp bài và chấm tự động kỹ năng Nghe, Đọc
grade_objective_skills($conn, $submissionId);

set_flash('success', 'Nộp bài thành công! Điểm Nghe và Đọc đã được chấm tự động.');
redirect('student/result.php?submission_id=' . $submissionId);
