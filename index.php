<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Trang chủ';
require __DIR__ . '/includes/header.php';
?>

<?php if (!is_logged_in()): ?>
    <?php
    // Khách thăm: chỉ lấy thông tin công khai của các đề thi
    $dsDeThi = [];
    $res = mysqli_query($conn, 'SELECT id, title, description, duration_minutes FROM exams ORDER BY created_at DESC LIMIT 6');
    if ($res) {
        $dsDeThi = mysqli_fetch_all($res, MYSQLI_ASSOC);
    }
    ?>

    <div class="card">
        <h1>Website Thi thử Tiếng Anh Trực tuyến (4 Kỹ năng)</h1>
        <p>Hệ thống mô phỏng kỳ thi tiếng Anh online gồm 4 kỹ năng: <strong>Nghe, Đọc, Viết và Nói</strong>.</p>
        <div class="hang">
            <a class="btn" href="<?= e(app_url('register.php')) ?>">Đăng ký tài khoản Thí sinh</a>
            <a class="btn btn-phu" href="<?= e(app_url('login.php')) ?>">Đăng nhập</a>
        </div>
    </div>

    <div class="card">
        <h2>Cấu trúc bài thi 4 kỹ năng</h2>
        <ul>
            <li><strong>1. Nghe (Listening):</strong> Nghe file audio (tối đa 2 lượt nghe) và chọn đáp án trắc nghiệm, chấm tự động.</li>
            <li><strong>2. Đọc (Reading):</strong> Đọc đoạn văn và trả lời câu hỏi trắc nghiệm, chấm tự động.</li>
            <li><strong>3. Viết (Writing):</strong> Nhập bài luận có đếm số từ và lưu nháp, giảng viên chấm theo 4 tiêu chí.</li>
            <li><strong>4. Nói (Speaking):</strong> Ghi âm trực tiếp bằng micro hoặc tải file audio, giảng viên chấm theo 4 tiêu chí.</li>
        </ul>
    </div>

    <div class="card">
        <h2>Danh sách đề thi công khai</h2>
        <?php if (empty($dsDeThi)): ?>
            <p>Hiện chưa có đề thi công khai nào.</p>
        <?php else: ?>
            <table class="bang">
                <thead>
                    <tr>
                        <th>Tên đề thi</th>
                        <th>Mô tả</th>
                        <th>Thời lượng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dsDeThi as $de): ?>
                        <tr>
                            <td><strong><?= e($de['title']) ?></strong></td>
                            <td><?= e($de['description'] ?: 'Đề thi thử 4 kỹ năng') ?></td>
                            <td><?= (int) $de['duration_minutes'] ?> phút</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

