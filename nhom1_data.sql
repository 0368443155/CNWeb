-- ============================================================================
-- DỮ LIỆU MẪU cho cơ sở dữ liệu nhom1 (chỉ dữ liệu, KHÔNG tạo/xóa bảng)
--
-- Dùng khi 10 bảng đã được tạo sẵn (làm tay hoặc import từ nhom1.sql) và còn trống.
-- File tự dọn dữ liệu cũ (DELETE) trước khi chèn, nên import lại nhiều lần được.
-- Dọn bằng DELETE (con trước, cha sau), KHÔNG đụng tới cấu trúc bảng.
--
-- Mật khẩu của mọi tài khoản mẫu: 123456
--
--   id | username   | vai trò  | ghi chú
--   ---+------------+----------+------------------------------------------
--    1 | admin      | admin    |
--    2 | giangvien  | teacher  | tạo đề 1 và các câu hỏi 1-13
--    3 | thisinh1   | student  |
--    4 | thisinh2   | student  |
--    5 | thisinh3   | student  |
--    6 | giangvien2 | teacher  | tạo đề 2 và các câu hỏi 14-15
--    7 | thisinh4   | student  |
--    8 | thisinh5   | student  | tài khoản BỊ KHÓA (is_active = 0) để thử đăng nhập bị chặn
--
-- Ca thi mẫu:
--   Ca 1: đang mở (2026 - 2036), 3 thí sinh, CHƯA có bài làm -> thi thử ngay
--   Ca 2: đã kết thúc, có 3 bài làm: 1 đã chấm đủ, 1 chờ chấm Viết/Nói, 1 đang làm dở
--   Ca 3: sắp diễn ra (15/01/2027), chưa ai làm bài
-- ============================================================================

USE `nhom1`;
SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- ---------------------------------------------------------------------------
-- 0. Dọn dữ liệu cũ (con trước, cha sau) và đặt lại AUTO_INCREMENT về 1
-- ---------------------------------------------------------------------------
DELETE FROM `grades`;
DELETE FROM `submission_answers`;
DELETE FROM `submissions`;
DELETE FROM `registrations`;
DELETE FROM `exam_sessions`;
DELETE FROM `exam_questions`;
DELETE FROM `exams`;
DELETE FROM `question_options`;
DELETE FROM `questions`;
DELETE FROM `users`;

ALTER TABLE `grades`             AUTO_INCREMENT = 1;
ALTER TABLE `submission_answers` AUTO_INCREMENT = 1;
ALTER TABLE `submissions`        AUTO_INCREMENT = 1;
ALTER TABLE `registrations`      AUTO_INCREMENT = 1;
ALTER TABLE `exam_sessions`      AUTO_INCREMENT = 1;
ALTER TABLE `exam_questions`     AUTO_INCREMENT = 1;
ALTER TABLE `exams`              AUTO_INCREMENT = 1;
ALTER TABLE `question_options`   AUTO_INCREMENT = 1;
ALTER TABLE `questions`          AUTO_INCREMENT = 1;
ALTER TABLE `users`              AUTO_INCREMENT = 1;

-- ---------------------------------------------------------------------------
-- 1. users
-- ---------------------------------------------------------------------------
INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `email`, `student_code`, `role`, `is_active`) VALUES
(1, 'admin',      '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Quản trị viên',   'admin@nhom1.test',      NULL,        'admin',   1),
(2, 'giangvien',  '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Trần Thị Mai',    'giangvien@nhom1.test',  NULL,        'teacher', 1),
(3, 'thisinh1',   '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Nguyễn Văn An',   'thisinh1@nhom1.test',   '725100001', 'student', 1),
(4, 'thisinh2',   '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Lê Thị Bình',     'thisinh2@nhom1.test',   '725100002', 'student', 1),
(5, 'thisinh3',   '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Phạm Quốc Cường', 'thisinh3@nhom1.test',   '725100003', 'student', 1),
(6, 'giangvien2', '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Lê Văn Hùng',     'giangvien2@nhom1.test', NULL,        'teacher', 1),
(7, 'thisinh4',   '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Hoàng Thị Dung',  'thisinh4@nhom1.test',   '725100004', 'student', 1),
(8, 'thisinh5',   '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Vũ Minh Em',      'thisinh5@nhom1.test',   '725100005', 'student', 0);

