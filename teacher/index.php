<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('teacher');

/**
 * Chạy 1 câu COUNT không có dữ liệu người dùng và trả về con số.
 */
function count_value(mysqli $conn, string $sql): int{
    $row = mysqli_fetch_assoc(mysqli_query($conn, $sql));

    return (int) $row['n'];
}

// ===== 3 chỉ số thống kê =====
$totalStudents = count_value($conn, 'SELECT COUNT(DISTINCT user_id) AS n FROM registrations');

$totalSubmitted = count_value($conn, "SELECT COUNT(*) AS n FROM submissions WHERE status = 'submitted'");

// Mỗi bài đã nộp có 2 phần cần chấm (Viết, Nói); trừ đi số phần đã có điểm
$totalGraded = count_value($conn, "SELECT COUNT(*) AS n
                                   FROM grades g
                                   JOIN submissions sub ON sub.id = g.submission_id
                                   WHERE sub.status = 'submitted'");
$totalPending = $totalSubmitted * 2 - $totalGraded;

// ===== Bộ lọc theo ca thi (GET) =====
$sessionList = mysqli_fetch_all(
    mysqli_query($conn, 'SELECT id, session_name FROM exam_sessions ORDER BY start_time DESC'),
    MYSQLI_ASSOC
);
$sessionIds = array_map('intval', array_column($sessionList, 'id'));

$sessionFilter = (int) get_str('session_id');
if (!in_array($sessionFilter, $sessionIds, true)) {
    $sessionFilter = 0;   // 0 = tất cả ca
}

// ===== Danh sách bài thi: mọi thí sinh đã xếp ca, kể cả chưa làm bài =====
$sql = "SELECT r.exam_code, u.full_name, s.session_name,
               sub.status, sub.listening_score, sub.reading_score,
               gw.total_score AS writing_score, gs.total_score AS speaking_score
        FROM registrations r
        JOIN users u            ON u.id = r.user_id
        JOIN exam_sessions s    ON s.id = r.session_id
        LEFT JOIN submissions sub ON sub.registration_id = r.id
        LEFT JOIN grades gw     ON gw.submission_id = sub.id AND gw.skill = 'writing'
        LEFT JOIN grades gs     ON gs.submission_id = sub.id AND gs.skill = 'speaking'";
if ($sessionFilter > 0) {
    $sql .= ' WHERE r.session_id = ?';
}
$sql .= ' ORDER BY s.start_time DESC, r.exam_code';

$stmt = mysqli_prepare($conn, $sql);
if ($sessionFilter > 0) {
    mysqli_stmt_bind_param($stmt, 'i', $sessionFilter);
}
mysqli_stmt_execute($stmt);
$rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

/**
 * Chữ hiển thị trạng thái làm bài.
 */
function work_status(?string $status): string{
    return match ($status) {
        'submitted'   => 'Đã nộp',
        'in_progress' => 'Đang làm',
        default       => 'Chưa làm',
    };
}

/**
 * Chữ hiển thị điểm: chưa có thì hiện dấu gạch hoặc "Chờ chấm".
 */
function show_score(?string $score, bool $submitted, bool $needGrading): string{
    if ($score !== null) {
        return (string) (float) $score;   // 7.50 -> "7.5"
    }
    if ($submitted && $needGrading) {
        return 'Chờ chấm';
    }
    return '—';
}

$pageTitle = 'Tổng quan';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Tổng quan</h2>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px;">
        <div style="padding:18px; border-radius:10px; background:var(--primary-light);">
            <div style="font-size:2rem; font-weight:700;"><?= e($totalStudents) ?></div>
            <div>Thí sinh đã xếp ca</div>
        </div>
        <div style="padding:18px; border-radius:10px; background:var(--success-bg);">
            <div style="font-size:2rem; font-weight:700;"><?= e($totalSubmitted) ?></div>
            <div>Bài đã nộp</div>
        </div>
        <div style="padding:18px; border-radius:10px; background:#fef3c7;">
            <div style="font-size:2rem; font-weight:700;"><?= e($totalPending) ?></div>
            <div>Phần Viết/Nói chờ chấm</div>
        </div>
    </div>
    <?php if ($totalPending > 0): ?>
        <p style="margin-top:14px;"><a href="<?= e(app_url('teacher/grading.php?pending=1')) ?>">→ Đi chấm các bài đang chờ</a></p>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Danh sách bài thi</h2>

    <form method="GET" action="">
        <select name="session_id">
            <option value="0">-- Tất cả ca thi --</option>
            <?php foreach ($sessionList as $sl): ?>
                <option value="<?= e($sl['id']) ?>" <?= (int) $sl['id'] === $sessionFilter ? 'selected' : '' ?>>
                    <?= e($sl['session_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Lọc</button>
        <a href="<?= e(app_url('teacher/index.php')) ?>">Xóa lọc</a>
    </form>

    <?php if ($rows === []): ?>
        <p>Chưa có thí sinh nào trong ca thi này.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Mã dự thi</th><th>Họ tên</th><th>Ca thi</th><th>Trạng thái</th>
                    <th>Nghe</th><th>Đọc</th><th>Viết</th><th>Nói</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php $submitted = $row['status'] === 'submitted'; ?>
                    <tr>
                        <td><?= e($row['exam_code']) ?></td>
                        <td><?= e($row['full_name']) ?></td>
                        <td class="col-text"><?= e($row['session_name']) ?></td>
                        <td><?= e(work_status($row['status'])) ?></td>
                        <td><?= e(show_score($row['listening_score'], $submitted, false)) ?></td>
                        <td><?= e(show_score($row['reading_score'], $submitted, false)) ?></td>
                        <td><?= e(show_score($row['writing_score'], $submitted, true)) ?></td>
                        <td><?= e(show_score($row['speaking_score'], $submitted, true)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
