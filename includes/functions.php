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

function get_str(string $key): string
{
    $value = $_GET[$key] ?? '';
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

// Đếm số từ trong bài viết
function dem_so_tu(string $text): int
{
    $text = trim($text);
    if ($text === '') {
        return 0;
    }
    $words = preg_split('/\s+/', $text);
    return $words ? count($words) : 0;
}

function dao_dap_an(array $dsDapAn, int $submissionId, int $questionId): array
{
    $tam = [];
    foreach ($dsDapAn as $opt) {
        $khoa = md5($submissionId . '-' . $questionId . '-' . $opt['id']);
        $tam[$khoa] = $opt;
    }
    ksort($tam);

    $nhan = ['A', 'B', 'C', 'D', 'E', 'F'];
    $ketQua = [];
    $i = 0;
    foreach ($tam as $opt) {
        $opt['display_label'] = $nhan[$i] ?? $opt['option_label'];
        $ketQua[] = $opt;
        $i++;
    }

    return $ketQua;
}

// Nộp bài và tự động chấm điểm Nghe, Đọc
function cham_trac_nghiem(mysqli $conn, int $submissionId): void
{
    // Lấy exam_id của bài làm này
    $sql = 'SELECT es.exam_id
            FROM submissions s
            JOIN registrations r ON r.id = s.registration_id
            JOIN exam_sessions es ON es.id = r.session_id
            WHERE s.id = ?';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $submissionId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($row === null) {
        return;
    }
    $examId = (int) $row['exam_id'];

    // Tính tổng điểm câu trả lời đúng theo từng kỹ năng
    $listeningScore = 0.0;
    $readingScore = 0.0;

    $sqlScore = "SELECT q.skill, SUM(eq.points) AS diem
                 FROM submission_answers sa
                 JOIN exam_questions eq ON eq.question_id = sa.question_id AND eq.exam_id = ?
                 JOIN questions q ON q.id = sa.question_id
                 JOIN question_options qo ON qo.id = sa.option_id
                 WHERE sa.submission_id = ? AND qo.is_correct = 1
                 GROUP BY q.skill";
    $stmtScore = mysqli_prepare($conn, $sqlScore);
    mysqli_stmt_bind_param($stmtScore, 'ii', $examId, $submissionId);
    mysqli_stmt_execute($stmtScore);
    $res = mysqli_stmt_get_result($stmtScore);

    while ($r = mysqli_fetch_assoc($res)) {
        if ($r['skill'] === 'listening') {
            $listeningScore = (float) $r['diem'];
        } elseif ($r['skill'] === 'reading') {
            $readingScore = (float) $r['diem'];
        }
    }

    // Quy về thang 10: điểm câu đúng / tổng điểm các câu của kỹ năng đó trong đề x 10
    // (đề tự động có 35 câu Nghe, 40 câu Đọc, mỗi câu 1 điểm)
    $sqlTotal = "SELECT q.skill, SUM(eq.points) AS tong
                 FROM exam_questions eq
                 JOIN questions q ON q.id = eq.question_id
                 WHERE eq.exam_id = ? AND q.skill IN ('listening', 'reading')
                 GROUP BY q.skill";
    $stmtTotal = mysqli_prepare($conn, $sqlTotal);
    mysqli_stmt_bind_param($stmtTotal, 'i', $examId);
    mysqli_stmt_execute($stmtTotal);
    $resTotal = mysqli_stmt_get_result($stmtTotal);
    while ($t = mysqli_fetch_assoc($resTotal)) {
        $tong = (float) $t['tong'];
        if ($tong <= 0) {
            continue;
        }
        if ($t['skill'] === 'listening') {
            $listeningScore = round($listeningScore / $tong * 10, 2);
        } else {
            $readingScore = round($readingScore / $tong * 10, 2);
        }
    }

    // Cập nhật điểm và trạng thái đã nộp
    $sqlUpdate = "UPDATE submissions
                  SET status = 'submitted',
                      submitted_at = NOW(),
                      listening_score = ?,
                      reading_score = ?
                  WHERE id = ?";
    $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
    mysqli_stmt_bind_param($stmtUpdate, 'ddi', $listeningScore, $readingScore, $submissionId);
    mysqli_stmt_execute($stmtUpdate);
}

// Kiểm tra và lưu file ghi âm phần Nói
function luu_file_noi(array $file, int $submissionId, int $questionId): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'loi' => 'Bạn chưa ghi âm hoặc chọn file audio.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'loi' => 'Upload file thất bại, vui lòng thử lại.'];
    }

    if ($file['size'] > 20 * 1024 * 1024) {
        return ['ok' => false, 'loi' => 'File ghi âm không được vượt quá 20MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $choPhep = ['webm', 'mp3', 'wav', 'ogg', 'm4a'];
    if (!in_array($ext, $choPhep, true)) {
        return ['ok' => false, 'loi' => 'Chỉ cho phép file .webm, .mp3, .wav, .ogg hoặc .m4a.'];
    }

    $thuMuc = __DIR__ . '/../uploads/speaking';
    if (!is_dir($thuMuc)) {
        mkdir($thuMuc, 0775, true);
    }

    $tenFile = 'noi_' . $submissionId . '_' . $questionId . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
    $duongDanMoi = $thuMuc . '/' . $tenFile;

    if (!move_uploaded_file($file['tmp_name'], $duongDanMoi)) {
        return ['ok' => false, 'loi' => 'Không lưu được file lên máy chủ.'];
    }

    return ['ok' => true, 'path' => 'uploads/speaking/' . $tenFile];
}

/**
 * Nhận 1 file upload, kiểm tra rồi lưu vào uploads/<thư mục>/ với tên ngẫu nhiên.
 * Trả về ['path' => đường dẫn tương đối hoặc null, 'error' => thông báo lỗi hoặc ''].
 */
function upload_file(string $field, string $folder, array $allowedExt, int $maxBytes): array
{
    $file = $_FILES[$field] ?? null;

    // Không chọn file: không phải lỗi
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => ''];
    }

    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['path' => null, 'error' => 'Tải file lên thất bại.'];
    }

    if ($file['size'] > $maxBytes) {
        return ['path' => null, 'error' => 'File vượt quá dung lượng cho phép.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['path' => null, 'error' => 'Định dạng file không được phép.'];
    }

    $newName  = bin2hex(random_bytes(8)) . '.' . $ext;
    $relative = 'uploads/' . $folder . '/' . $newName;

    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../' . $relative)) {
        return ['path' => null, 'error' => 'Không lưu được file lên máy chủ.'];
    }

    return ['path' => $relative, 'error' => ''];
}
