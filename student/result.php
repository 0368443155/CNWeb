<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('student');

$userId = (int) $_SESSION['user_id'];
$submissionId = (int) ($_GET['submission_id'] ?? 0);

$sql = "SELECT s.*, r.exam_code, r.session_id,
               es.session_name, es.room_name, e.id AS exam_id, e.title AS exam_title
        FROM submissions s
        JOIN registrations r ON r.id = s.registration_id
        JOIN exam_sessions es ON es.id = r.session_id
        JOIN exams e ON e.id = es.exam_id
        WHERE s.id = ? AND r.user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $submissionId, $userId);
mysqli_stmt_execute($stmt);
$ketQua = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($ketQua === null) {
    set_flash('error', 'Không tìm thấy kết quả bài thi.');
    redirect('index.php');
}

if ($ketQua['status'] !== 'submitted') {
    redirect('student/exam_room.php?session_id=' . (int) $ketQua['session_id']);
}

// Lấy điểm chấm Viết và Nói (nếu giảng viên đã chấm)
$diemTuLuan = [];
$sqlGrade = 'SELECT g.*, u.full_name AS ten_gv
             FROM grades g
             JOIN users u ON u.id = g.grader_id
             WHERE g.submission_id = ?';
$stmtGrade = mysqli_prepare($conn, $sqlGrade);
mysqli_stmt_bind_param($stmtGrade, 'i', $submissionId);
mysqli_stmt_execute($stmtGrade);
$resGrade = mysqli_stmt_get_result($stmtGrade);
while ($g = mysqli_fetch_assoc($resGrade)) {
    $diemTuLuan[$g['skill']] = $g;
}

// Lấy lại bài Viết và bài Nói đã nộp
$sqlSubj = "SELECT q.skill, q.content, sa.text_answer, sa.word_count, sa.audio_path
            FROM exam_questions eq
            JOIN questions q ON q.id = eq.question_id
            LEFT JOIN submission_answers sa ON sa.submission_id = ? AND sa.question_id = q.id
            WHERE eq.exam_id = ? AND q.skill IN ('writing', 'speaking')
            ORDER BY eq.question_order ASC";
$stmtSubj = mysqli_prepare($conn, $sqlSubj);
$examId = (int) $ketQua['exam_id'];
mysqli_stmt_bind_param($stmtSubj, 'ii', $submissionId, $examId);
mysqli_stmt_execute($stmtSubj);
$baiTuLuan = mysqli_fetch_all(mysqli_stmt_get_result($stmtSubj), MYSQLI_ASSOC);

$pageTitle = 'Kết quả bài thi';
require __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h2>Kết quả bài thi: <?= e($ketQua['exam_title']) ?></h2>
    <p>
        Ca thi: <strong><?= e($ketQua['session_name']) ?></strong> |
        Phòng: <strong><?= e($ketQua['room_name']) ?></strong> |
        SBD: <strong><?= e($ketQua['exam_code']) ?></strong>
    </p>
    <p class="ghi-chu">
        Vào thi: <?= date('d/m/Y H:i', strtotime($ketQua['started_at'])) ?> |
        Nộp bài: <?= date('d/m/Y H:i', strtotime($ketQua['submitted_at'])) ?>
    </p>

    <table class="bang">
        <thead>
            <tr>
                <th>Kỹ năng</th>
                <th>Điểm</th>
                <th>Ghi chú</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Nghe (Listening)</td>
                <td><strong><?= e($ketQua['listening_score'] ?? '0.00') ?> / 10</strong></td>
                <td>Chấm tự động</td>
            </tr>
            <tr>
                <td>Đọc (Reading)</td>
                <td><strong><?= e($ketQua['reading_score'] ?? '0.00') ?> / 10</strong></td>
                <td>Chấm tự động</td>
            </tr>
            <tr>
                <td>Viết (Writing)</td>
                <td>
                    <?php if (isset($diemTuLuan['writing'])): ?>
                        <strong><?= e($diemTuLuan['writing']['total_score']) ?> / 10</strong>
                    <?php else: ?>
                        Chờ chấm
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (isset($diemTuLuan['writing'])): ?>
                        <?php $w = $diemTuLuan['writing']; ?>
                        Hoàn thành: <?= e($w['score_task']) ?> | Tổ chức: <?= e($w['score_organization']) ?> |
                        Từ vựng: <?= e($w['score_vocabulary']) ?> | Ngữ pháp: <?= e($w['score_grammar']) ?><br>
                        Nhận xét: <?= e($w['comment'] ?: 'Không có') ?>
                    <?php else: ?>
                        Đang chờ giảng viên chấm
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td>Nói (Speaking)</td>
                <td>
                    <?php if (isset($diemTuLuan['speaking'])): ?>
                        <strong><?= e($diemTuLuan['speaking']['total_score']) ?> / 10</strong>
                    <?php else: ?>
                        Chờ chấm
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (isset($diemTuLuan['speaking'])): ?>
                        <?php $sp = $diemTuLuan['speaking']; ?>
                        Hoàn thành: <?= e($sp['score_task']) ?> | Tổ chức: <?= e($sp['score_organization']) ?> |
                        Từ vựng: <?= e($sp['score_vocabulary']) ?> | Ngữ pháp: <?= e($sp['score_grammar']) ?><br>
                        Nhận xét: <?= e($sp['comment'] ?: 'Không có') ?>
                    <?php else: ?>
                        Đang chờ giảng viên chấm
                    <?php endif; ?>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Bài Viết và Nói đã nộp</h3>
    <?php foreach ($baiTuLuan as $item): ?>
        <div class="box">
            <p><strong>Đề bài (<?= $item['skill'] === 'writing' ? 'Viết' : 'Nói' ?>):</strong> <?= e($item['content']) ?></p>
            <?php if ($item['skill'] === 'writing'): ?>
                <p style="white-space: pre-wrap;"><?= e($item['text_answer'] ?: '(Chưa làm bài viết)') ?></p>
                <p class="ghi-chu">Số từ: <?= (int) ($item['word_count'] ?? 0) ?></p>
            <?php else: ?>
                <?php if (!empty($item['audio_path'])): ?>
                    <audio controls style="width: 100%;">
                        <source src="<?= e(app_url($item['audio_path'])) ?>">
                    </audio>
                <?php else: ?>
                    <p class="ghi-chu">(Chưa nộp file ghi âm)</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <a class="btn" href="<?= e(app_url('index.php')) ?>">Quay lại Trang chủ</a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
