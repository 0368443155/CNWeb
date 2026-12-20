<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$userId = (int) $_SESSION['user_id'];
$sessionId = isset($_REQUEST['session_id']) ? (int) $_REQUEST['session_id'] : 0;

if ($sessionId <= 0) {
    set_flash('error', 'Thiếu mã ca thi.');
    redirect('index.php');
}

// 1. Kiểm tra thí sinh có được gán vào ca thi này không
$sqlReg = "SELECT r.id AS registration_id,
                  r.exam_code,
                  es.id AS session_id,
                  es.exam_id,
                  es.session_name,
                  es.room_name,
                  es.start_time,
                  es.end_time,
                  e.title AS exam_title,
                  e.duration_minutes
           FROM registrations r
           JOIN exam_sessions es ON es.id = r.session_id
           JOIN exams e ON e.id = es.exam_id
           WHERE r.session_id = ? AND r.user_id = ?";
$stmtReg = mysqli_prepare($conn, $sqlReg);
mysqli_stmt_bind_param($stmtReg, 'ii', $sessionId, $userId);
mysqli_stmt_execute($stmtReg);
$registration = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtReg));

if ($registration === null) {
    set_flash('error', 'Bạn chưa được xếp vào ca thi này.');
    redirect('index.php');
}

$registrationId = (int) $registration['registration_id'];
$examId = (int) $registration['exam_id'];
$durationMinutes = (int) $registration['duration_minutes'];
$startTs = strtotime((string) $registration['start_time']);
$endTs = strtotime((string) $registration['end_time']);
$nowTs = time();

// 2. Lấy hoặc tạo bài làm (submissions)
$stmtSub = mysqli_prepare($conn, 'SELECT * FROM submissions WHERE registration_id = ?');
mysqli_stmt_bind_param($stmtSub, 'i', $registrationId);
mysqli_stmt_execute($stmtSub);
$submission = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSub));

if ($submission !== null && $submission['status'] === 'submitted') {
    redirect('student/result.php?submission_id=' . (int) $submission['id']);
}

if ($submission === null) {
    if ($nowTs < $startTs) {
        set_flash('error', 'Ca thi chưa đến giờ mở phòng.');
        redirect('index.php');
    }
    if ($nowTs > $endTs) {
        set_flash('error', 'Ca thi đã đóng, không thể vào phòng thi.');
        redirect('index.php');
    }

    $stmtInsertSub = mysqli_prepare(
        $conn,
        "INSERT INTO submissions (registration_id, started_at, status) VALUES (?, NOW(), 'in_progress')"
    );
    mysqli_stmt_bind_param($stmtInsertSub, 'i', $registrationId);
    mysqli_stmt_execute($stmtInsertSub);

    $stmtSub = mysqli_prepare($conn, 'SELECT * FROM submissions WHERE registration_id = ?');
    mysqli_stmt_bind_param($stmtSub, 'i', $registrationId);
    mysqli_stmt_execute($stmtSub);
    $submission = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSub));
}

$submissionId = (int) $submission['id'];
$startedTs = strtotime((string) $submission['started_at']);
$deadlineTs = min($startedTs + ($durationMinutes * 60), $endTs);
$remainingSeconds = max(0, $deadlineTs - $nowTs);

// Nếu đã hết thời gian làm bài -> tự động nộp bài và chấm Nghe/Đọc
if ($remainingSeconds <= 0) {
    grade_objective_skills($conn, $submissionId);
    set_flash('success', 'Đã hết thời gian làm bài. Hệ thống đã tự động nộp bài của bạn.');
    redirect('student/result.php?submission_id=' . $submissionId);
}

// 3. Lấy danh sách câu hỏi thuộc đề thi và phương án lựa chọn
$sqlQuestions = "SELECT q.id,
                        q.skill,
                        q.content,
                        q.passage_text,
                        q.audio_path,
                        q.image_path,
                        q.min_words,
                        eq.question_order,
                        eq.points
                 FROM exam_questions eq
                 JOIN questions q ON q.id = eq.question_id
                 WHERE eq.exam_id = ?
                 ORDER BY eq.question_order ASC, q.id ASC";
