<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$isLoggedIn = is_logged_in();
$role = current_role();
$userId = (int) ($_SESSION['user_id'] ?? 0);

$roleNames = [
    'admin' => 'Quản trị viên',
    'teacher' => 'Giảng viên',
    'student' => 'Thí sinh',
];

// Dữ liệu hiển thị tùy theo phân quyền (1 trang chủ thống nhất)
$publicExams = [];
$studentRegistrations = [];
$studentInfo = null;
$teacherStats = ['total_registrations' => 0, 'total_submitted' => 0, 'pending_grading' => 0];
$teacherSessions = [];
$teacherSelectedSessionId = 0;
$teacherSubmissions = [];
$adminStats = ['total' => 0, 'students' => 0, 'teachers' => 0, 'locked' => 0];
$adminRecentUsers = [];

if (!$isLoggedIn) {
    // Luồng 1.1: Khách thăm chỉ xem thông tin công khai (bảng exams)
    try {
        $res = mysqli_query(
            $conn,
            'SELECT id, title, description, duration_minutes FROM exams ORDER BY created_at DESC LIMIT 6'
        );
        if ($res) {
            $publicExams = mysqli_fetch_all($res, MYSQLI_ASSOC);
        }
    } catch (mysqli_sql_exception $e) {
        $publicExams = [];
    }
} elseif ($role === 'student') {
    // Luồng 4.1: Thí sinh xem lịch thi và mã dự thi của chính mình
    $stmtUser = mysqli_prepare($conn, 'SELECT full_name, student_code, email FROM users WHERE id = ?');
    mysqli_stmt_bind_param($stmtUser, 'i', $userId);
    mysqli_stmt_execute($stmtUser);
    $studentInfo = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtUser));

    $sqlStudent = "SELECT r.id AS registration_id,
                          r.exam_code,
                          es.id AS session_id,
                          es.session_name,
                          es.room_name,
                          es.start_time,
                          es.end_time,
                          e.title AS exam_title,
                          e.duration_minutes,
                          s.id AS submission_id,
                          s.status AS submission_status,
                          s.started_at,
                          s.submitted_at,
                          s.listening_score,
                          s.reading_score,
                          (SELECT COUNT(*) FROM grades g WHERE g.submission_id = s.id) AS graded_count
                   FROM registrations r
                   JOIN exam_sessions es ON es.id = r.session_id
                   JOIN exams e ON e.id = es.exam_id
                   LEFT JOIN submissions s ON s.registration_id = r.id
                   WHERE r.user_id = ?
                   ORDER BY es.start_time DESC, r.id DESC";
    $stmtStudent = mysqli_prepare($conn, $sqlStudent);
    mysqli_stmt_bind_param($stmtStudent, 'i', $userId);
    mysqli_stmt_execute($stmtStudent);
    $studentRegistrations = mysqli_fetch_all(mysqli_stmt_get_result($stmtStudent), MYSQLI_ASSOC);
} elseif ($role === 'teacher') {
    // Luồng 5.1: Giảng viên xem tổng quan 3 chỉ số và danh sách bài thi theo ca
    $row1 = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS cnt FROM registrations'));
    $row2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM submissions WHERE status = 'submitted'"));
    $row3 = mysqli_fetch_assoc(mysqli_query(
        $conn,
        "SELECT COUNT(*) AS cnt
         FROM submissions s
         WHERE s.status = 'submitted'
           AND (SELECT COUNT(*) FROM grades g WHERE g.submission_id = s.id AND g.skill IN ('writing','speaking')) < 2"
    ));

    $teacherStats = [
        'total_registrations' => (int) ($row1['cnt'] ?? 0),
        'total_submitted' => (int) ($row2['cnt'] ?? 0),
        'pending_grading' => (int) ($row3['cnt'] ?? 0),
    ];

    $resSessions = mysqli_query($conn, 'SELECT id, session_name, room_name FROM exam_sessions ORDER BY start_time DESC');
    if ($resSessions) {
        $teacherSessions = mysqli_fetch_all($resSessions, MYSQLI_ASSOC);
    }

    $teacherSelectedSessionId = isset($_GET['session_id']) ? (int) $_GET['session_id'] : 0;

    $sqlList = "SELECT r.exam_code,
                       u.full_name AS student_name,
                       u.student_code,
                       es.session_name,
                       s.id AS submission_id,
                       s.status AS submission_status,
                       s.listening_score,
                       s.reading_score,
                       gw.total_score AS writing_score,
                       gs.total_score AS speaking_score
                FROM registrations r
                JOIN users u ON u.id = r.user_id
                JOIN exam_sessions es ON es.id = r.session_id
                LEFT JOIN submissions s ON s.registration_id = r.id
                LEFT JOIN grades gw ON gw.submission_id = s.id AND gw.skill = 'writing'
                LEFT JOIN grades gs ON gs.submission_id = s.id AND gs.skill = 'speaking'";
    if ($teacherSelectedSessionId > 0) {
        $sqlList .= ' WHERE es.id = ? ORDER BY r.exam_code ASC LIMIT 30';
        $stmtList = mysqli_prepare($conn, $sqlList);
        mysqli_stmt_bind_param($stmtList, 'i', $teacherSelectedSessionId);
        mysqli_stmt_execute($stmtList);
        $teacherSubmissions = mysqli_fetch_all(mysqli_stmt_get_result($stmtList), MYSQLI_ASSOC);
    } else {
        $sqlList .= ' ORDER BY es.start_time DESC, r.exam_code ASC LIMIT 30';
        $resList = mysqli_query($conn, $sqlList);
        if ($resList) {
            $teacherSubmissions = mysqli_fetch_all($resList, MYSQLI_ASSOC);
        }
    }
} elseif ($role === 'admin') {
    // Tổng quan tài khoản cho Admin
    $rowAdmin = mysqli_fetch_assoc(mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total,
                SUM(role = 'student') AS students,
                SUM(role = 'teacher') AS teachers,
                SUM(is_active = 0) AS locked
         FROM users"
    ));
    $adminStats = [
        'total' => (int) ($rowAdmin['total'] ?? 0),
        'students' => (int) ($rowAdmin['students'] ?? 0),
        'teachers' => (int) ($rowAdmin['teachers'] ?? 0),
        'locked' => (int) ($rowAdmin['locked'] ?? 0),
    ];

    $resUsers = mysqli_query(
        $conn,
        'SELECT id, username, full_name, email, student_code, role, is_active, created_at
         FROM users
         ORDER BY created_at DESC, id DESC
         LIMIT 10'
    );
    if ($resUsers) {
        $adminRecentUsers = mysqli_fetch_all($resUsers, MYSQLI_ASSOC);
    }
}

