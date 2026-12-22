<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('teacher');

//Trả về số thứ tự tiếp theo cho mã dự thi (SBD...).
function next_exam_number(mysqli $conn): int{
    $sql    = "SELECT MAX(CAST(SUBSTRING(exam_code, 4) AS UNSIGNED)) AS max_no
               FROM registrations WHERE exam_code LIKE 'SBD%'";
    $result = mysqli_query($conn, $sql);
    $row    = mysqli_fetch_assoc($result);

    return (int) $row['max_no'] + 1;
}

// Gán danh sách thí sinh vào 1 ca thi, mỗi bạn 1 mã dự thi mới.
// Bạn nào đã có trong ca thì bỏ qua. Trả về số thí sinh được thêm mới.
function assign_students(mysqli $conn, int $sessionId, array $userIds): int{
    $added  = 0;
    $number = next_exam_number($conn);

    $sql  = 'INSERT IGNORE INTO registrations (session_id, user_id, exam_code) VALUES (?, ?, ?)';
    $stmt = mysqli_prepare($conn, $sql);

    foreach ($userIds as $userId) {
        $code = 'SBD' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
        mysqli_stmt_bind_param($stmt, 'iis', $sessionId, $userId, $code);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) === 1) {
            $added++;
            $number += 1;
        }
    }

    return $added;
}

// Dữ liệu dùng cho form và để kiểm tra (không có dữ liệu người dùng nên dùng mysqli_query)
$exams = mysqli_fetch_all(
    mysqli_query($conn, 'SELECT id, title FROM exams ORDER BY id DESC'),
    MYSQLI_ASSOC
);
$students = mysqli_fetch_all(
    mysqli_query($conn, "SELECT id, full_name, student_code FROM users
                         WHERE role = 'student' AND is_active = 1 ORDER BY full_name"),
    MYSQLI_ASSOC
);
$sessionList = mysqli_fetch_all(
    mysqli_query($conn, 'SELECT id, session_name FROM exam_sessions ORDER BY id DESC'),
    MYSQLI_ASSOC
);

$examIds    = array_map('intval', array_column($exams, 'id'));
$studentIds = array_map('intval', array_column($students, 'id'));
$sessionIds = array_map('intval', array_column($sessionList, 'id'));

// Giá trị ban đầu của form tạo ca
$form = [
    'exam_id'         => 0,
    'session_name'    => '',
    'room_name'       => '',
    'start_time'      => '',
    'end_time'        => '',
    'shuffle_options' => 1,
];
$selected = [];
$errors   = [];

// Đọc các ô thí sinh được tick, chỉ giữ id thí sinh hợp lệ.
function read_selected_students(array $validIds): array{
    $raw = $_POST['student_ids'] ?? [];
    if (!is_array($raw)) {
        $raw = [];
    }
    $ids = array_unique(array_map('intval', $raw));

    return array_values(array_intersect($ids, $validIds));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = post_str('action');
    $selected = read_selected_students($studentIds);

    if ($action === 'create') {
        // Form 1: tạo ca thi mới 
        $form['exam_id']         = (int) post_str('exam_id');
        $form['session_name']    = post_str('session_name');
        $form['room_name']       = post_str('room_name');
        $form['start_time']      = post_str('start_time');
        $form['end_time']        = post_str('end_time');
        $form['shuffle_options'] = isset($_POST['shuffle_options']) ? 1 : 0;

        if (!in_array($form['exam_id'], $examIds, true)) {
            $errors[] = 'Vui lòng chọn đề thi.';
        }
        if ($form['session_name'] === '') {
            $errors[] = 'Vui lòng nhập tên ca thi.';
        }

        $start = DateTime::createFromFormat('Y-m-d\TH:i', $form['start_time']);
        $end   = DateTime::createFromFormat('Y-m-d\TH:i', $form['end_time']);
        if ($start === false || $end === false) {
            $errors[] = 'Giờ mở và giờ đóng không hợp lệ.';
        } elseif ($end <= $start) {
            $errors[] = 'Giờ đóng phải sau giờ mở.';
        }

        if ($errors === []) {
            $startSql = $start->format('Y-m-d H:i:s');
            $endSql   = $end->format('Y-m-d H:i:s');
            $roomName = $form['room_name'] === '' ? 'Trực tuyến' : $form['room_name'];

            mysqli_begin_transaction($conn);
            try {
                $sql  = 'INSERT INTO exam_sessions (exam_id, session_name, room_name, start_time, end_time, shuffle_options)
                         VALUES (?, ?, ?, ?, ?, ?)';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'issssi', $form['exam_id'], $form['session_name'],
                    $roomName, $startSql, $endSql, $form['shuffle_options']);
                mysqli_stmt_execute($stmt);
                $sessionId = mysqli_insert_id($conn);

                $added = assign_students($conn, $sessionId, $selected);

                mysqli_commit($conn);
                set_flash('success', 'Đã tạo ca thi "' . $form['session_name'] . '" và gán ' . $added . ' thí sinh.');
                redirect('teacher/sessions.php');
            } catch (mysqli_sql_exception $e) {
                mysqli_rollback($conn);
                $errors[] = 'Không lưu được ca thi, vui lòng thử lại.';
            }
        }
    } elseif ($action === 'assign') {
        // Form 2: gán thêm thí sinh vào ca có sẵn
        $sessionId = (int) post_str('session_id');

        if (!in_array($sessionId, $sessionIds, true)) {
            $errors[] = 'Vui lòng chọn ca thi.';
        }
        if ($selected === []) {
            $errors[] = 'Vui lòng chọn ít nhất 1 thí sinh.';
        }

        if ($errors === []) {
            mysqli_begin_transaction($conn);
            try {
                $added   = assign_students($conn, $sessionId, $selected);
                $skipped = count($selected) - $added;

                mysqli_commit($conn);
                set_flash('success', 'Đã gán thêm ' . $added . ' thí sinh'
                    . ($skipped > 0 ? ', bỏ qua ' . $skipped . ' bạn đã có trong ca.' : '.'));
                redirect('teacher/sessions.php');
            } catch (mysqli_sql_exception $e) {
                mysqli_rollback($conn);
                $errors[] = 'Không gán được thí sinh, vui lòng thử lại.';
            }
        }
    } elseif ($action === 'toggle_shuffle') {
        $sessionId = (int) post_str('session_id');
        if (!in_array($sessionId, $sessionIds, true)) {
            $errors[] = 'Ca thi không hợp lệ.';
        } else {
            $sql  = 'UPDATE exam_sessions SET shuffle_options = IF(shuffle_options = 1, 0, 1) WHERE id = ?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'i', $sessionId);
            mysqli_stmt_execute($stmt);

            set_flash('success', 'Đã cập nhật đảo đáp án cho ca thi.');
            redirect('teacher/sessions.php');
        }
    }
}