<?php elseif ($_SESSION['role'] === 'student'): ?>
    <?php
    // Thí sinh: lấy danh sách ca thi mình được gán
    $userId = (int) $_SESSION['user_id'];
    $sql = "SELECT r.exam_code,
                   es.id AS session_id,
                   es.session_name,
                   es.room_name,
                   es.start_time,
                   es.end_time,
                   e.title AS exam_title,
                   e.duration_minutes,
                   s.id AS submission_id,
                   s.status AS submission_status,
                   s.listening_score,
                   s.reading_score
            FROM registrations r
            JOIN exam_sessions es ON es.id = r.session_id
            JOIN exams e ON e.id = es.exam_id
            LEFT JOIN submissions s ON s.registration_id = r.id
            WHERE r.user_id = ?
            ORDER BY es.start_time DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $dsCaThi = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    $bayGio = time();
    ?>

    <div class="card">
        <h2>Xin chào thí sinh <?= e($_SESSION['full_name']) ?></h2>
        <p>Xem lịch thi và mã dự thi của bạn bên dưới. Chỉ vào thi khi ca đang mở.</p>
    </div>

    <div class="card">
        <h3>Lịch thi của tôi</h3>
        <?php if (empty($dsCaThi)): ?>
            <p>Bạn chưa được xếp vào ca thi nào.</p>
        <?php else: ?>
            <table class="bang">
                <thead>
                    <tr>
                        <th>Mã dự thi</th>
                        <th>Ca thi / Đề thi</th>
                        <th>Phòng</th>
                        <th>Thời gian</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dsCaThi as $ca): ?>
                        <?php
                        $mo = strtotime($ca['start_time']);
                        $dong = strtotime($ca['end_time']);
                        $subId = (int) ($ca['submission_id'] ?? 0);
                        $subStatus = (string) ($ca['submission_status'] ?? '');

                        if ($subStatus === 'submitted') {
                            $trangThai = 'Đã nộp bài';
                        } elseif ($bayGio < $mo) {
                            $trangThai = 'Chưa mở';
                        } elseif ($bayGio > $dong) {
                            $trangThai = 'Đã đóng';
                        } elseif ($subStatus === 'in_progress') {
                            $trangThai = 'Đang làm bài';
                        } else {
                            $trangThai = 'Đang mở';
                        }
                        ?>
                        <tr>
                            <td><strong><?= e($ca['exam_code']) ?></strong></td>
                            <td>
                                <strong><?= e($ca['session_name']) ?></strong><br>
                                <span class="ghi-chu"><?= e($ca['exam_title']) ?> (<?= (int) $ca['duration_minutes'] ?> phút)</span>
                            </td>
                            <td><?= e($ca['room_name']) ?></td>
                            <td>
                                <?= date('d/m/Y H:i', $mo) ?><br>
                                đến <?= date('d/m/Y H:i', $dong) ?>
                            </td>
                            <td>
                                <strong><?= e($trangThai) ?></strong>
                                <?php if ($subStatus === 'submitted'): ?>
                                    <br><span class="ghi-chu">Nghe: <?= e($ca['listening_score']) ?> | Đọc: <?= e($ca['reading_score']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($subStatus === 'submitted'): ?>
                                    <a class="btn btn-phu" href="<?= e(app_url('student/result.php?submission_id=' . $subId)) ?>">Xem kết quả</a>
                                <?php elseif ($trangThai === 'Đang mở' || $trangThai === 'Đang làm bài'): ?>
                                    <a class="btn btn-xanh" href="<?= e(app_url('student/exam_room.php?session_id=' . (int) $ca['session_id'])) ?>">
                                        <?= $subStatus === 'in_progress' ? 'Tiếp tục thi' : 'Vào phòng thi' ?>
                                    </a>
                                <?php else: ?>
                                    <span class="ghi-chu">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

<?php elseif ($_SESSION['role'] === 'teacher'): ?>
    <?php
    // Giảng viên: thống kê 3 chỉ số và danh sách bài thi theo ca
    $tongThiSinh = (int) mysqli_fetch_row(mysqli_query($conn, 'SELECT COUNT(*) FROM registrations'))[0];
    $daNop = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM submissions WHERE status = 'submitted'"))[0];
    $choCham = (int) mysqli_fetch_row(mysqli_query(
        $conn,
        "SELECT COUNT(*) FROM submissions s
         WHERE s.status = 'submitted'
         AND (SELECT COUNT(*) FROM grades g WHERE g.submission_id = s.id) < 2"
    ))[0];

    $dsCa = mysqli_fetch_all(mysqli_query($conn, 'SELECT id, session_name, room_name FROM exam_sessions ORDER BY start_time DESC'), MYSQLI_ASSOC);
    $caChon = isset($_GET['session_id']) ? (int) $_GET['session_id'] : 0;

    $sqlBai = "SELECT r.exam_code, u.full_name, es.session_name,
                      s.status, s.listening_score, s.reading_score,
                      gw.total_score AS diem_viet, gs.total_score AS diem_noi
               FROM registrations r
               JOIN users u ON u.id = r.user_id
               JOIN exam_sessions es ON es.id = r.session_id
               LEFT JOIN submissions s ON s.registration_id = r.id
               LEFT JOIN grades gw ON gw.submission_id = s.id AND gw.skill = 'writing'
               LEFT JOIN grades gs ON gs.submission_id = s.id AND gs.skill = 'speaking'";
    if ($caChon > 0) {
        $sqlBai .= ' WHERE es.id = ? ORDER BY r.exam_code ASC';
        $stmtBai = mysqli_prepare($conn, $sqlBai);
        mysqli_stmt_bind_param($stmtBai, 'i', $caChon);
        mysqli_stmt_execute($stmtBai);
        $dsBai = mysqli_fetch_all(mysqli_stmt_get_result($stmtBai), MYSQLI_ASSOC);
    } else {
        $sqlBai .= ' ORDER BY es.start_time DESC, r.exam_code ASC LIMIT 20';
        $dsBai = mysqli_fetch_all(mysqli_query($conn, $sqlBai), MYSQLI_ASSOC);
    }
    ?>

    <div class="card">
        <h2>Xin chào giảng viên <?= e($_SESSION['full_name']) ?></h2>
        <div class="hang">
            <?php foreach (role_menu('teacher') as $ten => $link): ?>
                <a class="btn btn-phu" href="<?= e(app_url($link)) ?>"><?= e($ten) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <h3>Tổng quan kỳ thi</h3>
        <ul>
            <li>Tổng số thí sinh đã xếp ca: <strong><?= $tongThiSinh ?></strong></li>
            <li>Số bài thi đã nộp: <strong><?= $daNop ?></strong></li>
            <li>Số bài đang chờ chấm Viết / Nói: <strong><?= $choCham ?></strong></li>
        </ul>
    </div>

    <div class="card">
        <h3>Danh sách bài thi theo ca</h3>
        <form method="GET" action="<?= e(app_url('index.php')) ?>" class="hang">
            <select name="session_id" style="width: auto;">
                <option value="0">-- Tất cả ca thi --</option>
                <?php foreach ($dsCa as $ca): ?>
                    <option value="<?= (int) $ca['id'] ?>" <?= $caChon === (int) $ca['id'] ? 'selected' : '' ?>>
                        <?= e($ca['session_name']) ?> (<?= e($ca['room_name']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Lọc</button>
        </form>

        <table class="bang">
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
                <?php foreach ($dsBai as $b): ?>
                    <tr>
                        <td><strong><?= e($b['exam_code']) ?></strong></td>
                        <td><?= e($b['full_name']) ?></td>
                        <td><?= e($b['session_name']) ?></td>
                        <td>
                            <?php
                            if ($b['status'] === 'submitted') {
                                echo 'Đã nộp';
                            } elseif ($b['status'] === 'in_progress') {
                                echo 'Đang làm';
                            } else {
                                echo 'Chưa thi';
                            }
                            ?>
                        </td>
                        <td><?= $b['status'] === 'submitted' ? e($b['listening_score']) . ' / ' . e($b['reading_score']) : '-' ?></td>
                        <td>
                            <?php if ($b['status'] === 'submitted'): ?>
                                <?= $b['diem_viet'] !== null ? e($b['diem_viet']) : 'Chờ chấm' ?> /
                                <?= $b['diem_noi'] !== null ? e($b['diem_noi']) : 'Chờ chấm' ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($_SESSION['role'] === 'admin'): ?>
    <?php
    // Admin: thống kê nhanh tài khoản và danh sách tài khoản gần đây
    $tongTk = (int) mysqli_fetch_row(mysqli_query($conn, 'SELECT COUNT(*) FROM users'))[0];
    $soThiSinh = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE role = 'student'"))[0];
    $soGv = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE role = 'teacher'"))[0];
    $biKhoa = (int) mysqli_fetch_row(mysqli_query($conn, 'SELECT COUNT(*) FROM users WHERE is_active = 0'))[0];
    $dsUser = mysqli_fetch_all(mysqli_query($conn, 'SELECT username, full_name, email, role, is_active FROM users ORDER BY id DESC LIMIT 10'), MYSQLI_ASSOC);
    ?>

    <div class="card">
        <h2>Xin chào quản trị viên <?= e($_SESSION['full_name']) ?></h2>
        <div class="hang">
            <a class="btn" href="<?= e(app_url('admin/users.php')) ?>">Quản lý tài khoản</a>
            <a class="btn btn-phu" href="<?= e(app_url('admin/user_form.php')) ?>">Thêm tài khoản mới</a>
        </div>
    </div>

    <div class="card">
        <h3>Thống kê tài khoản</h3>
        <ul>
            <li>Tổng số tài khoản: <strong><?= $tongTk ?></strong></li>
            <li>Thí sinh: <strong><?= $soThiSinh ?></strong></li>
            <li>Giảng viên: <strong><?= $soGv ?></strong></li>
            <li>Tài khoản bị khóa: <strong><?= $biKhoa ?></strong></li>
        </ul>
    </div>

    <div class="card">
        <h3>Danh sách tài khoản gần đây</h3>
        <table class="bang">
            <thead>
                <tr>
                    <th>Tên đăng nhập</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dsUser as $u): ?>
                    <tr>
                        <td><strong><?= e($u['username']) ?></strong></td>
                        <td><?= e($u['full_name']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= e($u['role']) ?></td>
                        <td><?= (int) $u['is_active'] === 1 ? 'Hoạt động' : 'Bị khóa' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
