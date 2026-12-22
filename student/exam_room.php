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

// 1. Kiểm tra thí sinh có thuộc ca thi này không
$sqlReg = "SELECT r.id AS registration_id, r.exam_code,
                  es.id AS session_id, es.exam_id, es.session_name, es.room_name,
                  es.start_time, es.end_time, es.shuffle_options,
                  e.title AS exam_title, e.duration_minutes
           FROM registrations r
           JOIN exam_sessions es ON es.id = r.session_id
           JOIN exams e ON e.id = es.exam_id
           WHERE r.session_id = ? AND r.user_id = ?";
$stmtReg = mysqli_prepare($conn, $sqlReg);
mysqli_stmt_bind_param($stmtReg, 'ii', $sessionId, $userId);
mysqli_stmt_execute($stmtReg);
$caThi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtReg));

if ($caThi === null) {
    set_flash('error', 'Bạn chưa được xếp vào ca thi này.');
    redirect('index.php');
}

$regId = (int) $caThi['registration_id'];
$examId = (int) $caThi['exam_id'];
$thoiLuongPhut = (int) $caThi['duration_minutes'];
$gioMo = strtotime($caThi['start_time']);
$gioDong = strtotime($caThi['end_time']);
$bayGio = time();

// 2. Lấy hoặc tạo bản ghi bài làm trong bảng submissions
$stmtSub = mysqli_prepare($conn, 'SELECT * FROM submissions WHERE registration_id = ?');
mysqli_stmt_bind_param($stmtSub, 'i', $regId);
mysqli_stmt_execute($stmtSub);
$baiLam = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSub));

if ($baiLam !== null && $baiLam['status'] === 'submitted') {
    redirect('student/result.php?submission_id=' . (int) $baiLam['id']);
}

if ($baiLam === null) {
    if ($bayGio < $gioMo || $bayGio > $gioDong) {
        set_flash('error', 'Ca thi hiện không nằm trong thời gian mở phòng.');
        redirect('index.php');
    }

    $stmtTao = mysqli_prepare($conn, "INSERT INTO submissions (registration_id, started_at, status) VALUES (?, NOW(), 'in_progress')");
    mysqli_stmt_bind_param($stmtTao, 'i', $regId);
    mysqli_stmt_execute($stmtTao);

    mysqli_stmt_execute($stmtSub);
    $baiLam = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSub));
}

$submissionId = (int) $baiLam['id'];
$gioVao = strtotime($baiLam['started_at']);
$hanNop = min($gioVao + $thoiLuongPhut * 60, $gioDong);
$conLaiGiay = max(0, $hanNop - $bayGio);

// Hết giờ thì tự động nộp bài
if ($conLaiGiay <= 0) {
    cham_trac_nghiem($conn, $submissionId);
    set_flash('success', 'Đã hết giờ làm bài, hệ thống tự động nộp bài.');
    redirect('student/result.php?submission_id=' . $submissionId);
}

// 3. Lấy câu hỏi theo 4 kỹ năng và các đáp án A/B/C/D
$sqlQ = "SELECT q.*, eq.points
         FROM exam_questions eq
         JOIN questions q ON q.id = eq.question_id
         WHERE eq.exam_id = ?
         ORDER BY eq.question_order ASC";
$stmtQ = mysqli_prepare($conn, $sqlQ);
mysqli_stmt_bind_param($stmtQ, 'i', $examId);
mysqli_stmt_execute($stmtQ);
$tatCaCauHoi = mysqli_fetch_all(mysqli_stmt_get_result($stmtQ), MYSQLI_ASSOC);

$cauHoi = ['listening' => [], 'reading' => [], 'writing' => [], 'speaking' => []];
$dsCauTheoId = [];
foreach ($tatCaCauHoi as $q) {
    $qId = (int) $q['id'];
    $cauHoi[$q['skill']][] = $q;
    $dsCauTheoId[$qId] = $q;
}

$phuongAn = [];
$sqlOpt = "SELECT qo.*
           FROM question_options qo
           JOIN exam_questions eq ON eq.question_id = qo.question_id
           WHERE eq.exam_id = ?
           ORDER BY qo.question_id ASC, qo.option_label ASC";
$stmtOpt = mysqli_prepare($conn, $sqlOpt);
mysqli_stmt_bind_param($stmtOpt, 'i', $examId);
mysqli_stmt_execute($stmtOpt);
$resOpt = mysqli_stmt_get_result($stmtOpt);
while ($opt = mysqli_fetch_assoc($resOpt)) {
    $phuongAn[(int) $opt['question_id']][] = $opt;
}