$stmtQ = mysqli_prepare($conn, $sqlQuestions);
mysqli_stmt_bind_param($stmtQ, 'i', $examId);
mysqli_stmt_execute($stmtQ);
$allQuestions = mysqli_fetch_all(mysqli_stmt_get_result($stmtQ), MYSQLI_ASSOC);

$questionsBySkill = [
    'listening' => [],
    'reading' => [],
    'writing' => [],
    'speaking' => [],
];
$questionMap = [];

foreach ($allQuestions as $q) {
    $qId = (int) $q['id'];
    $skill = (string) $q['skill'];
    $questionMap[$qId] = $q;
    if (isset($questionsBySkill[$skill])) {
        $questionsBySkill[$skill][] = $q;
    }
}

// Lấy toàn bộ phương án A/B/C/D cho câu hỏi Nghe & Đọc thuộc đề này
$optionsByQuestion = [];
$validOptionMap = []; // [question_id][option_id] = true
$sqlOptions = "SELECT qo.id, qo.question_id, qo.option_label, qo.option_text
               FROM question_options qo
               JOIN exam_questions eq ON eq.question_id = qo.question_id
               WHERE eq.exam_id = ?
               ORDER BY qo.question_id ASC, qo.option_label ASC";
$stmtOpt = mysqli_prepare($conn, $sqlOptions);
mysqli_stmt_bind_param($stmtOpt, 'i', $examId);
mysqli_stmt_execute($stmtOpt);
$resOpt = mysqli_stmt_get_result($stmtOpt);

while ($opt = mysqli_fetch_assoc($resOpt)) {
    $qId = (int) $opt['question_id'];
    $optId = (int) $opt['id'];
    $optionsByQuestion[$qId][] = $opt;
    $validOptionMap[$qId][$optId] = true;
}

// Lấy các câu trả lời đã lưu từ trước
$savedAnswers = [];
$stmtAns = mysqli_prepare(
    $conn,
    'SELECT question_id, option_id, text_answer, word_count, audio_path FROM submission_answers WHERE submission_id = ?'
);
mysqli_stmt_bind_param($stmtAns, 'i', $submissionId);
mysqli_stmt_execute($stmtAns);
$resAns = mysqli_stmt_get_result($stmtAns);
while ($ans = mysqli_fetch_assoc($resAns)) {
    $savedAnswers[(int) $ans['question_id']] = $ans;
}

$allowedTabs = ['listening', 'reading', 'writing', 'speaking'];
$activeTab = isset($_GET['tab']) && in_array($_GET['tab'], $allowedTabs, true)
    ? (string) $_GET['tab']
    : 'listening';

