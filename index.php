<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

// Lấy danh sách thông tin công khai của các đề thi (không lộ câu hỏi hay bài làm)
$exams = [];
try {
    $stmt = $pdo->query(
        'SELECT id, title, description, duration_minutes
         FROM exams
         ORDER BY created_at DESC
         LIMIT 6'
    );
    $exams = $stmt->fetchAll();
} catch (PDOException $e) {
    // Trường hợp CSDL chưa import bảng exams vẫn hiển thị trang chủ bình thường
    $exams = [];
}

$pageTitle = 'Trang chủ - Website Thi thử Tiếng Anh Trực tuyến';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <h1>Hệ thống Thi thử Tiếng Anh Trực tuyến (4 Kỹ năng)</h1>
    <p>
        Website mô phỏng kỳ thi đánh giá năng lực tiếng Anh đầy đủ 4 kỹ năng:
        <strong>Nghe, Đọc, Viết và Nói</strong>. Thí sinh đăng ký tài khoản, tham gia ca thi
        được phân công, làm bài trực tuyến và xem kết quả sau khi nộp bài.
    </p>

    <div class="hero-actions">
        <?php if ($isLoggedIn): ?>
            <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">
                Vào <?= htmlspecialchars($dashboardLabel, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php else: ?>
            <a href="<?= htmlspecialchars(app_url('register.php'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">
                Đăng ký tài khoản Thí sinh
            </a>
            <a href="<?= htmlspecialchars(app_url('login.php'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline">
                Đăng nhập hệ thống
            </a>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <h2>Cấu trúc bài thi 4 kỹ năng</h2>
    <div class="grid-2">
        <div class="card">
            <h3>1. Kỹ năng Nghe (Listening)</h3>
            <p>Nghe file âm thanh trực tiếp trên hệ thống (giới hạn 2 lượt nghe mỗi câu) và chọn đáp án trắc nghiệm.</p>
            <p class="meta">Chấm điểm: Tự động ngay khi nộp bài.</p>
        </div>

        <div class="card">
            <h3>2. Kỹ năng Đọc (Reading)</h3>
            <p>Đọc các đoạn văn tiếng Anh và trả lời câu hỏi trắc nghiệm hiểu nội dung.</p>
            <p class="meta">Chấm điểm: Tự động ngay khi nộp bài.</p>
        </div>

        <div class="card">
            <h3>3. Kỹ năng Viết (Writing)</h3>
            <p>Viết bài trực tiếp trên trình duyệt, hỗ trợ đếm số từ theo thời gian thực và lưu nháp bài làm.</p>
            <p class="meta">Chấm điểm: Giảng viên chấm theo 4 tiêu chí (thang 10).</p>
        </div>

        <div class="card">
            <h3>4. Kỹ năng Nói (Speaking)</h3>
            <p>Ghi âm câu trả lời trực tiếp bằng micro trên trình duyệt, nghe lại bản ghi hoặc tải file ghi âm dự phòng.</p>
            <p class="meta">Chấm điểm: Giảng viên chấm theo 4 tiêu chí (thang 10).</p>
        </div>
    </div>
</section>

<section class="section">
    <h2>Thông tin các đề thi công khai</h2>
    <?php if (empty($exams)): ?>
        <div class="notice">
            Hiện chưa có đề thi công khai nào được cập nhật. Thí sinh vui lòng đăng ký hoặc đăng nhập để xem lịch thi khi giảng viên mở ca.
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($exams as $exam): ?>
                <div class="card">
                    <h3><?= htmlspecialchars((string) $exam['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p>
                        <?= htmlspecialchars(
                            (string) ($exam['description'] ?: 'Đề thi thử tiếng Anh tổng hợp 4 kỹ năng Nghe, Đọc, Viết, Nói.'),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>
                    <p class="meta">
                        Thời lượng làm bài: <strong><?= (int) $exam['duration_minutes'] ?> phút</strong>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section">
    <h2>Hướng dẫn tham gia dự thi</h2>
    <ol class="steps-list">
        <li>Đăng ký tài khoản Thí sinh và đăng nhập vào hệ thống.</li>
        <li>Kiểm tra lịch thi, phòng thi và mã dự thi (SBD) tại trang Thí sinh.</li>
        <li>Vào phòng thi trong thời gian mở ca để làm đủ 4 kỹ năng (hệ thống tự động đếm ngược).</li>
        <li>Nộp bài để xem ngay điểm Nghe – Đọc và theo dõi điểm chấm Viết – Nói cùng nhận xét của giảng viên.</li>
    </ol>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