if ((int) $caThi['shuffle_options'] === 1) {
    foreach ($phuongAn as $qId => $dsOpt) {
        $phuongAn[$qId] = dao_dap_an($dsOpt, $submissionId, (int) $qId);
    }
}

// Lấy câu trả lời thí sinh đã lưu trước đó
$daLuu = [];
$stmtAns = mysqli_prepare($conn, 'SELECT * FROM submission_answers WHERE submission_id = ?');
mysqli_stmt_bind_param($stmtAns, 'i', $submissionId);
mysqli_stmt_execute($stmtAns);
$resAns = mysqli_stmt_get_result($stmtAns);
while ($ans = mysqli_fetch_assoc($resAns)) {
    $daLuu[(int) $ans['question_id']] = $ans;
}

$tab = $_GET['tab'] ?? 'listening';
if (!in_array($tab, ['listening', 'reading', 'writing', 'speaking'], true)) {
    $tab = 'listening';
}

// 4. Xử lý khi thí sinh bấm Lưu từng kỹ năng (Form POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_str('action');

    if ($action === 'save_listening' || $action === 'save_reading') {
        $kyNang = $action === 'save_listening' ? 'listening' : 'reading';
        $dapAnGui = $_POST['answers'] ?? [];
        $dem = 0;

        $sqlSave = 'INSERT INTO submission_answers (submission_id, question_id, option_id)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE option_id = VALUES(option_id)';
        $stmtSave = mysqli_prepare($conn, $sqlSave);

        if (is_array($dapAnGui)) {
            foreach ($dapAnGui as $qId => $optId) {
                $qId = (int) $qId;
                $optId = (int) $optId;

                $hopLe = false;
                foreach ($phuongAn[$qId] ?? [] as $opt) {
                    if ((int) $opt['id'] === $optId) {
                        $hopLe = true;
                        break;
                    }
                }

                if (isset($dsCauTheoId[$qId]) && $dsCauTheoId[$qId]['skill'] === $kyNang && $hopLe) {
                    mysqli_stmt_bind_param($stmtSave, 'iii', $submissionId, $qId, $optId);
                    mysqli_stmt_execute($stmtSave);
                    $dem++;
                }
            }
        }

        $tenKyNang = $kyNang === 'listening' ? 'Nghe' : 'Đọc';
        set_flash('success', "Đã lưu phần {$tenKyNang} ({$dem} câu).");
        redirect('student/exam_room.php?session_id=' . $sessionId . '&tab=' . $kyNang);
    }

    if ($action === 'save_writing') {
        $baiVietGui = $_POST['writing'] ?? [];
        $soTu = 0;

        $sqlSave = 'INSERT INTO submission_answers (submission_id, question_id, text_answer, word_count)
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE text_answer = VALUES(text_answer), word_count = VALUES(word_count)';
        $stmtSave = mysqli_prepare($conn, $sqlSave);

        if (is_array($baiVietGui)) {
            foreach ($baiVietGui as $qId => $noiDung) {
                $qId = (int) $qId;
                if (isset($dsCauTheoId[$qId]) && $dsCauTheoId[$qId]['skill'] === 'writing') {
                    $noiDung = trim((string) $noiDung);
                    $soTu = dem_so_tu($noiDung);
                    mysqli_stmt_bind_param($stmtSave, 'iisi', $submissionId, $qId, $noiDung, $soTu);
                    mysqli_stmt_execute($stmtSave);
                }
            }
        }

        set_flash('success', "Đã lưu nháp bài Viết ({$soTu} từ).");
        redirect('student/exam_room.php?session_id=' . $sessionId . '&tab=writing');
    }

    if ($action === 'save_speaking') {
        $qId = (int) ($_POST['question_id'] ?? 0);
        if (!isset($dsCauTheoId[$qId]) || $dsCauTheoId[$qId]['skill'] !== 'speaking') {
            set_flash('error', 'Câu hỏi Nói không hợp lệ.');
            redirect('student/exam_room.php?session_id=' . $sessionId . '&tab=speaking');
        }

        $kq = luu_file_noi($_FILES['speaking_audio'] ?? [], $submissionId, $qId);
        if (!$kq['ok']) {
            set_flash('error', $kq['loi']);
            redirect('student/exam_room.php?session_id=' . $sessionId . '&tab=speaking');
        }

        $duongDan = $kq['path'];
        $sqlSave = 'INSERT INTO submission_answers (submission_id, question_id, audio_path)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE audio_path = VALUES(audio_path)';
        $stmtSave = mysqli_prepare($conn, $sqlSave);
        mysqli_stmt_bind_param($stmtSave, 'iis', $submissionId, $qId, $duongDan);
        mysqli_stmt_execute($stmtSave);

        set_flash('success', 'Đã lưu file ghi âm phần Nói.');
        redirect('student/exam_room.php?session_id=' . $sessionId . '&tab=speaking');
    }
}

