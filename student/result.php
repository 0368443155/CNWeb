<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$userId = (int) $_SESSION['user_id'];
$submissionId = isset($_GET['submission_id']) ? (int) $_GET['submission_id'] : 0;

if ($submissionId <= 0) {
    set_flash('error', 'Thiếu mã bài làm.');
    redirect('index.php');
}

// Lấy thông tin bài nộp của chính thí sinh
$sql = "SELECT s.*,
               r.exam_code,
               r.session_id,
               es.session_name,
               es.room_name,
               e.id AS exam_id,
               e.title AS exam_title,
               e.duration_minutes
        FROM submissions s
        JOIN registrations r ON r.id = s.registration_id
        JOIN exam_sessions es ON es.id = r.session_id
        JOIN exams e ON e.id = es.exam_id
        WHERE s.id = ? AND r.user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $submissionId, $userId);
mysqli_stmt_execute($stmt);
$sub = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($sub === null) {
    set_flash('error', 'Không tìm thấy bài thi của bạn.');
    redirect('index.php');
}

if ($sub['status'] !== 'submitted') {
    redirect('student/exam_room.php?session_id=' . (int) $sub['session_id']);
}

$examId = (int) $sub['exam_id'];

// Thống kê số câu đúng / tổng điểm của phần Nghe và Đọc
$skillSummary = [
    'listening' => ['total_q' => 0, 'correct_q' => 0, 'max_points' => 0.0],
    'reading' => ['total_q' => 0, 'correct_q' => 0, 'max_points' => 0.0],
];
$sqlObj = "SELECT q.skill,
                  COUNT(*) AS total_q,
                  SUM(CASE WHEN qo.is_correct = 1 THEN 1 ELSE 0 END) AS correct_q,
                  COALESCE(SUM(eq.points), 0) AS max_points
           FROM exam_questions eq
           JOIN questions q ON q.id = eq.question_id
           LEFT JOIN submission_answers sa ON sa.submission_id = ? AND sa.question_id = q.id
           LEFT JOIN question_options qo ON qo.id = sa.option_id AND qo.question_id = q.id
           WHERE eq.exam_id = ? AND q.skill IN ('listening', 'reading')
           GROUP BY q.skill";
$stmtObj = mysqli_prepare($conn, $sqlObj);
mysqli_stmt_bind_param($stmtObj, 'ii', $submissionId, $examId);
mysqli_stmt_execute($stmtObj);
$resObj = mysqli_stmt_get_result($stmtObj);
while ($row = mysqli_fetch_assoc($resObj)) {
    $skill = (string) $row['skill'];
    if (isset($skillSummary[$skill])) {
        $skillSummary[$skill] = [
            'total_q' => (int) $row['total_q'],
            'correct_q' => (int) $row['correct_q'],
            'max_points' => (float) $row['max_points'],
        ];
    }
}

// Lấy điểm chấm Viết và Nói từ bảng grades
$gradesBySkill = [];
$sqlGrades = "SELECT g.*, u.full_name AS grader_name
              FROM grades g
              JOIN users u ON u.id = g.grader_id
              WHERE g.submission_id = ?";
$stmtGrades = mysqli_prepare($conn, $sqlGrades);
mysqli_stmt_bind_param($stmtGrades, 'i', $submissionId);
mysqli_stmt_execute($stmtGrades);
$resGrades = mysqli_stmt_get_result($stmtGrades);
while ($g = mysqli_fetch_assoc($resGrades)) {
    $gradesBySkill[(string) $g['skill']] = $g;
}

// Lấy bài làm Viết và Nói đã nộp để thí sinh xem lại
$subjectiveAnswers = ['writing' => [], 'speaking' => []];
$sqlSubj = "SELECT q.id, q.skill, q.content, q.min_words, sa.text_answer, sa.word_count, sa.audio_path
            FROM exam_questions eq
            JOIN questions q ON q.id = eq.question_id
            LEFT JOIN submission_answers sa ON sa.submission_id = ? AND sa.question_id = q.id
            WHERE eq.exam_id = ? AND q.skill IN ('writing', 'speaking')
            ORDER BY eq.question_order ASC";
$stmtSubj = mysqli_prepare($conn, $sqlSubj);
mysqli_stmt_bind_param($stmtSubj, 'ii', $submissionId, $examId);
mysqli_stmt_execute($stmtSubj);
$resSubj = mysqli_stmt_get_result($stmtSubj);
while ($row = mysqli_fetch_assoc($resSubj)) {
    $subjectiveAnswers[(string) $row['skill']][] = $row;
}

$pageTitle = 'Kết quả bài thi - ' . $sub['exam_title'];
require __DIR__ . '/../includes/header.php';
?>

<section class="hero">
    <h1>Kết quả bài thi: <?= e($sub['exam_title']) ?></h1>
    <p>
        Ca thi: <strong><?= e($sub['session_name']) ?></strong> |
        Phòng: <strong><?= e($sub['room_name']) ?></strong> |
        Mã dự thi: <strong><?= e($sub['exam_code']) ?></strong>
    </p>
    <p style="margin-bottom: 0;" class="meta">
        Vào thi: <?= e(format_datetime_vn($sub['started_at'])) ?> |
        Nộp bài: <?= e(format_datetime_vn($sub['submitted_at'])) ?>
    </p>
</section>