// Trạng thái của ca thi so với thời điểm hiện tại.
function get_session_status(string $start, string $end): string{
    $now = new DateTime();
    if ($now < new DateTime($start)) {
        return 'Chưa mở';
    }
    if ($now > new DateTime($end)) {
        return 'Đã đóng';
    }
    return 'Đang mở';
}

// Danh sách ca thi kèm tên đề và số thí sinh
$sql = 'SELECT s.id, s.session_name, s.room_name, s.start_time, s.end_time, s.shuffle_options,
               e.title AS exam_title, COUNT(r.id) AS total
        FROM exam_sessions s
        JOIN exams e ON e.id = s.exam_id
        LEFT JOIN registrations r ON r.session_id = s.id
        GROUP BY s.id, s.session_name, s.room_name, s.start_time, s.end_time, s.shuffle_options, e.title
        ORDER BY s.start_time DESC';
$sessions = mysqli_fetch_all(mysqli_query($conn, $sql), MYSQLI_ASSOC);

$pageTitle = 'Ca thi';
require __DIR__ . '/../includes/header.php';
?>

<?php if ($errors !== []): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
            <p><?= e($err) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Danh sách ca thi</h2>
    <?php if ($sessions === []): ?>
        <p>Chưa có ca thi nào.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên ca</th>
                    <th>Đề thi</th>
                    <th>Phòng</th>
                    <th>Giờ mở</th>
                    <th>Giờ đóng</th>
                    <th>Thí sinh</th>
                    <th>Đảo đáp án</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sessions as $s): ?>
                    <tr>
                        <td><?= e($s['id']) ?></td>
                        <td class="col-text"><?= e($s['session_name']) ?></td>
                        <td class="col-text"><?= e($s['exam_title']) ?></td>
                        <td><?= e($s['room_name']) ?></td>
                        <td><?= e((new DateTime($s['start_time']))->format('d/m/Y H:i')) ?></td>
                        <td><?= e((new DateTime($s['end_time']))->format('d/m/Y H:i')) ?></td>
                        <td><?= e($s['total']) ?></td>
                        <td>
                            <?php $dangBat = (int) $s['shuffle_options'] === 1; ?>
                            <?= $dangBat ? 'Có' : 'Không' ?>
                            <form method="POST" action="" style="display:inline; margin-left:6px;">
                                <input type="hidden" name="action" value="toggle_shuffle">
                                <input type="hidden" name="session_id" value="<?= e($s['id']) ?>">
                                <button type="submit" style="padding:2px 8px; font-size:12px;">
                                    <?= $dangBat ? 'Tắt' : 'Bật' ?>
                                </button>
                            </form>
                        </td>
                        <td><?= e(get_session_status($s['start_time'], $s['end_time'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Tạo ca thi mới</h2>
    <form method="POST" action="">
        <input type="hidden" name="action" value="create">

        <label>Đề thi
            <select name="exam_id">
                <option value="0">-- Chọn đề thi --</option>
                <?php foreach ($exams as $ex): ?>
                    <option value="<?= e($ex['id']) ?>" <?= (int) $ex['id'] === $form['exam_id'] ? 'selected' : '' ?>>
                        <?= e($ex['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tên ca thi
            <input type="text" name="session_name" value="<?= e($form['session_name']) ?>" placeholder="Ví dụ: Ca thi thử số 4">
        </label>
        <label>Phòng thi (bỏ trống nếu thi trực tuyến)
            <input type="text" name="room_name" value="<?= e($form['room_name']) ?>" placeholder="Ví dụ: Phòng máy A101, hoặc dán link Google Meet">
        </label>
        <label>Giờ mở
            <input type="datetime-local" name="start_time" value="<?= e($form['start_time']) ?>">
        </label>
        <label>Giờ đóng
            <input type="datetime-local" name="end_time" value="<?= e($form['end_time']) ?>">
        </label>
        <label style="display:flex; align-items:center; gap:8px; font-weight:400;">
            <input type="checkbox" name="shuffle_options" value="1" <?= $form['shuffle_options'] === 1 ? 'checked' : '' ?>>
            Đảo ngẫu nhiên đáp án trắc nghiệm (A/B/C/D) theo từng thí sinh
        </label>

        <fieldset style="max-height: 260px; overflow: auto;">
            <legend>Gán thí sinh (có thể bỏ trống, gán sau)</legend>
            <?php foreach ($students as $st): ?>
                <label>
                    <input type="checkbox" name="student_ids[]" value="<?= e($st['id']) ?>"
                        <?= in_array((int) $st['id'], $selected, true) ? 'checked' : '' ?>>
                    <?= e($st['full_name']) ?> (<?= e($st['student_code'] ?? '—') ?>)
                </label>
            <?php endforeach; ?>
        </fieldset>

        <button type="submit">Tạo ca thi</button>
    </form>
</div>

<div class="card">
    <h2>Gán thêm thí sinh vào ca có sẵn</h2>
    <form method="POST" action="">
        <input type="hidden" name="action" value="assign">

        <label>Ca thi
            <select name="session_id">
                <option value="0">-- Chọn ca thi --</option>
                <?php foreach ($sessionList as $sl): ?>
                    <option value="<?= e($sl['id']) ?>"><?= e($sl['session_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <fieldset style="max-height: 260px; overflow: auto;">
            <legend>Chọn thí sinh (bạn đã có trong ca sẽ được bỏ qua)</legend>
            <?php foreach ($students as $st): ?>
                <label>
                    <input type="checkbox" name="student_ids[]" value="<?= e($st['id']) ?>">
                    <?= e($st['full_name']) ?> (<?= e($st['student_code'] ?? '—') ?>)
                </label>
            <?php endforeach; ?>
        </fieldset>

        <button type="submit">Gán thí sinh</button>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