$pageTitle = 'Trang chủ';
require __DIR__ . '/includes/header.php';
?>

<?php if (!$isLoggedIn): ?>
    <!-- ==================== TRANG CHỦ DÀNH CHO KHÁCH ==================== -->
    <section class="hero">
        <h1>Hệ thống Thi thử Tiếng Anh Trực tuyến (4 Kỹ năng)</h1>
        <p>
            Website mô phỏng kỳ thi tiếng Anh trực tuyến gồm đủ 4 kỹ năng:
            <strong>Nghe (Listening), Đọc (Reading), Viết (Writing) và Nói (Speaking)</strong>.
            Đăng ký tài khoản thí sinh để xem lịch thi, làm bài trực tuyến và nhận kết quả chấm điểm.
        </p>
        <div class="actions-row">
            <a href="<?= e(app_url('register.php')) ?>" class="btn">Đăng ký tài khoản Thí sinh</a>
            <a href="<?= e(app_url('login.php')) ?>" class="btn btn-outline">Đăng nhập</a>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Cấu trúc bài thi 4 kỹ năng</h2>
        <div class="grid-2">
            <div class="card">
                <h3>1. Nghe (Listening)</h3>
                <p>Nghe đoạn hội thoại/bài nói trực tiếp trên trình duyệt (giới hạn 2 lượt phát) và chọn đáp án trắc nghiệm.</p>
                <p class="meta">Chấm điểm tự động ngay khi nộp bài.</p>
            </div>
            <div class="card">
                <h3>2. Đọc (Reading)</h3>
                <p>Đọc đoạn văn tiếng Anh và trả lời câu hỏi trắc nghiệm hiểu nội dung.</p>
                <p class="meta">Chấm điểm tự động ngay khi nộp bài.</p>
            </div>
            <div class="card">
                <h3>3. Viết (Writing)</h3>
                <p>Nhập bài viết trực tiếp, tự động đếm số từ theo thời gian thực và cho phép lưu nháp trước khi nộp.</p>
                <p class="meta">Giảng viên chấm theo 4 tiêu chí (thang 10).</p>
            </div>
            <div class="card">
                <h3>4. Nói (Speaking)</h3>
                <p>Ghi âm trực tiếp bằng micro trên trình duyệt, nghe lại bản ghi hoặc tải lên file audio dự phòng.</p>
                <p class="meta">Giảng viên chấm theo 4 tiêu chí (thang 10).</p>
            </div>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Các đề thi công khai</h2>
        <?php if ($publicExams === []): ?>
            <div class="notice">
                Hiện chưa có đề thi công khai nào. Vui lòng đăng nhập để xem lịch thi được phân công.
            </div>
        <?php else: ?>
            <div class="grid-2">
                <?php foreach ($publicExams as $exam): ?>
                    <div class="card">
                        <h3><?= e($exam['title']) ?></h3>
                        <p><?= e($exam['description'] ?: 'Đề thi thử tiếng Anh tổng hợp 4 kỹ năng Nghe, Đọc, Viết, Nói.') ?></p>
                        <p class="meta">Thời lượng làm bài: <strong><?= (int) $exam['duration_minutes'] ?> phút</strong></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="section">
        <h2 class="section-title">Hướng dẫn tham gia dự thi</h2>
        <ol class="steps-list">
            <li>Đăng ký tài khoản Thí sinh và đăng nhập vào hệ thống.</li>
            <li>Xem lịch thi, phòng thi và mã dự thi (SBD) ngay trên Trang chủ.</li>
            <li>Bấm <strong>Vào phòng thi</strong> trong khung giờ mở ca để làm bài 4 kỹ năng.</li>
            <li>Nộp bài để xem ngay điểm Nghe – Đọc và theo dõi điểm chấm Viết – Nói cùng nhận xét của giảng viên.</li>
        </ol>
    </section>