<section class="section">
    <h2 class="section-title">Bảng điểm 4 kỹ năng</h2>
    <div class="grid-4">
        <div class="stat-card">
            <p class="stat-label">Nghe (Listening)</p>
            <p class="stat-value">
                <?= e(number_format((float) ($sub['listening_score'] ?? 0), 2)) ?>
                <span class="meta">/ <?= e(number_format($skillSummary['listening']['max_points'], 2)) ?></span>
            </p>
            <p class="meta">Đúng <?= $skillSummary['listening']['correct_q'] ?>/<?= $skillSummary['listening']['total_q'] ?> câu</p>
        </div>

        <div class="stat-card">
            <p class="stat-label">Đọc (Reading)</p>
            <p class="stat-value">
                <?= e(number_format((float) ($sub['reading_score'] ?? 0), 2)) ?>
                <span class="meta">/ <?= e(number_format($skillSummary['reading']['max_points'], 2)) ?></span>
            </p>
            <p class="meta">Đúng <?= $skillSummary['reading']['correct_q'] ?>/<?= $skillSummary['reading']['total_q'] ?> câu</p>
        </div>

        <div class="stat-card">
            <p class="stat-label">Viết (Writing)</p>
            <?php if (isset($gradesBySkill['writing'])): ?>
                <p class="stat-value"><?= e(number_format((float) $gradesBySkill['writing']['total_score'], 2)) ?> <span class="meta">/ 10.00</span></p>
                <p class="meta">Đã chấm bởi <?= e($gradesBySkill['writing']['grader_name']) ?></p>
            <?php else: ?>
                <p class="stat-value" style="font-size: 1.15rem; color: #92400e;">Chờ chấm</p>
                <p class="meta">Giảng viên sẽ chấm theo 4 tiêu chí</p>
            <?php endif; ?>
        </div>

        <div class="stat-card">
            <p class="stat-label">Nói (Speaking)</p>
            <?php if (isset($gradesBySkill['speaking'])): ?>
                <p class="stat-value"><?= e(number_format((float) $gradesBySkill['speaking']['total_score'], 2)) ?> <span class="meta">/ 10.00</span></p>
                <p class="meta">Đã chấm bởi <?= e($gradesBySkill['speaking']['grader_name']) ?></p>
            <?php else: ?>
                <p class="stat-value" style="font-size: 1.15rem; color: #92400e;">Chờ chấm</p>
                <p class="meta">Giảng viên sẽ chấm theo 4 tiêu chí</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section">
    <h2 class="section-title">Chi tiết chấm điểm Viết và Nói</h2>
    <div class="grid-2">
        <?php foreach (['writing' => 'Kỹ năng Viết (Writing)', 'speaking' => 'Kỹ năng Nói (Speaking)'] as $skillKey => $skillLabel): ?>
            <div class="card">
                <h3><?= e($skillLabel) ?></h3>
                <?php if (isset($gradesBySkill[$skillKey])): ?>
                    <?php $g = $gradesBySkill[$skillKey]; ?>
                    <table class="table">
                        <tbody>
                            <tr>
                                <td>Hoàn thành yêu cầu (tối đa 2.5)</td>
                                <td><strong><?= e($g['score_task']) ?></strong></td>
                            </tr>
                            <tr>
                                <td>Tổ chức ý (tối đa 2.5)</td>
                                <td><strong><?= e($g['score_organization']) ?></strong></td>
                            </tr>
                            <tr>
                                <td>Từ vựng (tối đa 2.5)</td>
                                <td><strong><?= e($g['score_vocabulary']) ?></strong></td>
                            </tr>
                            <tr>
                                <td>Ngữ pháp (tối đa 2.5)</td>
                                <td><strong><?= e($g['score_grammar']) ?></strong></td>
                            </tr>
                            <tr>
                                <td><strong>Tổng điểm</strong></td>
                                <td><strong><?= e($g['total_score']) ?> / 10.00</strong></td>
                            </tr>
                        </tbody>
                    </table>
                    <p style="margin-top: 10px;">
                        <strong>Nhận xét của giảng viên:</strong><br>
                        <?= e($g['comment'] ?: 'Không có nhận xét thêm.') ?>
                    </p>
                    <p class="meta">Chấm lúc: <?= e(format_datetime_vn($g['graded_at'])) ?></p>
                <?php else: ?>
                    <p class="notice">Bài thi kỹ năng này đang ở trạng thái <strong>Chờ giảng viên chấm</strong>.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <h2 class="section-title">Bài làm Viết và Nói đã nộp</h2>
    <div class="card">
        <h3>Bài Viết đã nộp</h3>
        <?php if ($subjectiveAnswers['writing'] === []): ?>
            <p class="meta">Không có câu hỏi Viết trong đề thi.</p>
        <?php else: ?>
            <?php foreach ($subjectiveAnswers['writing'] as $w): ?>
                <p><strong>Đề bài:</strong> <?= e($w['content']) ?></p>
                <?php if (trim((string) ($w['text_answer'] ?? '')) !== ''): ?>
                    <div class="saved-essay"><?= e($w['text_answer']) ?></div>
                    <p class="meta">Số từ đã lưu: <strong><?= (int) $w['word_count'] ?></strong></p>
                <?php else: ?>
                    <p class="meta">Bạn chưa nộp nội dung cho câu này.</p>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Bài Nói đã nộp</h3>
        <?php if ($subjectiveAnswers['speaking'] === []): ?>
            <p class="meta">Không có câu hỏi Nói trong đề thi.</p>
        <?php else: ?>
            <?php foreach ($subjectiveAnswers['speaking'] as $sp): ?>
                <p><strong>Đề bài:</strong> <?= e($sp['content']) ?></p>
                <?php if (!empty($sp['audio_path'])): ?>
                    <audio controls style="width: 100%; margin-top: 6px;">
                        <source src="<?= e(app_url($sp['audio_path'])) ?>">
                        Trình duyệt không hỗ trợ thẻ audio.
                    </audio>
                <?php else: ?>
                    <p class="meta">Bạn chưa nộp file ghi âm cho câu này.</p>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<div class="actions-row">
    <a href="<?= e(app_url('index.php')) ?>" class="btn">Quay lại Trang chủ</a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