// 4. Xử lý lưu bài làm theo từng kỹ năng (Form POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_str('action');

    if ($action === 'save_listening' || $action === 'save_reading') {
        $targetSkill = $action === 'save_listening' ? 'listening' : 'reading';
        $postedAnswers = $_POST['answers'] ?? [];
        $savedCount = 0;

        if (is_array($postedAnswers)) {
            $sqlSaveOpt = 'INSERT INTO submission_answers (submission_id, question_id, option_id)
                           VALUES (?, ?, ?)
                           ON DUPLICATE KEY UPDATE option_id = VALUES(option_id)';
            $stmtSaveOpt = mysqli_prepare($conn, $sqlSaveOpt);

            foreach ($postedAnswers as $qIdRaw => $optIdRaw) {
                $qId = (int) $qIdRaw;
                $optId = (int) $optIdRaw;

                if (
                    isset($questionMap[$qId])
                    && $questionMap[$qId]['skill'] === $targetSkill
                    && isset($validOptionMap[$qId][$optId])
                ) {
                    mysqli_stmt_bind_param($stmtSaveOpt, 'iii', $submissionId, $qId, $optId);
                    mysqli_stmt_execute($stmtSaveOpt);
                    $savedCount++;
                }
            }
        }

        $skillLabel = $targetSkill === 'listening' ? 'Nghe' : 'Đọc';
        set_flash('success', "Đã lưu đáp án phần {$skillLabel} ({$savedCount} câu đã chọn).");
        redirect('student/exam_room.php?session_id=' . $sessionId . '&tab=' . $targetSkill);
    }

    if ($action === 'save_writing') {
        $postedWriting = $_POST['writing'] ?? [];
        $totalWords = 0;

        if (is_array($postedWriting)) {
            $sqlSaveText = 'INSERT INTO submission_answers (submission_id, question_id, text_answer, word_count)
                            VALUES (?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE text_answer = VALUES(text_answer), word_count = VALUES(word_count)';
            $stmtSaveText = mysqli_prepare($conn, $sqlSaveText);

            foreach ($postedWriting as $qIdRaw => $textRaw) {
                $qId = (int) $qIdRaw;
                if (isset($questionMap[$qId]) && $questionMap[$qId]['skill'] === 'writing' && is_string($textRaw)) {
                    $text = trim($textRaw);
                    $wordCount = count_words_text($text);
                    $totalWords += $wordCount;

                    mysqli_stmt_bind_param($stmtSaveText, 'iisi', $submissionId, $qId, $text, $wordCount);
                    mysqli_stmt_execute($stmtSaveText);
                }
            }
        }

        set_flash('success', "Đã lưu nháp bài Viết ({$totalWords} từ).");
        redirect('student/exam_room.php?session_id=' . $sessionId . '&tab=writing');
    }

    if ($action === 'save_speaking') {
        $qId = isset($_POST['question_id']) ? (int) $_POST['question_id'] : 0;

        if (!isset($questionMap[$qId]) || $questionMap[$qId]['skill'] !== 'speaking') {
            set_flash('error', 'Câu hỏi phần Nói không hợp lệ.');
            redirect('student/exam_room.php?session_id=' . $sessionId . '&tab=speaking');
        }

        $upload = upload_speaking_audio($_FILES['speaking_audio'] ?? [], $submissionId, $qId);
        if (!$upload['ok']) {
            set_flash('error', (string) ($upload['error'] ?? 'Lỗi lưu file ghi âm.'));
            redirect('student/exam_room.php?session_id=' . $sessionId . '&tab=speaking');
        }

        $newAudioPath = (string) $upload['path'];

        // Xóa file ghi âm cũ của câu này (nếu có) để tránh rác
        $oldAudioPath = (string) ($savedAnswers[$qId]['audio_path'] ?? '');
        if ($oldAudioPath !== '' && str_starts_with($oldAudioPath, 'uploads/speaking/')) {
            $oldFullPath = __DIR__ . '/../' . $oldAudioPath;
            if (is_file($oldFullPath)) {
                @unlink($oldFullPath);
            }
        }

        $sqlSaveAudio = 'INSERT INTO submission_answers (submission_id, question_id, audio_path)
                         VALUES (?, ?, ?)
                         ON DUPLICATE KEY UPDATE audio_path = VALUES(audio_path)';
        $stmtSaveAudio = mysqli_prepare($conn, $sqlSaveAudio);
        mysqli_stmt_bind_param($stmtSaveAudio, 'iis', $submissionId, $qId, $newAudioPath);
        mysqli_stmt_execute($stmtSaveAudio);

        set_flash('success', 'Đã lưu file ghi âm phần Nói thành công.');
        redirect('student/exam_room.php?session_id=' . $sessionId . '&tab=speaking');
    }
}