$pageTitle = 'Phòng thi 4 kỹ năng';
require __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="hang" style="justify-content: space-between;">
        <div>
            <h2><?= e($caThi['exam_title']) ?></h2>
            <p class="ghi-chu" style="margin: 0;">
                Ca thi: <strong><?= e($caThi['session_name']) ?></strong> |
                Phòng: <strong><?= e($caThi['room_name']) ?></strong> |
                SBD: <strong><?= e($caThi['exam_code']) ?></strong>
            </p>
        </div>

        <div style="text-align: right;">
            <div>Thời gian còn lại: <span id="dong-ho" class="dong-ho" data-giay="<?= $conLaiGiay ?>">--:--:--</span></div>
            <form id="form-nop-bai" method="POST" action="<?= e(app_url('student/submit.php')) ?>" style="margin-top: 8px;">
                <input type="hidden" name="submission_id" value="<?= $submissionId ?>">
                <button type="submit" class="btn btn-do" onclick="return confirm('Bạn chắc chắn muốn nộp bài thi?');">
                    Nộp bài thi
                </button>
            </form>
        </div>
    </div>
</div>

<!-- 4 tab kỹ năng -->
<div class="tabs">
    <a class="tab <?= $tab === 'listening' ? 'active' : '' ?>" href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=listening')) ?>">1. Nghe</a>
    <a class="tab <?= $tab === 'reading' ? 'active' : '' ?>" href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=reading')) ?>">2. Đọc</a>
    <a class="tab <?= $tab === 'writing' ? 'active' : '' ?>" href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=writing')) ?>">3. Viết</a>
    <a class="tab <?= $tab === 'speaking' ? 'active' : '' ?>" href="<?= e(app_url('student/exam_room.php?session_id=' . $sessionId . '&tab=speaking')) ?>">4. Nói</a>
</div>

