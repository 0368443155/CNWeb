<?php
    declare(strict_types=1);
    require_once __DIR__. '/../includes/auth.php';

    require_role('teacher');

    $id = (int) get_str('id');
    $isEdit = $id > 0;

    $skillNames = [
        'listening' => 'Nghe',
        'reading'   => 'Đọc',
        'writing'   => 'Viết',
        'speaking'  => 'Nói',
    ];

    // Giá trị ban đầu khi thêm mới
    $question = [
        'skill'        => 'listening',
        'part'         => 1,
        'group_key'    => '',
        'content'      => '',
        'passage_text' => '',
        'min_words'    => 0,
        'audio_path'   => null,
        'image_path'   => null,
    ];

    $options = ['A' => '', 'B' => '', 'C' => '',  'D' => ''];
    $correct = '';

    if($isEdit){
        //1.Nạp câu hỏi
        $sql = 'SELECT id, skill, part, group_key, content, passage_text, min_words, audio_path, image_path
                FROM questions WHERE id = ? AND is_active = 1';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $found = mysqli_fetch_assoc($result);

        if($found === null){
            set_flash('error', 'Không tìm thấy câu hỏi.');
            redirect('teacher/questions.php');
        }

        $question = $found;
        $question['passage_text'] = (string) $question['passage_text'];
        $question['group_key'] = (string) $question['group_key'];

        //2.Nạp các lựa chọn A/B/C/D
        $sql = 'SELECT option_label, option_text, is_correct
                FROM question_options WHERE question_id = ? ORDER BY option_label';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

        foreach($rows as $row){
            $options[$row['option_label']] = $row['option_text']; 
            if((int) $row['is_correct'] === 1){
                $correct = $row['option_label'];
            }
        }
    }

    $errors = [];

    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $question['skill'] = post_str('skill');
        $question['part'] = (int) post_str('part');
        $question['group_key'] = post_str('group_key');
        $question['content'] = post_str('content');
        $question['passage_text'] = post_str('passage_text');
        $question['min_words'] = (int) post_str('min_words');

        foreach(['A', 'B', 'C', 'D'] as $label){
            $options[$label] = post_str('option_' . $label);
        }
        $correct = post_str('correct');

        $skill = $question['skill'];
        $hasOptions = in_array($skill, ['listening', 'reading'], true);

        if(!in_array($skill, array_keys($skillNames), true)){
            $errors[] = 'Kỹ năng không hợp lệ.';
        }

        $maxPart = ['listening' => 3, 'reading' => 1, 'writing' => 2, 'speaking' => 3];
        if(isset($maxPart[$skill]) && ($question['part'] < 1 || $question['part'] > $maxPart[$skill])){
            $errors[] = 'Phần (Part) không hợp lệ với kỹ năng đã chọn.';
        }

        $needGroup = $skill === 'reading' || ($skill === 'listening' && $question['part'] >= 2);
        if($needGroup && $question['group_key'] === ''){
            $errors[] = 'Câu Đọc và câu Nghe Part 2, 3 phải có mã nhóm (ví dụ R-08, L2-05).';
        }

        if ($question['content'] === '') {
            $errors[] = 'Vui lòng nhập nội dung câu hỏi.';
        }

        if ($skill === 'reading' && $question['passage_text'] === '') {
            $errors[] = 'Câu Đọc phải có đoạn văn.';
        }

        if ($skill === 'writing' && $question['min_words'] <= 0) {
            $errors[] = 'Câu Viết phải có số từ tối thiểu lớn hơn 0.';
        }

        if($hasOptions){
            foreach($options as $label => $text){
                if($text === ''){
                    $errors[] = 'Vui lòng nhập đủ 4 lựa chọn A, B, C, D.';
                    break;
                }
            }
            if (!in_array($correct, array_keys($options), true)) {
                $errors[] = 'Vui lòng chọn 1 đáp án đúng.';
            }
        }

        if($errors === []){
            $audio = upload_file('audio', 'audio', ['mp3', 'wav', 'ogg'], 10 * 1024 *1024);
            $image = upload_file('image', 'images', ['jpg', 'jpeg', 'png', 'gif'], 2 * 1024 * 1024);

            if($audio['error'] !== ''){
                $errors[] = $audio['error'];
            }
            if($image['error'] !== ''){
                $errors[] = $image['error'];
            }

            // Có file mới thì thay, không có thì giữ file cũ
            if($audio['path'] !== null){
                $question['audio_path'] = $audio['path'];
            }
            if ($image['path'] !== null) {
                $question['image_path'] = $image['path'];
            }
            
            if($skill === 'listening' && $question['audio_path'] === null){
                $errors[] = 'Câu Nghe phải có file audio.';
            }
        }

        if($errors === []){
            $passage = $skill === 'reading' ? $question['passage_text'] : null;
            $minWords = $skill === 'writing' ? $question['min_words'] : 0;
            $groupKey = $needGroup ? $question['group_key'] : null;
            $teacherId = (int) $_SESSION['user_id'];

            mysqli_begin_transaction($conn);
            try{
                if($isEdit){
                    $sql = 'UPDATE questions
                            SET skill = ?, part = ?, group_key = ?, content = ?, passage_text = ?, audio_path = ?, image_path = ?, min_words = ?
                            WHERE id = ?';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'sisssssii', $skill, $question['part'], $groupKey, $question['content'], $passage, $question['audio_path'], $question['image_path'], $minWords, $id);
                    mysqli_stmt_execute($stmt);
                    $questionId = $id;
                }else{
                    $sql = 'INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'sisssssii', $skill, $question['part'], $groupKey, $question['content'], $passage, $question['audio_path'], $question['image_path'], $minWords, $teacherId);
                    mysqli_stmt_execute($stmt);
                    $questionId = mysqli_insert_id($conn);
                }

                if($hasOptions){
                    $sql = 'INSERT INTO question_options (question_id, option_label, option_text, is_correct)
                            VALUES (?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE option_text = VALUES(option_text), is_correct = VALUES(is_correct)';
                    $stmt = mysqli_prepare($conn, $sql);
                    foreach($options as $label => $text){
                        $isCorrect = $label === $correct ? 1 : 0;
                        mysqli_stmt_bind_param($stmt, 'issi', $questionId, $label, $text, $isCorrect);
                        mysqli_stmt_execute($stmt);
                    }
                }

                mysqli_commit($conn);
                set_flash('success', $isEdit ? 'Đã cập nhật câu hỏi.' : 'Đã thêm câu hỏi.');
                redirect('teacher/questions.php');
            }catch( mysqli_sql_exception $e){
                mysqli_rollback($conn);
                $errors[] = 'Không lưu được câu hỏi, vui lòng thử lại.';
            }
        }
    }
    
    $pageTitle = $isEdit ? 'Sửa câu hỏi' : 'Thêm câu hỏi';
    require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2><?= e($pageTitle) ?></h2>

    <?php if ($errors !== []): ?>
        <div class="alert alert-error">
            <?php foreach($errors as $err):?>
                <p><?= e($err) ?></p>
            <?php endforeach;  ?>
        </div>
    <?php endif;?>

    <form method="POST" action="" enctype="multipart/form-data">
        <label>Kỹ năng
            <select name="skill">
                <?php foreach($skillNames as $value => $name):?>
                    <option value="<?= e($value) ?>" <?= $value === $question['skill'] ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach;?>
            </select>
        </label>

        <label>Phần (Part)
            <select name="part">
                <?php for($p = 1; $p <=3; $p++): ?>
                    <option value="<?= $p ?>" <?= $p === (int) $question['part'] ? 'selected' : '' ?>>Part <?= $p ?></option>
                <?php endfor;?>
            </select>
            <small>Viết: Part 1 = Task 1 (thư/email), Part 2 = Task 2 (bài luận). Đọc luôn chọn Part 1.</small>
        </label>

        <label>Mã nhóm (bắt buộc cho câu Đọc và Nghe Part 2, 3; các câu cùng 1 bài đọc/audio dùng chung mã)
                <input type="text" name="group_key" value="<?= e($question['group_key']) ?>" placeholder="Ví dụ: R-08, L2-05">
        </label>

        <label>Nội dung câu hỏi
            <textarea name="content" rows="3"><?= e($question['content']) ?></textarea>
        </label>

        <label>Đoạn văn (chỉ cho câu Đọc)
            <textarea name="passage_text" rows="6"><?= e($question['passage_text']) ?></textarea>
        </label>

        <label>Số từ tối thiểu (chỉ cho câu Viết)
            <input type="number" name="min_words" min="0" value="<?= e($question['min_words']) ?>">
        </label>

        <label>File audio (bắt buộc cho câu Nghe, tối đa 10MB: mp3, wav, ogg)
            <input type="file" name="audio" accept=".mp3,.wav,.ogg">
        </label>
        <?php if ($question['audio_path'] !== null): ?>
            <p>File hiện tại: <audio controls src="<?= e(app_url($question['audio_path'])) ?>"></audio></p>
        <?php endif; ?>

        <label>Ảnh minh họa (không bắt buộc, tối đa 2MB: jpg, png, gif)
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.gif">
        </label>
        <?php if ($question['image_path'] !== null): ?>
            <p>Ảnh hiện tại:<br><img src="<?= e(app_url($question['image_path'])) ?>" alt="Ảnh minh họa" style="max-width:300px"></p>
        <?php endif; ?>

        <fieldset>
            <legend>Các lựa chọn (chỉ cho câu Nghe và Đọc). Chọn nút tròn ở đáp án đúng.</legend>
            <?php foreach ($options as $label => $text): ?>
                <label>
                    <input type="radio" name="correct" value="<?= e($label) ?>" <?= $label ===  $correct ? 'checked' : ''?>>
                    <?= e($label) ?>.
                    <input type="text" name="option_<?= e($label) ?>" value="<?= e($text) ?>">
                </label>
            <?php endforeach; ?>
        </fieldset>
        <button type="submit"><?= $isEdit ? 'Lưu thay đổi' : 'Thêm câu hỏi' ?></button>
        <a href="<?= e(app_url('teacher/questions.php')) ?>">Quay lại</a>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