// Tính tiến độ hoàn thành từng kỹ năng để hiển thị trên tab
$countAnswered = [
    'listening' => 0,
    'reading' => 0,
    'writing' => 0,
    'speaking' => 0,
];
foreach ($questionsBySkill['listening'] as $q) {
    if (!empty($savedAnswers[(int) $q['id']]['option_id'])) {
        $countAnswered['listening']++;
    }
}
foreach ($questionsBySkill['reading'] as $q) {
    if (!empty($savedAnswers[(int) $q['id']]['option_id'])) {
        $countAnswered['reading']++;
    }
}
foreach ($questionsBySkill['writing'] as $q) {
    if (trim((string) ($savedAnswers[(int) $q['id']]['text_answer'] ?? '')) !== '') {
        $countAnswered['writing']++;
    }
}
foreach ($questionsBySkill['speaking'] as $q) {
    if (trim((string) ($savedAnswers[(int) $q['id']]['audio_path'] ?? '')) !== '') {
        $countAnswered['speaking']++;
    }
}

$pageTitle = 'Phòng thi 4 kỹ năng - ' . $registration['exam_title'];
require __DIR__ . '/../includes/header.php';
?>

<div class="exam-header">
    <div>
        <h1><?= e($registration['exam_title']) ?></h1>
        <p style="margin: 0;">
            Ca thi: <strong><?= e($registration['session_name']) ?></strong> |
            Phòng: <strong><?= e($registration['room_name']) ?></strong> |
            Mã dự thi: <strong><?= e($registration['exam_code']) ?></strong>
        </p>
        <p class="meta" style="margin: 4px 0 0;">
            Bắt đầu lúc: <?= e(format_datetime_vn($submission['started_at'])) ?> |
            Thời lượng: <?= $durationMinutes ?> phút
        </p>
    </div>

    <div class="exam-timer-box">
        <div id="exam-timer"
             class="exam-timer"
             data-remaining-seconds="<?= $remainingSeconds ?>"
             data-submission-id="<?= $submissionId ?>">
            --:--:--
        </div>
        <form id="submit-exam-form" method="POST" action="<?= e(app_url('student/submit.php')) ?>">
            <input type="hidden" name="submission_id" value="<?= $submissionId ?>">
            <button type="submit" class="btn btn-danger" id="btn-submit-exam">
                Nộp bài thi
            </button>
        </form>
    </div>
</div>

<!-- Thanh chuyển 4 kỹ năng -->
<div class="skill-tabs">
    <a class="skill-tab <?= $activeTab === 'listening' ? 'active' : '' ?>"
       href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=listening')) ?>">
        1. Nghe (<?= $countAnswered['listening'] ?>/<?= count($questionsBySkill['listening']) ?>)
    </a>
    <a class="skill-tab <?= $activeTab === 'reading' ? 'active' : '' ?>"
       href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=reading')) ?>">
        2. Đọc (<?= $countAnswered['reading'] ?>/<?= count($questionsBySkill['reading']) ?>)
    </a>
    <a class="skill-tab <?= $activeTab === 'writing' ? 'active' : '' ?>"
       href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=writing')) ?>">
        3. Viết (<?= $countAnswered['writing'] ?>/<?= count($questionsBySkill['writing']) ?>)
    </a>
    <a class="skill-tab <?= $activeTab === 'speaking' ? 'active' : '' ?>"
       href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=speaking')) ?>">
        4. Nói (<?= $countAnswered['speaking'] ?>/<?= count($questionsBySkill['speaking']) ?>)
    </a>
</div>