<div class="card">
    <?php if ($tab === 'listening'): ?>
        <h3>Phần 1: Nghe (Listening)</h3>
        <p class="ghi-chu">File nghe chỉ được phát tối đa 2 lượt. Nhớ bấm "Lưu phần Nghe" sau khi chọn đáp án.</p>

        <form method="POST" action="">
            <input type="hidden" name="session_id" value="<?= $sessionId ?>">
            <input type="hidden" name="action" value="save_listening">

            <?php
            $audioDaHien = [];
            $soThuTu = 1;
            foreach ($cauHoi['listening'] as $q):
                $qId = (int) $q['id'];
                $chonCu = (int) ($daLuu[$qId]['option_id'] ?? 0);
                $audio = trim((string) ($q['audio_path'] ?? ''));

                if ($audio !== '' && !in_array($audio, $audioDaHien, true)):
                    $audioDaHien[] = $audio;
                    $chiSoAudio = count($audioDaHien);
            ?>
                <div class="box hop-nghe">
                    <?php if (is_file(__DIR__ . '/../' . $audio)): ?>
                        <div class="hang">
                            <button type="button" class="btn btn-phat-nghe" data-key="luot_nghe_<?= $submissionId ?>_<?= $chiSoAudio ?>">Phát bài nghe #<?= $chiSoAudio ?></button>
                            <span class="ghi-chu trang-thai-nghe">Lượt nghe: 0/2</span>
                        </div>
                        <audio class="audio-nghe" preload="metadata" style="width: 100%; margin-top: 8px;">
                            <source src="<?= e(app_url($audio)) ?>">
                        </audio>
                    <?php else: ?>
                        <p class="ghi-chu">Chưa có file âm thanh <code><?= e($audio) ?></code> trên máy chủ.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="cau-hoi">
                <p><strong>Câu <?= $soThuTu++ ?> (<?= e($q['points']) ?> điểm):</strong> <?= e($q['content']) ?></p>
                <?php foreach ($phuongAn[$qId] ?? [] as $opt): ?>
                    <label class="lua-chon">
                        <input type="radio" name="answers[<?= $qId ?>]" value="<?= (int) $opt['id'] ?>" <?= $chonCu === (int) $opt['id'] ? 'checked' : '' ?>>
                        <strong><?= e($opt['display_label'] ?? $opt['option_label']) ?>.</strong> <?= e($opt['option_text']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>

            <button type="submit" class="btn btn-xanh">Lưu phần Nghe</button>
        </form>

    <?php elseif ($tab === 'reading'): ?>
        <h3>Phần 2: Đọc (Reading)</h3>
        <form method="POST" action="">
            <input type="hidden" name="session_id" value="<?= $sessionId ?>">
            <input type="hidden" name="action" value="save_reading">

            <?php
            $doanVanCu = '';
            $soThuTu = 1;
            foreach ($cauHoi['reading'] as $q):
                $qId = (int) $q['id'];
                $chonCu = (int) ($daLuu[$qId]['option_id'] ?? 0);
                $doanVan = trim((string) ($q['passage_text'] ?? ''));

                if ($doanVan !== '' && $doanVan !== $doanVanCu):
                    $doanVanCu = $doanVan;
            ?>
                <div class="doan-van"><strong>Đoạn văn:</strong><br><?= e($doanVan) ?></div>
            <?php endif; ?>

            <div class="cau-hoi">
                <p><strong>Câu <?= $soThuTu++ ?> (<?= e($q['points']) ?> điểm):</strong> <?= e($q['content']) ?></p>
                <?php foreach ($phuongAn[$qId] ?? [] as $opt): ?>
                    <label class="lua-chon">
                        <input type="radio" name="answers[<?= $qId ?>]" value="<?= (int) $opt['id'] ?>" <?= $chonCu === (int) $opt['id'] ? 'checked' : '' ?>>
                        <strong><?= e($opt['display_label'] ?? $opt['option_label']) ?>.</strong> <?= e($opt['option_text']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>

            <button type="submit" class="btn btn-xanh">Lưu phần Đọc</button>
        </form>

    <?php elseif ($tab === 'writing'): ?>
        <h3>Phần 3: Viết (Writing)</h3>
        <form method="POST" action="">
            <input type="hidden" name="session_id" value="<?= $sessionId ?>">
            <input type="hidden" name="action" value="save_writing">

            <?php foreach ($cauHoi['writing'] as $q): ?>
                <?php
                $qId = (int) $q['id'];
                $minWords = (int) $q['min_words'];
                $baiCu = (string) ($daLuu[$qId]['text_answer'] ?? '');
                ?>
                <div class="cau-hoi">
                    <p><strong>Đề bài:</strong> <?= e($q['content']) ?></p>
                    <?php if ($minWords > 0): ?>
                        <p class="ghi-chu">Số từ tối thiểu: <strong><?= $minWords ?> từ</strong></p>
                    <?php endif; ?>

                    <textarea id="o-viet" name="writing[<?= $qId ?>]" rows="10" data-min="<?= $minWords ?>"><?= e($baiCu) ?></textarea>
                    <p id="dem-tu" class="ghi-chu">Số từ hiện tại: <?= dem_so_tu($baiCu) ?></p>
                </div>
            <?php endforeach; ?>

            <button type="submit" class="btn btn-xanh">Lưu nháp bài Viết</button>
        </form>

    <?php elseif ($tab === 'speaking'): ?>
        <h3>Phần 4: Nói (Speaking)</h3>

        <?php foreach ($cauHoi['speaking'] as $q): ?>
            <?php
            $qId = (int) $q['id'];
            $fileDaLuu = (string) ($daLuu[$qId]['audio_path'] ?? '');
            ?>
            <form method="POST" enctype="multipart/form-data" action="" class="cau-hoi">
                <input type="hidden" name="session_id" value="<?= $sessionId ?>">
                <input type="hidden" name="action" value="save_speaking">
                <input type="hidden" name="question_id" value="<?= $qId ?>">

                <p><strong>Đề bài:</strong> <?= e($q['content']) ?></p>

                <?php if ($fileDaLuu !== ''): ?>
                    <div class="alert alert-success">
                        <p style="margin: 0 0 6px;">Bản ghi âm đã lưu:</p>
                        <audio controls style="width: 100%;">
                            <source src="<?= e(app_url($fileDaLuu)) ?>">
                        </audio>
                    </div>
                <?php endif; ?>

                <div class="box hop-noi">
                    <p style="margin-top: 0;"><strong>Ghi âm trực tiếp bằng micro:</strong></p>
                    <div class="hang">
                        <button type="button" class="btn btn-ghi-am">Bắt đầu ghi âm</button>
                        <button type="button" class="btn btn-do btn-dung" disabled>Dừng ghi âm</button>
                    </div>
                    <p class="ghi-chu trang-thai-ghi">Chưa ghi âm.</p>
                    <audio class="nghe-lai" controls style="width: 100%; display: none;"></audio>
                </div>

                <label>
                    Hoặc chọn file ghi âm dự phòng (.webm, .mp3, .wav, .ogg - tối đa 20MB)
                    <input type="file" class="file-noi" name="speaking_audio" accept=".webm,.mp3,.wav,.ogg,.m4a,audio/*">
                </label>

                <button type="submit" class="btn btn-xanh">Lưu bài Nói</button>
            </form>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script src="<?= e(app_url('assets/js/exam_room.js')) ?>"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
