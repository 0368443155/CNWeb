<?php
    declare(strict_types=1);

    require_once __DIR__. '/../includes/auth.php';

    require_role('teacher');

    $blueprint = [
        ['label' => 'Nghe - Part 1',              'skill' => 'listening', 'part' => 1, 'pick' => 'single', 'count' => 8],
        ['label' => 'Nghe - Part 2',              'skill' => 'listening', 'part' => 2, 'pick' => 'group',  'count' => 3, 'size' => 4],
        ['label' => 'Nghe - Part 3',              'skill' => 'listening', 'part' => 3, 'pick' => 'group',  'count' => 3, 'size' => 5],
        ['label' => 'Đọc - 4 bài đọc',            'skill' => 'reading',   'part' => 1, 'pick' => 'group',  'count' => 4, 'size' => 10],
        ['label' => 'Viết - Task 1 (thư/email)',  'skill' => 'writing',   'part' => 1, 'pick' => 'single', 'count' => 1],
        ['label' => 'Viết - Task 2 (bài luận)',   'skill' => 'writing',   'part' => 2, 'pick' => 'single', 'count' => 1],
        ['label' => 'Nói - Part 1',               'skill' => 'speaking',  'part' => 1, 'pick' => 'single', 'count' => 1],
        ['label' => 'Nói - Part 2',               'skill' => 'speaking',  'part' => 2, 'pick' => 'single', 'count' => 1],
        ['label' => 'Nói - Part 3',               'skill' => 'speaking',  'part' => 3, 'pick' => 'single', 'count' => 1],
    ];

    // Chọn ngẫu nhiên câu lẻ
    function pick_single(mysqli $conn, string $skill, int $part, int $count): array{
        $sql = 'SELECT id FROM questions
                WHERE is_active = 1 AND  skill = ? AND part = ?
                ORDER BY RAND() LIMIT ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'sii', $skill, $part, $count);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

        return array_map('intval', array_column($rows, 'id'));
    }

    // Chọn ngẫu nhiên câu trong nhóm
    function pick_groups(mysqli $conn, string $skill, int $part, int $count, int $size): array{
        //1. Chọn ngẫu nhiên các mã nhóm có đủ $size câu đang hiện
        $sql = 'SELECT group_key FROM questions
                WHERE is_active = 1 AND skill = ? AND part = ? AND group_key IS NOT NULL
                GROUP BY group_key
                HAVING COUNT(*) = ?
                ORDER BY RAND() LIMIT ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'siii', $skill, $part, $size, $count);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
        $keys = array_column($rows, 'group_key');

        //2. Lấy toàn bộ câu của từng nhóm, giữ thứ tự câu trong nhóm
        $ids = [];
        $sql = 'SELECT id FROM questions WHERE is_active = 1 AND group_key = ? ORDER BY id';
        $stmt = mysqli_prepare($conn, $sql);
        foreach($keys as $key){
           mysqli_stmt_bind_param($stmt, 's', $key);
           mysqli_stmt_execute($stmt);
           $result = mysqli_stmt_get_result($stmt);
           $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
           $ids = array_merge($ids, array_map('intval', array_column($rows, 'id')));
        }

        return $ids;
    }

    $exam   = ['title' => '', 'description' => '', 'duration_minutes' => 150];
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST'){
        $exam['title'] = post_str('title');
        $exam['description'] = post_str('description');
        $exam['duration_minutes'] = (int) post_str('duration_minutes');

        if ($exam['title'] === '') {
            $errors[] = 'Vui lòng nhập tiêu đề đề thi.';
        }

        if ($exam['duration_minutes'] < 1 || $exam['duration_minutes'] > 300) {
            $errors[] = 'Thời lượng phải từ 1 đến 300 phút.';
        }

        // Nhặt câu theo từng dòng của cấu trúc đề
        $allIds = [];
        if ($errors === []) {
           foreach ($blueprint as $row){
                if($row['pick'] === 'single'){
                    $ids = pick_single($conn, $row['skill'], $row['part'], $row['count']);
                    $need = $row['count'];
                } else {
                    $ids  = pick_groups($conn, $row['skill'], $row['part'], $row['count'], $row['size']);
                    $need = $row['count'] * $row['size'];
                }

                if(count($ids) < $need){
                    $errors[] = $row['label'] . ': cần ' . $need . ' câu nhưng ngân hàng chỉ đủ ' . count($ids) . ' câu.';
                }
                $allIds = array_merge($allIds, $ids);
           } 
        }

        if ($errors === []){
            $description = $exam['description'] === '' ? null : $exam['description'];
            $teacherId   = (int) $_SESSION['user_id'];

            mysqli_begin_transaction($conn);
            try{
                $sql  = 'INSERT INTO exams (title, description, duration_minutes, created_by) VALUES (?, ?, ?, ?)';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssii', $exam['title'], $description, $exam['duration_minutes'], $teacherId);
                mysqli_stmt_execute($stmt);
                $examId = mysqli_insert_id($conn);

                $sql   = 'INSERT INTO exam_questions (exam_id, question_id, question_order) VALUES (?, ?, ?)';
                $stmt  = mysqli_prepare($conn, $sql);
                $order = 1;
                foreach ($allIds as $qid){
                    mysqli_stmt_bind_param($stmt, 'iii', $examId, $qid, $order);
                    mysqli_stmt_execute($stmt);
                    $order += 1;
                }

                mysqli_commit($conn);
                set_flash('success', 'Đã tạo đề "' . $exam['title'] . '" gồm ' . count($allIds) . ' câu.');
                redirect('teacher/exams.php');
            } catch (mysqli_sql_exception $e){
                mysqli_rollback($conn);
                $errors[] = 'Không lưu được đề thi, vui lòng thử lại.';
            }
        }
    }

    // Đếm số đơn vị đang có cho 1 dòng blueprint: số câu (single) hoặc số nhóm đủ câu (group).
    function count_available(mysqli $conn, array $row): int{
        if ($row['pick'] === 'single'){
            $sql  = 'SELECT COUNT(*) AS n FROM questions WHERE is_active = 1 AND skill = ? AND part = ?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'si', $row['skill'], $row['part']);
        } else {
            $sql  = 'SELECT COUNT(*) AS n FROM (
                         SELECT group_key FROM questions
                         WHERE is_active = 1 AND skill = ? AND part = ? AND group_key IS NOT NULL
                         GROUP BY group_key
                         HAVING COUNT(*) = ?
                    ) AS k';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sii', $row['skill'], $row['part'], $row['size']);
        }
        mysqli_stmt_execute($stmt);
        $found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        return (int) $found['n'];
    }
    
    // Bảng kiểm tra ngân hàng
    $bankOk = true;
    $bank   = [];
    foreach ($blueprint as $row){
        $have = count_available($conn, $row);
        $ok = $have >= $row['count'];
        if(!$ok){
            $bankOk = false;
        }
        $bank[] = ['row' => $row, 'have' => $have, 'ok' => $ok];
    }

    // Danh sách đề đã tạo
    $sql = 'SELECT e.id, e.title, e.duration_minutes, e.created_at, u.full_name AS author, COUNT(eq.id) AS total
            FROM exams e
            JOIN users u ON u.id = e.created_by
            LEFT JOIN exam_questions eq ON eq.exam_id = e.id
            GROUP BY e.id, e.title, e.duration_minutes, e.created_at, u.full_name
            ORDER BY e.id DESC';
    $exams = mysqli_fetch_all(mysqli_query($conn, $sql), MYSQLI_ASSOC);

    $pageTitle = 'Đề thi';
    require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Tạo đề thi tự động</h2>

    <?php if ($errors !== []): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= e($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h3>Ngân hàng câu hỏi hiện có</h3>
    <table>
        <thead>
            <tr>
                <th>Phần thi</th>
                <th>Cách chọn</th>
                <th>Cần</th>
                <th>Đang có</th>
                <th>Tình trạng</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bank as $b): ?>
                <tr>
                    <td><?= e($b['row']['label']) ?></td>
                    <td><?= $b['row']['pick'] === 'group' ? 'Theo nhóm (' . e($b['row']['size']) . ' câu/nhóm)' : 'Câu lẻ' ?></td>
                    <td><?= e($b['row']['count']) ?></td>
                    <td><?= e($b['have']) ?></td>
                    <td><?= $b['ok'] ? '✓ Đủ' : '✗ Thiếu' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p><small>Với phần chọn theo nhóm, cột "Cần" và "Đang có" tính theo số nhóm đủ câu (bài đọc, đoạn audio).</small></p>
    <form method="POST" action="">
        <label>Tiêu đề đề thi
            <input type="text" name="title" value="<?= e($exam['title']) ?>">
        </label>
        <label>Mô tả (không bắt buộc)
            <textarea name="description" rows="2"><?= e($exam['description']) ?></textarea>
        </label>
        <label>Thời lượng (phút)
            <input type="number" name="duration_minutes" min="1" max="300" value="<?= e($exam['duration_minutes']) ?>">
        </label>
        <button type="submit" <?= $bankOk ? '' : 'disabled' ?>>Tạo đề tự động (80 câu)</button>
        <?php if (!$bankOk): ?>
            <small>Ngân hàng chưa đủ câu. Hãy thêm câu hỏi cho các phần đang thiếu.</small>
        <?php endif; ?>
    </form>
</div>
<div class="card">
    <h2>Đề thi đã tạo</h2>
    <?php if ($exams === []): ?>
        <p>Chưa có đề thi nào.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tiêu đề</th>
                    <th>Số câu</th>
                    <th>Thời lượng</th>
                    <th>Người tạo</th>
                    <th>Ngày tạo</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($exams as $ex): ?>
                    <tr>
                        <td><?= e($ex['id']) ?></td>
                        <td class="col-text"><?= e($ex['title']) ?></td>
                        <td><?= e($ex['total']) ?></td>
                        <td><?= e($ex['duration_minutes']) ?> phút</td>
                        <td><?= e($ex['author']) ?></td>
                        <td><?= e($ex['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>