<div class="card">
    <?php if ($activeTab === 'listening'): ?>
        <!-- ==================== KỸ NĂNG 1: NGHE ==================== -->
        <h2>Phần 1: Kỹ năng Nghe (Listening)</h2>
        <p class="meta">Mỗi file nghe chỉ được phát tối đa <strong>2 lượt</strong>. Hãy bấm <strong>Lưu phần Nghe</strong> sau khi chọn đáp án.</p>

        <?php if ($questionsBySkill['listening'] === []): ?>
            <div class="notice">Đề thi này chưa có câu hỏi phần Nghe.</div>
        <?php else: ?>
            <form method="POST" action="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=listening')) ?>">
                <input type="hidden" name="session_id" value="<?= $sessionId ?>">
                <input type="hidden" name="action" value="save_listening">

                <?php
                $shownAudios = [];
                $audioIndex = 0;
                $qNum = 1;
                foreach ($questionsBySkill['listening'] as $q):
                    $qId = (int) $q['id'];
                    $audioPath = trim((string) ($q['audio_path'] ?? ''));
                    $selectedOpt = (int) ($savedAnswers[$qId]['option_id'] ?? 0);

                    if ($audioPath !== '' && !isset($shownAudios[$audioPath])):
                        $shownAudios[$audioPath] = true;
                        $audioIndex++;
                        $audioExists = is_file(__DIR__ . '/../' . $audioPath);
                ?>
                    <div class="audio-box"
                         data-audio-limiter
                         data-storage-key="cnweb_audio_s<?= $submissionId ?>_a<?= $audioIndex ?>"
                         data-max-plays="2">
                        <strong>File nghe #<?= $audioIndex ?></strong>
                        <?php if ($audioExists): ?>
                            <div class="audio-controls-row">
                                <button type="button" class="btn btn-sm js-audio-play-btn">Phát bài nghe</button>
                                <span class="js-audio-counter meta">Lượt nghe: 0/2</span>
                            </div>
                            <audio class="js-limited-audio" preload="metadata" style="width: 100%; margin-top: 10px;">
                                <source src="<?= e(app_url($audioPath)) ?>">
                                Trình duyệt không hỗ trợ phát audio.
                            </audio>
                        <?php else: ?>
                            <p class="alert alert-warning" style="margin: 8px 0 0;">
                                Chưa tìm thấy file âm thanh <code><?= e($audioPath) ?></code> trên máy chủ.
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="question-item">
                    <p class="question-title">
                        Câu <?= $qNum++ ?> (<?= e($q['points']) ?> điểm): <?= e($q['content']) ?>
                    </p>
                    <?php if (!empty($q['image_path']) && is_file(__DIR__ . '/../' . $q['image_path'])): ?>
                        <img src="<?= e(app_url($q['image_path'])) ?>" alt="Hình minh họa" class="question-image">
                    <?php endif; ?>

                    <?php foreach ($optionsByQuestion[$qId] ?? [] as $opt): ?>
                        <?php $optId = (int) $opt['id']; ?>
                        <label class="option-label">
                            <input type="radio"
                                   name="answers[<?= $qId ?>]"
                                   value="<?= $optId ?>"
                                   <?= $selectedOpt === $optId ? 'checked' : '' ?>>
                            <span><strong><?= e($opt['option_label']) ?>.</strong> <?= e($opt['option_text']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>

                <div class="actions-row">
                    <button type="submit" class="btn btn-success">Lưu phần Nghe</button>
                    <a class="btn btn-outline" href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=reading')) ?>">
                        Sang phần Đọc &rarr;
                    </a>
                </div>
            </form>
        <?php endif; ?>

    <?php elseif ($activeTab === 'reading'): ?>
        <!-- ==================== KỸ NĂNG 2: ĐỌC ==================== -->
        <h2>Phần 2: Kỹ năng Đọc (Reading)</h2>
        <p class="meta">Đọc kỹ đoạn văn và chọn đáp án đúng, sau đó bấm <strong>Lưu phần Đọc</strong>.</p>

        <?php if ($questionsBySkill['reading'] === []): ?>
            <div class="notice">Đề thi này chưa có câu hỏi phần Đọc.</div>
        <?php else: ?>
            <form method="POST" action="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=reading')) ?>">
                <input type="hidden" name="session_id" value="<?= $sessionId ?>">
                <input type="hidden" name="action" value="save_reading">

                <?php
                $lastPassage = null;
                $qNum = 1;
                foreach ($questionsBySkill['reading'] as $q):
                    $qId = (int) $q['id'];
                    $passage = trim((string) ($q['passage_text'] ?? ''));
                    $selectedOpt = (int) ($savedAnswers[$qId]['option_id'] ?? 0);

                    if ($passage !== '' && $passage !== $lastPassage):
                        $lastPassage = $passage;
                ?>
                    <div class="passage-box">
                        <strong>Đoạn văn đọc hiểu:</strong><br>
                        <?= e($passage) ?>
                    </div>
                <?php endif; ?>

                <div class="question-item">
                    <p class="question-title">
                        Câu <?= $qNum++ ?> (<?= e($q['points']) ?> điểm): <?= e($q['content']) ?>
                    </p>
                    <?php if (!empty($q['image_path']) && is_file(__DIR__ . '/../' . $q['image_path'])): ?>
                        <img src="<?= e(app_url($q['image_path'])) ?>" alt="Hình minh họa" class="question-image">
                    <?php endif; ?>

                    <?php foreach ($optionsByQuestion[$qId] ?? [] as $opt): ?>
                        <?php $optId = (int) $opt['id']; ?>
                        <label class="option-label">
                            <input type="radio"
                                   name="answers[<?= $qId ?>]"
                                   value="<?= $optId ?>"
                                   <?= $selectedOpt === $optId ? 'checked' : '' ?>>
                            <span><strong><?= e($opt['option_label']) ?>.</strong> <?= e($opt['option_text']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>

                <div class="actions-row">
                    <button type="submit" class="btn btn-success">Lưu phần Đọc</button>
                    <a class="btn btn-outline" href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=writing')) ?>">
                        Sang phần Viết &rarr;
                    </a>
                </div>
            </form>
        <?php endif; ?>

    <?php elseif ($activeTab === 'writing'): ?>
        <!-- ==================== KỸ NĂNG 3: VIẾT ==================== -->
        <h2>Phần 3: Kỹ năng Viết (Writing)</h2>
        <p class="meta">Nhập bài viết của bạn vào ô bên dưới. Hệ thống đếm số từ tự động và cho phép lưu nháp nhiều lần trước khi nộp bài.</p>

        <?php if ($questionsBySkill['writing'] === []): ?>
            <div class="notice">Đề thi này chưa có câu hỏi phần Viết.</div>
        <?php else: ?>
            <form method="POST" action="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=writing')) ?>">
                <input type="hidden" name="session_id" value="<?= $sessionId ?>">
                <input type="hidden" name="action" value="save_writing">

                <?php
                $qNum = 1;
                foreach ($questionsBySkill['writing'] as $q):
                    $qId = (int) $q['id'];
                    $minWords = (int) $q['min_words'];
                    $savedText = (string) ($savedAnswers[$qId]['text_answer'] ?? '');
                    $savedWordCount = count_words_text($savedText);
                ?>
                <div class="question-item">
                    <p class="question-title">
                        Đề bài <?= $qNum++ ?> (<?= e($q['points']) ?> điểm): <?= e($q['content']) ?>
                    </p>
                    <?php if (!empty($q['image_path']) && is_file(__DIR__ . '/../' . $q['image_path'])): ?>
                        <img src="<?= e(app_url($q['image_path'])) ?>" alt="Hình minh họa" class="question-image">
                    <?php endif; ?>
                    <?php if ($minWords > 0): ?>
                        <p class="meta">Yêu cầu tối thiểu: <strong><?= $minWords ?> từ</strong>.</p>
                    <?php endif; ?>

                    <textarea name="writing[<?= $qId ?>]"
                              rows="10"
                              class="js-writing-textarea"
                              data-min-words="<?= $minWords ?>"
                              data-counter-target="word-count-<?= $qId ?>"
                              placeholder="Nhập bài viết tiếng Anh của bạn tại đây..."><?= e($savedText) ?></textarea>

                    <p id="word-count-<?= $qId ?>" class="word-counter <?= ($minWords === 0 || $savedWordCount >= $minWords) ? 'ok' : 'short' ?>">
                        Số từ hiện tại: <?= $savedWordCount ?><?= $minWords > 0 ? ' / ' . $minWords . ' từ tối thiểu' : ' từ' ?>
                    </p>
                </div>
                <?php endforeach; ?>

                <div class="actions-row">
                    <button type="submit" class="btn btn-success">Lưu nháp bài Viết</button>
                    <a class="btn btn-outline" href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=speaking')) ?>">
                        Sang phần Nói &rarr;
                    </a>
                </div>
            </form>
        <?php endif; ?>

    <?php elseif ($activeTab === 'speaking'): ?>
        <!-- ==================== KỸ NĂNG 4: NÓI ==================== -->
        <h2>Phần 4: Kỹ năng Nói (Speaking)</h2>
        <p class="meta">
            Bạn có thể ghi âm trực tiếp bằng micro trên trình duyệt hoặc chọn file audio dự phòng
            (<code>.webm</code>, <code>.mp3</code>, <code>.wav</code>, <code>.ogg</code>, tối đa 20MB), sau đó bấm <strong>Lưu bài Nói</strong>.
        </p>

        <?php if ($questionsBySkill['speaking'] === []): ?>
            <div class="notice">Đề thi này chưa có câu hỏi phần Nói.</div>
        <?php else: ?>
            <?php
            $qNum = 1;
            foreach ($questionsBySkill['speaking'] as $q):
                $qId = (int) $q['id'];
                $savedAudio = (string) ($savedAnswers[$qId]['audio_path'] ?? '');
            ?>
                <form method="POST"
                      enctype="multipart/form-data"
                      action="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=speaking')) ?>"
                      class="question-item js-speaking-form">
                    <input type="hidden" name="session_id" value="<?= $sessionId ?>">
                    <input type="hidden" name="action" value="save_speaking">
                    <input type="hidden" name="question_id" value="<?= $qId ?>">

                    <p class="question-title">
                        Đề bài <?= $qNum++ ?> (<?= e($q['points']) ?> điểm): <?= e($q['content']) ?>
                    </p>
                    <?php if (!empty($q['image_path']) && is_file(__DIR__ . '/../' . $q['image_path'])): ?>
                        <img src="<?= e(app_url($q['image_path'])) ?>" alt="Hình minh họa" class="question-image">
                    <?php endif; ?>

                    <?php if ($savedAudio !== ''): ?>
                        <div class="alert alert-success" style="margin-bottom: 12px;">
                            <strong>Bản ghi âm đã lưu trên hệ thống:</strong>
                            <audio controls style="width: 100%; margin-top: 8px;">
                                <source src="<?= e(app_url($savedAudio)) ?>">
                                Trình duyệt không hỗ trợ thẻ audio.
                            </audio>
                        </div>
                    <?php endif; ?>

                    <div class="recorder-box" data-recorder>
                        <strong>Ghi âm trực tiếp bằng micro:</strong>
                        <div class="actions-row" style="margin-top: 8px;">
                            <button type="button" class="btn btn-sm js-btn-record">Bắt đầu ghi âm</button>
                            <button type="button" class="btn btn-sm btn-danger js-btn-stop" disabled>Dừng ghi âm</button>
                        </div>
                        <p class="recorder-status js-recorder-status">Chưa ghi âm.</p>
                        <audio controls class="js-recorder-preview" style="width: 100%; display: none; margin-top: 8px;"></audio>
                    </div>

                    <label>
                        Hoặc chọn file ghi âm dự phòng từ máy (.webm, .mp3, .wav, .ogg – tối đa 20MB)
                        <input type="file"
                               name="speaking_audio"
                               class="js-speaking-file"
                               accept=".webm,.mp3,.wav,.ogg,.m4a,audio/*">
                    </label>

                    <div class="actions-row">
                        <button type="submit" class="btn btn-success">Lưu bài Nói</button>
                    </div>
                </form>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script src="<?= e(app_url('assets/js/exam_room.js')) ?>"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