<?php elseif ($role === 'student'): ?>
    <!-- ==================== TRANG CHỦ DÀNH CHO THÍ SINH ==================== -->
    <section class="hero">
        <h1>Xin chào, <?= e($_SESSION['full_name']) ?></h1>
        <p>
            Vai trò: <strong><?= e($roleNames[$role]) ?></strong>
            <?php if (!empty($studentInfo['student_code'])): ?>
                | Mã sinh viên: <strong><?= e($studentInfo['student_code']) ?></strong>
            <?php endif; ?>
        </p>
        <p style="margin-bottom: 0;">
            Theo dõi lịch thi và mã dự thi bên dưới. Bạn chỉ có thể vào phòng thi khi ca thi đang mở và chưa nộp bài.
        </p>
    </section>

    <section class="section">
        <h2 class="section-title">Lịch thi và mã dự thi của tôi</h2>
        <?php if ($studentRegistrations === []): ?>
            <div class="notice">
                Bạn chưa được xếp vào ca thi nào. Vui lòng liên hệ giảng viên để được gán vào ca thi.
            </div>
        <?php else: ?>
            <?php $nowTs = time(); ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã dự thi</th>
                            <th>Ca thi &amp; Đề thi</th>
                            <th>Phòng thi</th>
                            <th>Thời gian mở – đóng</th>
                            <th>Thời lượng</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($studentRegistrations as $reg): ?>
                            <?php
                            $startTs = strtotime((string) $reg['start_time']);
                            $endTs = strtotime((string) $reg['end_time']);
                            $subId = $reg['submission_id'] !== null ? (int) $reg['submission_id'] : 0;
                            $subStatus = (string) ($reg['submission_status'] ?? '');

                            if ($subStatus === 'submitted') {
                                $statusLabel = 'Đã nộp bài';
                                $badgeClass = 'badge-submitted';
                                $canEnter = false;
                            } elseif ($nowTs < $startTs) {
                                $statusLabel = 'Chưa mở';
                                $badgeClass = 'badge-upcoming';
                                $canEnter = false;
                            } elseif ($nowTs > $endTs) {
                                $statusLabel = $subStatus === 'in_progress' ? 'Hết giờ làm bài' : 'Đã đóng';
                                $badgeClass = 'badge-closed';
                                $canEnter = ($subStatus === 'in_progress');
                            } else {
                                $statusLabel = $subStatus === 'in_progress' ? 'Đang làm bài' : 'Đang mở';
                                $badgeClass = $subStatus === 'in_progress' ? 'badge-progress' : 'badge-open';
                                $canEnter = true;
                            }
                            ?>
                            <tr>
                                <td><strong><?= e($reg['exam_code']) ?></strong></td>
                                <td>
                                    <strong><?= e($reg['session_name']) ?></strong><br>
                                    <span class="meta"><?= e($reg['exam_title']) ?></span>
                                </td>
                                <td><?= e($reg['room_name']) ?></td>
                                <td>
                                    <?= e(format_datetime_vn($reg['start_time'])) ?><br>
                                    đến <?= e(format_datetime_vn($reg['end_time'])) ?>
                                </td>
                                <td><?= (int) $reg['duration_minutes'] ?> phút</td>
                                <td>
                                    <span class="badge <?= e($badgeClass) ?>"><?= e($statusLabel) ?></span>
                                    <?php if ($subStatus === 'submitted'): ?>
                                        <div class="meta">
                                            Nghe: <?= e($reg['listening_score'] ?? '-') ?> | Đọc: <?= e($reg['reading_score'] ?? '-') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($subStatus === 'submitted' && $subId > 0): ?>
                                        <a href="<?= e(app_url('student/result.php?submission_id=' . $subId)) ?>" class="btn btn-sm btn-outline">
                                            Xem kết quả
                                        </a>
                                    <?php elseif ($canEnter): ?>
                                        <a href="<?= e(app_url('student/exam_room.php?session_id=' . (int) $reg['session_id'])) ?>" class="btn btn-sm btn-success">
                                            <?= $subStatus === 'in_progress' ? 'Tiếp tục thi' : 'Vào phòng thi' ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="meta">Không khả dụng</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="section">
        <h2 class="section-title">Lưu ý trước khi vào phòng thi</h2>
        <ol class="steps-list">
            <li>Bài thi gồm 4 kỹ năng: <strong>Nghe, Đọc, Viết, Nói</strong>. Nhớ bấm nút <strong>Lưu</strong> ở từng kỹ năng sau khi làm.</li>
            <li>Phần Nghe giới hạn tối đa <strong>2 lượt nghe</strong> cho mỗi file audio.</li>
            <li>Phần Viết có đếm số từ tự động; Phần Nói hỗ trợ ghi âm trực tiếp bằng micro hoặc tải file audio dự phòng (tối đa 20MB).</li>
            <li>Khi đồng hồ đếm ngược về 0, hệ thống sẽ tự động nộp bài và chốt điểm Nghe – Đọc.</li>
        </ol>
    </section>

