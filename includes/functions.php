<?php
declare(strict_types=1);

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

function post_str(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function old(string $key, string $default = ''): string
{
    if (isset($_POST[$key])) {
        $value = post_str($key);
    } else {
        $value = $default;
    }

    return e($value);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function format_datetime_vn(?string $datetime): string
{
    if ($datetime === null || trim($datetime) === '') {
        return '-';
    }
    $ts = strtotime($datetime);
    return $ts !== false ? date('d/m/Y H:i', $ts) : $datetime;
}

function count_words_text(string $text): int
{
    $clean = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if ($clean === '') {
        return 0;
    }
    return count(explode(' ', $clean));
}

/**
 * Chấm tự động kỹ năng Nghe và Đọc dựa trên exam_questions.points
 * và question_options.is_correct = 1, sau đó chốt trạng thái bài nộp.
 *
 * @return array{listening_score: float, reading_score: float}
 */
function grade_objective_skills(mysqli $conn, int $submissionId): array
{
    $sqlExam = 'SELECT es.exam_id
                FROM submissions s
                JOIN registrations r ON r.id = s.registration_id
                JOIN exam_sessions es ON es.id = r.session_id
                WHERE s.id = ?';
    $stmtExam = mysqli_prepare($conn, $sqlExam);
    mysqli_stmt_bind_param($stmtExam, 'i', $submissionId);
    mysqli_stmt_execute($stmtExam);
    $examRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtExam));

    if ($examRow === null) {
        return ['listening_score' => 0.0, 'reading_score' => 0.0];
    }

    $examId = (int) $examRow['exam_id'];

    $sqlScore = "SELECT q.skill, COALESCE(SUM(eq.points), 0) AS total_points
                 FROM submission_answers sa
                 JOIN exam_questions eq ON eq.question_id = sa.question_id AND eq.exam_id = ?
                 JOIN questions q ON q.id = sa.question_id
                 JOIN question_options qo ON qo.id = sa.option_id AND qo.question_id = q.id
                 WHERE sa.submission_id = ?
                   AND q.skill IN ('listening', 'reading')
                   AND qo.is_correct = 1
                 GROUP BY q.skill";
    $stmtScore = mysqli_prepare($conn, $sqlScore);
    mysqli_stmt_bind_param($stmtScore, 'ii', $examId, $submissionId);
    mysqli_stmt_execute($stmtScore);
    $resScore = mysqli_stmt_get_result($stmtScore);

    $scores = [
        'listening' => 0.0,
        'reading' => 0.0,
    ];

    while ($row = mysqli_fetch_assoc($resScore)) {
        $skill = (string) $row['skill'];
        if (isset($scores[$skill])) {
            $scores[$skill] = round((float) $row['total_points'], 2);
        }
    }

    $sqlUpdate = "UPDATE submissions
                  SET status = 'submitted',
                      submitted_at = COALESCE(submitted_at, NOW()),
                      listening_score = ?,
                      reading_score = ?
                  WHERE id = ?";
    $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
    mysqli_stmt_bind_param($stmtUpdate, 'ddi', $scores['listening'], $scores['reading'], $submissionId);
    mysqli_stmt_execute($stmtUpdate);

    return [
        'listening_score' => $scores['listening'],
        'reading_score' => $scores['reading'],
    ];
}

/**
 * Kiểm tra và lưu file ghi âm phần Nói vào uploads/speaking/.
 *
 * @return array{ok: bool, path?: string, error?: string}
 */
function upload_speaking_audio(array $file, int $submissionId, int $questionId): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Vui lòng ghi âm hoặc chọn một file audio trước khi lưu.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Tải file ghi âm thất bại (mã lỗi ' . (int) $file['error'] . ').'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'File tải lên không hợp lệ.'];
    }

    $maxBytes = 20 * 1024 * 1024; // 20MB theo tài liệu phân tích
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'error' => 'Dung lượng file ghi âm phải lớn hơn 0 và không vượt quá 20MB.'];
    }

    $originalName = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExts = ['webm', 'mp3', 'wav', 'ogg', 'm4a'];

    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Định dạng file không hợp lệ. Chỉ chấp nhận: .webm, .mp3, .wav, .ogg, .m4a.'];
    }

    $targetDir = __DIR__ . '/../uploads/speaking';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'error' => 'Không thể tạo thư mục lưu file ghi âm.'];
    }

    $randomPart = bin2hex(random_bytes(6));
    $fileName = sprintf('speaking_s%d_q%d_%s.%s', $submissionId, $questionId, $randomPart, $ext);
    $destPath = $targetDir . '/' . $fileName;

    if (!move_uploaded_file($tmpName, $destPath)) {
        return ['ok' => false, 'error' => 'Không thể lưu file ghi âm lên máy chủ.'];
    }

    return [
        'ok' => true,
        'path' => 'uploads/speaking/' . $fileName,
    ];
}