-- ---------------------------------------------------------------------------
-- 2. questions
--    Bài nghe (câu 1-4) dùng chung file uploads/audio/sample_listening_1.mp3.
--    Nội dung bài nghe để thu âm thật (thay file giữ chỗ):
--      Anna: Hi Tom, are you free this Saturday?
--      Tom:  I have football practice in the morning, but I'm free after lunch.
--      Anna: Great! Do you want to go to the new science museum?
--      Tom:  Sounds good, but it costs twelve dollars.
--      Anna: Don't worry, students get a discount. It's only eight dollars with a student card.
--      Tom:  Perfect. Let's meet at the bus station at two o'clock.
--      Anna: Okay. I'll bring some sandwiches for a picnic afterwards.
--      Tom:  Nice idea. See you on Saturday!
-- ---------------------------------------------------------------------------
INSERT INTO `questions` (`id`, `skill`, `content`, `passage_text`, `audio_path`, `image_path`, `min_words`, `created_by`, `is_active`) VALUES
(1,  'listening', 'What is Tom doing on Saturday morning?',      NULL, 'uploads/audio/sample_listening_1.mp3', NULL, 0, 2, 1),
(2,  'listening', 'Where do Anna and Tom decide to go?',         NULL, 'uploads/audio/sample_listening_1.mp3', NULL, 0, 2, 1),
(3,  'listening', 'How much is the ticket with a student card?', NULL, 'uploads/audio/sample_listening_1.mp3', NULL, 0, 2, 1),
(4,  'listening', 'What will Anna bring for the picnic?',        NULL, 'uploads/audio/sample_listening_1.mp3', NULL, 0, 2, 1),
(5,  'reading', 'How many students took part in the survey?',
 'Many teenagers today spend more time on their phones than with books. However, a recent survey of 500 students in Hanoi shows that reading is still popular. About 60 percent of the students read at least one book a month, mostly novels and comics. Teachers say that reading helps students improve their vocabulary and concentration. To encourage the habit, several schools have opened small libraries and organised weekly reading clubs. Students who joined these clubs said they felt more confident when speaking in class.',
 NULL, NULL, 0, 2, 1),
(6,  'reading', 'What do most students read?',
 'Many teenagers today spend more time on their phones than with books. However, a recent survey of 500 students in Hanoi shows that reading is still popular. About 60 percent of the students read at least one book a month, mostly novels and comics. Teachers say that reading helps students improve their vocabulary and concentration. To encourage the habit, several schools have opened small libraries and organised weekly reading clubs. Students who joined these clubs said they felt more confident when speaking in class.',
 NULL, NULL, 0, 2, 1),
(7,  'reading', 'According to teachers, what does reading help students improve?',
 'Many teenagers today spend more time on their phones than with books. However, a recent survey of 500 students in Hanoi shows that reading is still popular. About 60 percent of the students read at least one book a month, mostly novels and comics. Teachers say that reading helps students improve their vocabulary and concentration. To encourage the habit, several schools have opened small libraries and organised weekly reading clubs. Students who joined these clubs said they felt more confident when speaking in class.',
 NULL, NULL, 0, 2, 1),
(8,  'reading', 'How did students in the reading clubs feel?',
 'Many teenagers today spend more time on their phones than with books. However, a recent survey of 500 students in Hanoi shows that reading is still popular. About 60 percent of the students read at least one book a month, mostly novels and comics. Teachers say that reading helps students improve their vocabulary and concentration. To encourage the habit, several schools have opened small libraries and organised weekly reading clubs. Students who joined these clubs said they felt more confident when speaking in class.',
 NULL, NULL, 0, 2, 1),
(9,  'writing',  'Some people think that students should wear school uniforms, while others disagree. Write an essay of at least 120 words giving your opinion.', NULL, NULL, NULL, 120, 2, 1),
(10, 'speaking', 'Describe your favourite place in your city. You should say: where it is, what you can do there, and why you like it.',                          NULL, NULL, NULL, 0,   2, 1),
(11, 'reading', 'What is the main topic of the passage?',
 'Cycling is becoming more popular in many big cities. Local governments build new bike lanes because cycling reduces traffic jams and air pollution. People who cycle to work also stay healthier and spend less money on fuel and parking. However, some cyclists say that roads are still dangerous, so cities need to separate bike lanes from car lanes and offer safety training for new riders.',
 NULL, NULL, 0, 2, 1),
