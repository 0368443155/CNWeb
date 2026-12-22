<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('teacher');

$skillNames = [
    'writing'  => 'Viết',
    'speaking' => 'Nói',
];

// 4 tiêu chí chấm, mỗi tiêu chí 0 – 2,5 điểm (tổng 10)
$criteria = [
    'score_task'         => 'Hoàn thành yêu cầu',
    'score_organization' => 'Tổ chức ý',
    'score_vocabulary'   => 'Từ vựng',
    'score_grammar'      => 'Ngữ pháp',
];

$submissionId = (int) get_str('submission_id');
$skill        = get_str('skill');
$isGrading    = $submissionId > 0 && isset($skillNames[$skill]);

$errors = [];
$submission  = null;
$answers     = [];
$oldGrade    = null;
$grade       = [];
$submissions = [];
$onlyPending = false;

if ($isGrading) {
    // ===== CHẾ ĐỘ CHẤM 1 BÀI =====

    // 1) Thông tin bài làm (chỉ chấm bài đã nộp)
    $sql  = 'SELECT sub.id, sub.submitted_at, r.exam_code, u.full_name, s.session_name, e.title AS exam_title
             FROM submissions sub
             JOIN registrations r ON r.id = sub.registration_id
             JOIN users u         ON u.id = r.user_id
             JOIN exam_sessions s ON s.id = r.session_id
             JOIN exams e         ON e.id = s.exam_id
             WHERE sub.id = ? AND sub.status = \'submitted\'';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $submissionId);
    mysqli_stmt_execute($stmt);
    $submission = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($submission === null) {
        set_flash('error', 'Không tìm thấy bài làm đã nộp.');
        redirect('teacher/grading.php');
    }

    // 2) Các câu trả lời của kỹ năng này (Viết: 2 task, Nói: 3 part)
    $sql  = 'SELECT q.part, q.content, q.min_words, a.text_answer, a.word_count, a.audio_path
             FROM submission_answers a
             JOIN questions q ON q.id = a.question_id
             WHERE a.submission_id = ? AND q.skill = ?
             ORDER BY q.part, q.id';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'is', $submissionId, $skill);
    mysqli_stmt_execute($stmt);
    $answers = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    // 3) Điểm đã chấm trước đó (nếu có) để điền sẵn vào form
    $sql  = 'SELECT score_task, score_organization, score_vocabulary, score_grammar, total_score, comment
             FROM grades WHERE submission_id = ? AND skill = ?';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'is', $submissionId, $skill);
    mysqli_stmt_execute($stmt);
    $oldGrade = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $grade = [
        'score_task'         => '',
        'score_organization' => '',
        'score_vocabulary'   => '',
        'score_grammar'      => '',
        'comment'            => '',
    ];
    if ($oldGrade !== null) {
        foreach ($criteria as $key => $label) {
            $grade[$key] = (string) (float) $oldGrade[$key];   // 2.50 -> "2.5"
        }
        $grade['comment'] = (string) $oldGrade['comment'];
    }

    // 4) Lưu điểm
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $scores = [];
        foreach ($criteria as $key => $label) {
            $grade[$key] = post_str($key);
            $raw         = str_replace(',', '.', $grade[$key]);   // cho phép gõ 2,5

            if ($raw === '' || !is_numeric($raw)) {
                $errors[] = $label . ': vui lòng nhập điểm là số.';
                continue;
            }
            $value = (float) $raw;
            if ($value < 0 || $value > 2.5) {
                $errors[] = $label . ': điểm phải từ 0 đến 2,5.';
                continue;
            }
            $scores[$key] = $value;
        }
        $grade['comment'] = post_str('comment');

        if ($errors === []) {
            $total    = array_sum($scores);   // tổng 4 tiêu chí, tối đa 10
            $comment  = $grade['comment'] === '' ? null : $grade['comment'];
            $graderId = (int) $_SESSION['user_id'];

            // Chấm lần đầu thì thêm mới, chấm lại thì cập nhật (UNIQUE submission_id + skill)
            $sql  = 'INSERT INTO grades (submission_id, skill, grader_id, score_task, score_organization,
                                         score_vocabulary, score_grammar, total_score, comment, graded_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                     ON DUPLICATE KEY UPDATE
                         grader_id          = VALUES(grader_id),
                         score_task         = VALUES(score_task),
                         score_organization = VALUES(score_organization),
                         score_vocabulary   = VALUES(score_vocabulary),
                         score_grammar      = VALUES(score_grammar),
                         total_score        = VALUES(total_score),
                         comment            = VALUES(comment),
                         graded_at          = NOW()';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'isiddddds', $submissionId, $skill, $graderId,
                $scores['score_task'], $scores['score_organization'],
                $scores['score_vocabulary'], $scores['score_grammar'], $total, $comment);
            mysqli_stmt_execute($stmt);

            set_flash('success', 'Đã lưu điểm ' . $skillNames[$skill] . ' cho ' . $submission['full_name']
                . ': ' . $total . '/10.');
            redirect('teacher/grading.php');
        }
    }
} else {
    // ===== CHẾ ĐỘ DANH SÁCH =====
    $onlyPending = get_str('pending') === '1';

    $sql = "SELECT sub.id, sub.submitted_at, r.exam_code, u.full_name, s.session_name,
                   gw.total_score AS writing_score, gs.total_score AS speaking_score
            FROM submissions sub
            JOIN registrations r ON r.id = sub.registration_id
            JOIN users u         ON u.id = r.user_id
            JOIN exam_sessions s ON s.id = r.session_id
            LEFT JOIN grades gw  ON gw.submission_id = sub.id AND gw.skill = 'writing'
            LEFT JOIN grades gs  ON gs.submission_id = sub.id AND gs.skill = 'speaking'
            WHERE sub.status = 'submitted'";
    if ($onlyPending) {
        $sql .= ' AND (gw.id IS NULL OR gs.id IS NULL)';
    }
    $sql .= ' ORDER BY (gw.id IS NULL OR gs.id IS NULL) DESC, sub.submitted_at DESC';

    $submissions = mysqli_fetch_all(mysqli_query($conn, $sql), MYSQLI_ASSOC);
}

