<?php
    declare(strict_types=1);

    require_once __DIR__. '/../includes/auth.php';

    require_role('teacher');

    $keyword = get_str('q');
    $skillFilter = get_str('skill');

    $skillNames = [
        'listening' => 'Nghe',
        'reading'   => 'Đọc',
        'writing'   => 'Viết',
        'speaking'  => 'Nói',
    ];

    // Ẩn câu hỏi (xóa mềm)
    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $questionId = (int) post_str('question_id');

        $sql = 'UPDATE questions SET is_active = 0 WHERE id = ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $questionId);
        mysqli_stmt_execute($stmt);

        set_flash('success', 'Đã ẩn câu hỏi.');
        redirect('teacher/questions.php?' . http_build_query(['q' => $keyword, 'skill' => $skillFilter]));
    }

    // Luôn chỉ lấy câu hỏi đang hiện
    $where = ['q.is_active = 1'];
    $params = [];
    $types = '';

    if($keyword !== ''){
        $where[] = 'q.content LIKE ?';
        $params[] = '%' . $keyword . '%';
        $types .= 's';
    }

    if(in_array($skillFilter, array_keys($skillNames) , true)){
        $where[] = 'q.skill = ?';
        $params[] = $skillFilter;
        $types .= 's';
    }

    $sql = 'SELECT q.id, q.skill, q.part, q.group_key, q.content, q.audio_path, q.image_path, u.full_name AS author
            FROM questions q
            JOIN users u ON u.id = q.created_by
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY q.skill, q.part, q.group_key, q.id';

    $stmt = mysqli_prepare($conn, $sql);
    if($params !== []){
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $questions = mysqli_fetch_all($result, MYSQLI_ASSOC);

    $pageTitle = 'Ngân hàng câu hỏi';
    require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Ngân hàng câu hỏi</h2>

    <form method="GET" action="">
        <input type="text" name="q" placeholder="Tìm trong nội dung câu hỏi" value="<?= e($keyword) ?>">
        <select name="skill">
            <option value="">-- Tất cả kỹ năng --</option>
            <?php foreach($skillNames as $value => $name): ?>
                <option value="<?= e($value) ?>" <?= $value === $skillFilter ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach;?>
        </select>
        <button type="submit">Tìm</button>
        <a href="<?= e(app_url('teacher/questions.php')) ?>">Xóa lọc</a>
    </form>

    <p><a href="<?= e(app_url('teacher/question_form.php')) ?>">+ Thêm câu hỏi</a></p>
    
    <?php if($questions === []):?>
        <p>Không tìm thấy câu hỏi nào.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Kỹ năng</th>
                    <th>Part</th>
                    <th>Nhóm</th>
                    <th>Nội dung</th>
                    <th>Tệp đính kèm</th>
                    <th>Người tạo</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($questions as $qu):?>
                    <tr>
                        <td><?= e($qu['id']) ?></td>
                        <td><?= e($skillNames[$qu['skill']] ?? $qu['skill']) ?></td>
                        <td><?= e($qu['part']) ?></td>
                        <td><?= e($qu['group_key'] ?? '-') ?></td>
                        <td class="col-text"><?= e(mb_strimwidth($qu['content'], 0, 80, '...')) ?></td>
                        <td>
                            <?= $qu['audio_path'] !== null ? 'Audio' : '' ?>
                            <?= $qu['image_path'] !== null ? 'Ảnh' : '' ?>
                        </td>
                        <td><?= e($qu['author']) ?></td>
                        <td>
                            <a href="<?= e(app_url('teacher/question_form.php?id=' . $qu['id'])) ?>">Sửa</a>
                            <form method="POST" action="" style="display: inline;"
                            onsubmit="return confirm('Ẩn câu hỏi này?');">
                                <input type="hidden" name="question_id" value="<?= e($qu['id']) ?>">
                                <button type="submit">Ẩn</button>  
                            </form>
                        </td>
                    </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    <?php endif;?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>