(12, 'reading', 'What do some cyclists say is still a problem?',
 'Cycling is becoming more popular in many big cities. Local governments build new bike lanes because cycling reduces traffic jams and air pollution. People who cycle to work also stay healthier and spend less money on fuel and parking. However, some cyclists say that roads are still dangerous, so cities need to separate bike lanes from car lanes and offer safety training for new riders.',
 NULL, NULL, 0, 2, 1),
(13, 'writing',  'Write an email to a friend about your last holiday. Write at least 80 words.', NULL, NULL, NULL, 80, 2, 1),
(14, 'speaking', 'Talk about a book or a film that you enjoyed recently. You should say: what it is, what it is about, and why you enjoyed it.', NULL, NULL, NULL, 0, 6, 1),
(15, 'reading',  'Which word is a noun?', NULL, NULL, NULL, 0, 6, 0);

-- ---------------------------------------------------------------------------
-- 3. question_options (id rõ ràng; is_correct = 1 là đáp án đúng)
--    Quy luật id câu 1-8: id = (số câu - 1) x 4 + (A=1, B=2, C=3, D=4)
-- ---------------------------------------------------------------------------
INSERT INTO `question_options` (`id`, `question_id`, `option_label`, `option_text`, `is_correct`) VALUES
(1,  1, 'A', 'Going to the museum', 0),
(2,  1, 'B', 'Playing football', 1),
(3,  1, 'C', 'Studying at home', 0),
(4,  1, 'D', 'Visiting a friend', 0),
(5,  2, 'A', 'The new science museum', 1),
(6,  2, 'B', 'The cinema', 0),
(7,  2, 'C', 'The football stadium', 0),
(8,  2, 'D', 'The city park', 0),
(9,  3, 'A', '12 dollars', 0),
(10, 3, 'B', '10 dollars', 0),
(11, 3, 'C', '8 dollars', 1),
(12, 3, 'D', '6 dollars', 0),
(13, 4, 'A', 'Some drinks', 0),
(14, 4, 'B', 'The tickets', 0),
(15, 4, 'C', 'A camera', 0),
(16, 4, 'D', 'Some sandwiches', 1),
(17, 5, 'A', '50 students', 0),
(18, 5, 'B', '500 students', 1),
(19, 5, 'C', '5,000 students', 0),
(20, 5, 'D', '60 students', 0),
(21, 6, 'A', 'Newspapers', 0),
(22, 6, 'B', 'Textbooks', 0),
(23, 6, 'C', 'Novels and comics', 1),
(24, 6, 'D', 'Scientific magazines', 0),
(25, 7, 'A', 'Vocabulary and concentration', 1),
(26, 7, 'B', 'Sports skills', 0),
(27, 7, 'C', 'Cooking skills', 0),
(28, 7, 'D', 'Typing speed', 0),
(29, 8, 'A', 'More tired', 0),
(30, 8, 'B', 'Less interested', 0),
(31, 8, 'C', 'More worried', 0),
(32, 8, 'D', 'More confident when speaking in class', 1),
(33, 11, 'A', 'The history of bicycles', 0),
(34, 11, 'B', 'Why cities encourage cycling', 1),
(35, 11, 'C', 'How to repair a bike', 0),
(36, 11, 'D', 'A famous cycling race', 0),
(37, 12, 'A', 'Bikes are too expensive', 0),
(38, 12, 'B', 'There are no parking places', 0),
(39, 12, 'C', 'Roads are still dangerous', 1),
(40, 12, 'D', 'Cycling is too slow', 0),
(41, 15, 'A', 'quickly', 0),
(42, 15, 'B', 'table', 1),
(43, 15, 'C', 'beautiful', 0),
(44, 15, 'D', 'run', 0);