$pageTitle = 'Chấm bài Viết và Nói';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($isGrading): ?>
    <div class="card">
        <h2>Chấm bài <?= e($skillNames[$skill]) ?></h2>
        <p>
            Thí sinh: <strong><?= e($submission['full_name']) ?></strong> (<?= e($submission['exam_code']) ?>)
            · Ca thi: <?= e($submission['session_name']) ?>
            · Đề: <?= e($submission['exam_title']) ?>
            · Nộp lúc: <?= e((new DateTime($submission['submitted_at']))->format('d/m/Y H:i')) ?>
        </p>

        <?php if ($answers === []): ?>
            <p>Thí sinh không có câu trả lời nào cho phần <?= e($skillNames[$skill]) ?>.</p>
        <?php endif; ?>

        <?php foreach ($answers as $ans): ?>
            <div style="margin: 18px 0; padding: 16px; border: 1px solid var(--border); border-radius: 8px;">
                <h3><?= $skill === 'writing' ? 'Task ' : 'Part ' ?><?= e($ans['part']) ?></h3>
                <p><strong>Đề:</strong> <?= nl2br(e($ans['content'])) ?></p>

                <?php if ($skill === 'writing'): ?>
                    <p>
                        <strong>Bài viết</strong> (<?= e($ans['word_count']) ?> từ
                        <?php if ((int) $ans['min_words'] > 0): ?>
                            / yêu cầu khoảng <?= e($ans['min_words']) ?> từ
                        <?php endif; ?>):
                    </p>
                    <div style="padding: 12px; background: #f8fafc; border-radius: 6px; white-space: pre-wrap;"><?= e($ans['text_answer'] ?? '(Không có bài viết)') ?></div>
                <?php else: ?>
                    <?php if ($ans['audio_path'] !== null): ?>
                        <audio controls src="<?= e(app_url($ans['audio_path'])) ?>"></audio>
                    <?php else: ?>
                        <p>(Thí sinh không có bản ghi âm)</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h2>Điểm <?= e($skillNames[$skill]) ?> (mỗi tiêu chí 0 – 2,5, tổng 10)</h2>

        <?php if ($errors !== []): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?>
                    <p><?= e($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?php foreach ($criteria as $key => $label): ?>
                <label><?= e($label) ?>
                    <input type="number" name="<?= e($key) ?>" min="0" max="2.5" step="0.25"
                           value="<?= e($grade[$key]) ?>">
                </label>
            <?php endforeach; ?>
            <label>Nhận xét
                <textarea name="comment" rows="4"><?= e($grade['comment']) ?></textarea>
            </label>
            <button type="submit"><?= $oldGrade !== null ? 'Cập nhật điểm' : 'Lưu điểm' ?></button>
            <a href="<?= e(app_url('teacher/grading.php')) ?>">Quay lại danh sách</a>
        </form>
    </div>
<?php else: ?>
    <div class="card">
        <h2>Chấm bài Viết và Nói</h2>

        <form method="GET" action="">
            <label style="display:flex; align-items:center; gap:8px; margin:0; font-weight:400;">
                <input type="checkbox" name="pending" value="1" <?= $onlyPending ? 'checked' : '' ?>>
                Chỉ hiện bài còn chờ chấm
            </label>
            <button type="submit">Lọc</button>
            <a href="<?= e(app_url('teacher/grading.php')) ?>">Xóa lọc</a>
        </form>

        <?php if ($submissions === []): ?>
            <p>Không có bài nào.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Mã dự thi</th><th>Thí sinh</th><th>Ca thi</th><th>Nộp lúc</th>
                        <th>Điểm Viết</th><th>Điểm Nói</th><th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $sub): ?>
                        <tr>
                            <td><?= e($sub['exam_code']) ?></td>
                            <td><?= e($sub['full_name']) ?></td>
                            <td class="col-text"><?= e($sub['session_name']) ?></td>
                            <td><?= e((new DateTime($sub['submitted_at']))->format('d/m/Y H:i')) ?></td>
                            <td><?= $sub['writing_score'] !== null ? e((float) $sub['writing_score']) : 'Chờ chấm' ?></td>
                            <td><?= $sub['speaking_score'] !== null ? e((float) $sub['speaking_score']) : 'Chờ chấm' ?></td>
                            <td>
                                <a href="<?= e(app_url('teacher/grading.php?submission_id=' . $sub['id'] . '&skill=writing')) ?>">Chấm Viết</a>
                                <a href="<?= e(app_url('teacher/grading.php?submission_id=' . $sub['id'] . '&skill=speaking')) ?>">Chấm Nói</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