<?php elseif ($role === 'teacher'): ?>
    <!-- ==================== TRANG CHỦ DÀNH CHO GIẢNG VIÊN ==================== -->
    <section class="hero">
        <h1>Xin chào, <?= e($_SESSION['full_name']) ?></h1>
        <p>Vai trò: <strong><?= e($roleNames[$role]) ?></strong> – Quản lý ngân hàng câu hỏi, đề thi, ca thi và chấm bài Viết / Nói.</p>
        <div class="actions-row">
            <?php foreach (role_menu('teacher') as $label => $path): ?>
                <a href="<?= e(app_url($path)) ?>" class="btn btn-sm btn-outline"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Tổng quan kỳ thi</h2>
        <div class="grid-3">
            <div class="stat-card">
                <p class="stat-label">Thí sinh đã xếp ca</p>
                <p class="stat-value"><?= $teacherStats['total_registrations'] ?></p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Bài thi đã nộp</p>
                <p class="stat-value"><?= $teacherStats['total_submitted'] ?></p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Bài đang chờ chấm Viết/Nói</p>
                <p class="stat-value"><?= $teacherStats['pending_grading'] ?></p>
            </div>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Danh sách bài thi theo ca</h2>
        <form method="GET" action="<?= e(app_url('index.php')) ?>" class="filter-bar">
            <label>
                Lọc theo ca thi
                <select name="session_id">
                    <option value="0">-- Tất cả ca thi --</option>
                    <?php foreach ($teacherSessions as $sess): ?>
                        <option value="<?= (int) $sess['id'] ?>" <?= $teacherSelectedSessionId === (int) $sess['id'] ? 'selected' : '' ?>>
                            <?= e($sess['session_name'] . ' (' . $sess['room_name'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-sm">Lọc</button>
        </form>

        <?php if ($teacherSubmissions === []): ?>
            <div class="notice">Chưa có thí sinh nào trong ca thi này.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã dự thi</th>
                            <th>Thí sinh</th>
                            <th>Ca thi</th>
                            <th>Trạng thái</th>
                            <th>Nghe / Đọc</th>
                            <th>Viết / Nói</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teacherSubmissions as $row): ?>
                            <?php
                            $st = (string) ($row['submission_status'] ?? '');
                            if ($st === 'submitted') {
                                $stLabel = 'Đã nộp';
                                $stClass = 'badge-submitted';
                            } elseif ($st === 'in_progress') {
                                $stLabel = 'Đang làm';
                                $stClass = 'badge-progress';
                            } else {
                                $stLabel = 'Chưa vào thi';
                                $stClass = 'badge-closed';
                            }
                            ?>
                            <tr>
                                <td><strong><?= e($row['exam_code']) ?></strong></td>
                                <td>
                                    <?= e($row['student_name']) ?>
                                    <?php if (!empty($row['student_code'])): ?>
                                        <br><span class="meta">MSV: <?= e($row['student_code']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($row['session_name']) ?></td>
                                <td><span class="badge <?= e($stClass) ?>"><?= e($stLabel) ?></span></td>
                                <td>
                                    <?php if ($st === 'submitted'): ?>
                                        Nghe: <strong><?= e($row['listening_score'] ?? '0') ?></strong> |
                                        Đọc: <strong><?= e($row['reading_score'] ?? '0') ?></strong>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($st === 'submitted'): ?>
                                        Viết: <?= $row['writing_score'] !== null ? '<strong>' . e($row['writing_score']) . '</strong>' : 'Chờ chấm' ?> |
                                        Nói: <?= $row['speaking_score'] !== null ? '<strong>' . e($row['speaking_score']) . '</strong>' : 'Chờ chấm' ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($role === 'admin'): ?>
    <!-- ==================== TRANG CHỦ DÀNH CHO ADMIN ==================== -->
    <section class="hero">
        <h1>Xin chào, <?= e($_SESSION['full_name']) ?></h1>
        <p>Vai trò: <strong><?= e($roleNames[$role]) ?></strong> – Quản lý tài khoản Thí sinh và Giảng viên trong hệ thống.</p>
        <div class="actions-row">
            <a href="<?= e(app_url('admin/users.php')) ?>" class="btn btn-sm">Quản lý tài khoản</a>
            <a href="<?= e(app_url('admin/user_form.php')) ?>" class="btn btn-sm btn-outline">Thêm tài khoản mới</a>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Thống kê tài khoản</h2>
        <div class="grid-4">
            <div class="stat-card">
                <p class="stat-label">Tổng tài khoản</p>
                <p class="stat-value"><?= $adminStats['total'] ?></p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Thí sinh</p>
                <p class="stat-value"><?= $adminStats['students'] ?></p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Giảng viên</p>
                <p class="stat-value"><?= $adminStats['teachers'] ?></p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Đang bị khóa</p>
                <p class="stat-value"><?= $adminStats['locked'] ?></p>
            </div>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Tài khoản gần đây</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tên đăng nhập</th>
                        <th>Họ và tên</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($adminRecentUsers as $u): ?>
                        <tr>
                            <td><strong><?= e($u['username']) ?></strong></td>
                            <td><?= e($u['full_name']) ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e($roleNames[$u['role']] ?? $u['role']) ?></td>
                            <td>
                                <?php if ((int) $u['is_active'] === 1): ?>
                                    <span class="badge badge-open">Hoạt động</span>
                                <?php else: ?>
                                    <span class="badge badge-locked">Đã khóa</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