-- ---------------------------------------------------------------------------
-- 4. exams
-- ---------------------------------------------------------------------------
INSERT INTO `exams` (`id`, `title`, `description`, `duration_minutes`, `created_by`) VALUES
(1, 'Đề thi thử Tiếng Anh tổng hợp - Mẫu 01',
    'Đề mẫu gồm 4 kỹ năng: Nghe (4 câu), Đọc (4 câu), Viết (1 bài luận), Nói (1 câu hỏi). Nghe và Đọc mỗi phần 10 điểm; Viết và Nói chấm theo 4 tiêu chí, tối đa 10 điểm.',
    90, 2),
(2, 'Đề thi thử Đọc - Viết - Nói - Mẫu 02',
    'Đề rút gọn gồm Đọc (2 câu), Viết (1 email), Nói (1 câu hỏi). Không có phần Nghe.',
    60, 6);

-- ---------------------------------------------------------------------------
-- 5. exam_questions (điểm của câu trong đề)
-- ---------------------------------------------------------------------------
INSERT INTO `exam_questions` (`id`, `exam_id`, `question_id`, `question_order`, `points`) VALUES
(1,  1, 1,  1,  2.50),
(2,  1, 2,  2,  2.50),
(3,  1, 3,  3,  2.50),
(4,  1, 4,  4,  2.50),
(5,  1, 5,  5,  2.50),
(6,  1, 6,  6,  2.50),
(7,  1, 7,  7,  2.50),
(8,  1, 8,  8,  2.50),
(9,  1, 9,  9, 10.00),
(10, 1, 10, 10, 10.00),
(11, 2, 11, 1,  5.00),
(12, 2, 12, 2,  5.00),
(13, 2, 13, 3, 10.00),
(14, 2, 14, 4, 10.00);

-- ---------------------------------------------------------------------------
-- 6. exam_sessions
-- ---------------------------------------------------------------------------
INSERT INTO `exam_sessions` (`id`, `exam_id`, `session_name`, `room_name`, `start_time`, `end_time`) VALUES
(1, 1, 'Ca thi thử số 1 (đang mở)',        'Phòng máy A101', '2026-01-01 00:00:00', '2036-12-31 23:59:59'),
(2, 1, 'Ca thi thử số 2 (đã kết thúc)',    'Phòng máy A102', '2026-11-20 08:00:00', '2026-11-20 09:30:00'),
(3, 2, 'Ca thi thử số 3 (sắp diễn ra)',    'Phòng máy B201', '2027-01-15 08:00:00', '2027-01-15 09:00:00');

-- ---------------------------------------------------------------------------
-- 7. registrations (xếp thí sinh vào ca, cấp mã dự thi)
-- ---------------------------------------------------------------------------
INSERT INTO `registrations` (`id`, `session_id`, `user_id`, `exam_code`) VALUES
(1, 1, 3, 'SBD001'),
(2, 1, 4, 'SBD002'),
(3, 1, 5, 'SBD003'),
(4, 2, 3, 'SBD004'),
(5, 2, 4, 'SBD005'),
(6, 2, 5, 'SBD006'),
(7, 3, 7, 'SBD007'),
(8, 3, 3, 'SBD008');

-- ---------------------------------------------------------------------------
-- 8. submissions (chỉ có ở ca 2)
--    #1 An   : đã nộp, Nghe 7.50 (đúng 3/4), Đọc 10.00 (đúng 4/4), Viết + Nói đã chấm
--    #2 Bình : đã nộp, Nghe 5.00 (đúng 2/4), Đọc 7.50 (đúng 3/4), Viết + Nói CHỜ CHẤM
--    #3 Cường: đang làm dở, chưa nộp, chưa có điểm
-- ---------------------------------------------------------------------------
INSERT INTO `submissions` (`id`, `registration_id`, `started_at`, `submitted_at`, `status`, `listening_score`, `reading_score`) VALUES
(1, 4, '2026-11-20 08:02:10', '2026-11-20 09:21:45', 'submitted',   7.50, 10.00),
(2, 5, '2026-11-20 08:03:30', '2026-11-20 09:25:12', 'submitted',   5.00,  7.50),
(3, 6, '2026-11-20 08:05:00', NULL,                  'in_progress', NULL,  NULL);

-- ---------------------------------------------------------------------------
-- 9. submission_answers
--    Nghe/Đọc dùng option_id; Viết dùng text_answer + word_count; Nói dùng audio_path
-- ---------------------------------------------------------------------------
INSERT INTO `submission_answers` (`submission_id`, `question_id`, `option_id`, `text_answer`, `word_count`, `audio_path`) VALUES
(1, 1, 2,  NULL, 0, NULL),
(1, 2, 5,  NULL, 0, NULL),
(1, 3, 11, NULL, 0, NULL),
(1, 4, 13, NULL, 0, NULL),
(1, 5, 18, NULL, 0, NULL),
(1, 6, 23, NULL, 0, NULL),
(1, 7, 25, NULL, 0, NULL),
(1, 8, 32, NULL, 0, NULL),
(1, 9, NULL,
 'I believe that school uniforms are a good idea for several reasons. First, uniforms make all students look equal, so nobody feels worried about expensive clothes or fashion. Second, wearing a uniform helps students feel that they belong to the same school, and this can improve discipline and team spirit. Third, parents can save money because they do not need to buy many different outfits every season.

However, some people argue that uniforms limit personal style and creativity. I partly agree with this opinion, but students can still express themselves through their hobbies, hairstyles and school activities.

In conclusion, I think the advantages of school uniforms are greater than the disadvantages. Schools should keep uniforms but make them comfortable and modern so that students enjoy wearing them every day.',
 129, NULL),
(1, 10, NULL, NULL, 0, 'uploads/speaking/sample_speaking_1.mp3'),

(2, 1, 2,  NULL, 0, NULL),
(2, 2, 6,  NULL, 0, NULL),
(2, 3, 11, NULL, 0, NULL),
(2, 4, 14, NULL, 0, NULL),
(2, 5, 18, NULL, 0, NULL),
(2, 6, 23, NULL, 0, NULL),
(2, 7, 26, NULL, 0, NULL),
(2, 8, 32, NULL, 0, NULL),
(2, 9, NULL,
 'In my opinion school uniform is not necessary. Students should wear what they like because clothes show our personality. Uniforms are often uncomfortable in hot weather and many students do not like the colour. Also, parents must buy new uniforms when children grow up, so it is not cheap. But uniforms have some good points, for example students look neat and they do not compare clothes with each other. I think schools should let students choose between uniform and normal clothes on some days.',
 84, NULL),
(2, 10, NULL, NULL, 0, 'uploads/speaking/sample_speaking_2.mp3'),

(3, 1, 2,  NULL, 0, NULL),
(3, 2, 7,  NULL, 0, NULL);

-- ---------------------------------------------------------------------------
-- 10. grades (chỉ bài #1 đã chấm; mỗi tiêu chí tối đa 2.5, tổng tối đa 10)
-- ---------------------------------------------------------------------------
INSERT INTO `grades` (`submission_id`, `skill`, `grader_id`, `score_task`, `score_organization`, `score_vocabulary`, `score_grammar`, `total_score`, `comment`) VALUES
(1, 'writing',  2, 2.00, 2.00, 1.50, 2.00, 7.50, 'Bố cục rõ ràng, lập luận đủ ý. Cần dùng thêm từ nối và đa dạng cấu trúc câu.'),
(1, 'speaking', 2, 2.00, 1.50, 2.00, 1.50, 7.00, 'Phát âm rõ, nói trôi chảy. Cần mở rộng ý và dùng từ vựng phong phú hơn.');

-- -------------------------------------------------------------
-- Gán part (phần thi) và group_key (nhóm câu dùng chung bài đọc/audio) cho câu mẫu
-- -------------------------------------------------------------
UPDATE questions SET part = 2, group_key = 'L2-01' WHERE id IN (1, 2, 3, 4);   -- Nghe Part 2: 4 câu cùng 1 đoạn hội thoại
UPDATE questions SET part = 1, group_key = 'R-01'  WHERE id IN (5, 6, 7, 8);   -- Đọc: bài về thói quen đọc sách
UPDATE questions SET part = 1, group_key = 'R-02'  WHERE id IN (11, 12);       -- Đọc: bài về xe đạp
UPDATE questions SET part = 1 WHERE id = 13;                                   -- Viết Task 1: email
UPDATE questions SET part = 2 WHERE id = 9;                                    -- Viết Task 2: bài luận
UPDATE questions SET part = 3 WHERE id IN (10, 14);                            -- Nói Part 3: trình bày chủ đề
