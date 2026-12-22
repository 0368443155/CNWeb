-- ============================================================================
-- Cơ sở dữ liệu: nhom1
-- Dự án: Website Thi thử Tiếng Anh Trực tuyến (4 Kỹ năng) - Nhóm 1
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- Tương thích: MySQL 8.x (Laragon) và MariaDB 10.x/11.x (DDEV)
--
-- Cách import:
--   Laragon : mysql -u root < nhom1.sql
--   DDEV    : ddev import-db --database=nhom1 --file=nhom1.sql
-- File có thể import lại nhiều lần (xóa bảng cũ rồi tạo lại, KHÔNG xóa database).
--
-- Tài khoản mẫu (mật khẩu chung: 123456)
--   admin     | Admin
--   giangvien | Giảng viên
--   thisinh1, thisinh2, thisinh3 | Thí sinh
--
-- Quy ước điểm trong dữ liệu mẫu:
--   Nghe: 4 câu x 2,5 điểm = 10 | Đọc: 4 câu x 2,5 điểm = 10
--   submissions.listening_score / reading_score = tổng points (exam_questions)
--   của các câu trả lời đúng theo từng kỹ năng (thang 10).
--   Viết / Nói: chấm 4 tiêu chí, mỗi tiêu chí tối đa 2,5 => tổng tối đa 10.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `nhom1`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `nhom1`;

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- ----------------------------------------------------------------------------
-- Xóa bảng cũ (theo thứ tự ngược quan hệ) để import lại được nhiều lần
-- ----------------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `grades`;
DROP TABLE IF EXISTS `submission_answers`;
DROP TABLE IF EXISTS `submissions`;
DROP TABLE IF EXISTS `registrations`;
DROP TABLE IF EXISTS `exam_sessions`;
DROP TABLE IF EXISTS `exam_questions`;
DROP TABLE IF EXISTS `exams`;
DROP TABLE IF EXISTS `question_options`;
DROP TABLE IF EXISTS `questions`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. users - Tài khoản người dùng
-- ============================================================================
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name`     VARCHAR(100) NOT NULL,
  `email`         VARCHAR(120) NOT NULL,
  `student_code`  VARCHAR(30)  NULL DEFAULT NULL,
  `role`          ENUM('admin','teacher','student') NOT NULL DEFAULT 'student',
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`    DATETIME     NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_student_code` (`student_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. questions - Ngân hàng câu hỏi 4 kỹ năng
-- ============================================================================
CREATE TABLE `questions` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `skill`        ENUM('listening','reading','writing','speaking') NOT NULL,
  `part`         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `group_key`    VARCHAR(50)  NULL DEFAULT NULL,
  `content`      TEXT         NOT NULL,
  `passage_text` MEDIUMTEXT   NULL DEFAULT NULL,
  `audio_path`   VARCHAR(255) NULL DEFAULT NULL,
  `image_path`   VARCHAR(255) NULL DEFAULT NULL,
  `min_words`    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_by`   INT UNSIGNED NOT NULL,
  `is_active`    TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_questions_skill` (`skill`),
  KEY `idx_questions_skill_part` (`skill`, `part`),
  KEY `idx_questions_created_by` (`created_by`),
  CONSTRAINT `fk_questions_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. question_options - Các phương án A/B/C/D (Nghe, Đọc)
-- ============================================================================
CREATE TABLE `question_options` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_id`  INT UNSIGNED NOT NULL,
  `option_label` CHAR(1)      NOT NULL,
  `option_text`  VARCHAR(500) NOT NULL,
  `is_correct`   TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_option_question_label` (`question_id`, `option_label`),
  CONSTRAINT `fk_options_question`
    FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. exams - Đề thi
-- ============================================================================
CREATE TABLE `exams` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`            VARCHAR(150) NOT NULL,
  `description`      TEXT         NULL DEFAULT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 90,
  `created_by`       INT UNSIGNED NOT NULL,
  `created_at`       DATETIME     NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_exams_created_by` (`created_by`),
  CONSTRAINT `fk_exams_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. exam_questions - Câu hỏi thuộc đề thi
-- ============================================================================
CREATE TABLE `exam_questions` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id`        INT UNSIGNED NOT NULL,
  `question_id`    INT UNSIGNED NOT NULL,
  `question_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `points`         DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_exam_question` (`exam_id`, `question_id`),
  KEY `idx_exam_questions_question` (`question_id`),
  CONSTRAINT `fk_exam_questions_exam`
    FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `fk_exam_questions_question`
    FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. exam_sessions - Ca thi
-- ============================================================================
CREATE TABLE `exam_sessions` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id`      INT UNSIGNED NOT NULL,
  `session_name` VARCHAR(120) NOT NULL,
  `room_name`    VARCHAR(50)  NOT NULL,
  `start_time`   DATETIME     NOT NULL,
  `end_time`     DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_exam` (`exam_id`),
  CONSTRAINT `fk_sessions_exam`
    FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `chk_session_time` CHECK (`end_time` > `start_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. registrations - Xếp thí sinh vào ca thi (mã dự thi)
-- ============================================================================
CREATE TABLE `registrations` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED NOT NULL,
  `exam_code`  VARCHAR(30)  NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_registration_session_user` (`session_id`, `user_id`),
  UNIQUE KEY `uq_registration_exam_code` (`exam_code`),
  KEY `idx_registrations_user` (`user_id`),
  CONSTRAINT `fk_registrations_session`
    FOREIGN KEY (`session_id`) REFERENCES `exam_sessions` (`id`),
  CONSTRAINT `fk_registrations_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. submissions - Bài làm của thí sinh trong ca thi (quan hệ 1-1)
-- ============================================================================
CREATE TABLE `submissions` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `registration_id` INT UNSIGNED NOT NULL,
  `started_at`      DATETIME     NOT NULL,
  `submitted_at`    DATETIME     NULL DEFAULT NULL,
  `status`          ENUM('in_progress','submitted') NOT NULL DEFAULT 'in_progress',
  `listening_score` DECIMAL(5,2) NULL DEFAULT NULL,
  `reading_score`   DECIMAL(5,2) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_submission_registration` (`registration_id`),
  CONSTRAINT `fk_submissions_registration`
    FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. submission_answers - Câu trả lời của cả 4 kỹ năng
-- ============================================================================
CREATE TABLE `submission_answers` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` INT UNSIGNED NOT NULL,
  `question_id`   INT UNSIGNED NOT NULL,
  `option_id`     INT UNSIGNED NULL DEFAULT NULL,
  `text_answer`   MEDIUMTEXT   NULL DEFAULT NULL,
  `word_count`    SMALLINT UNSIGNED NULL DEFAULT 0,
  `audio_path`    VARCHAR(255) NULL DEFAULT NULL,
  `updated_at`    DATETIME     NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_answer_submission_question` (`submission_id`, `question_id`),
  KEY `idx_answers_question` (`question_id`),
  KEY `idx_answers_option` (`option_id`),
  CONSTRAINT `fk_answers_submission`
    FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`),
  CONSTRAINT `fk_answers_question`
    FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`),
  CONSTRAINT `fk_answers_option`
    FOREIGN KEY (`option_id`) REFERENCES `question_options` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. grades - Chấm bài Viết và Nói theo 4 tiêu chí (mỗi tiêu chí tối đa 2,5)
-- ============================================================================
CREATE TABLE `grades` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id`      INT UNSIGNED NOT NULL,
  `skill`              ENUM('writing','speaking') NOT NULL,
  `grader_id`          INT UNSIGNED NOT NULL,
  `score_task`         DECIMAL(4,2) NOT NULL DEFAULT 0,
  `score_organization` DECIMAL(4,2) NOT NULL DEFAULT 0,
  `score_vocabulary`   DECIMAL(4,2) NOT NULL DEFAULT 0,
  `score_grammar`      DECIMAL(4,2) NOT NULL DEFAULT 0,
  `total_score`        DECIMAL(5,2) NOT NULL DEFAULT 0,
  `comment`            TEXT         NULL DEFAULT NULL,
  `graded_at`          DATETIME     NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_grade_submission_skill` (`submission_id`, `skill`),
  KEY `idx_grades_grader` (`grader_id`),
  CONSTRAINT `fk_grades_submission`
    FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`),
  CONSTRAINT `fk_grades_grader`
    FOREIGN KEY (`grader_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DỮ LIỆU MẪU
-- ============================================================================

-- ---- Người dùng (mật khẩu chung: 123456) -----------------------------------
INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `email`, `student_code`, `role`, `is_active`) VALUES
(1, 'admin',     '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Quản trị viên',  'admin@nhom1.test',     NULL,        'admin',   1),
(2, 'giangvien', '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Trần Thị Mai',   'giangvien@nhom1.test', NULL,        'teacher', 1),
(3, 'thisinh1',  '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Nguyễn Văn An',  'thisinh1@nhom1.test',  '725100001', 'student', 1),
(4, 'thisinh2',  '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Lê Thị Bình',    'thisinh2@nhom1.test',  '725100002', 'student', 1),
(5, 'thisinh3',  '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Phạm Quốc Cường','thisinh3@nhom1.test',  '725100003', 'student', 1);

-- ---- Câu hỏi: NGHE (câu 1-4, dùng chung 1 file audio) ----------------------
-- File audio mẫu: uploads/audio/sample_listening_1.mp3 (đặt tên bắt đầu bằng
-- "sample_" thì Git mới nhận). Nội dung bài nghe (đọc/thu âm lại để làm file):
--   Anna: Hi Tom, are you free this Saturday?
--   Tom:  I have football practice in the morning, but I'm free after lunch.
--   Anna: Great! Do you want to go to the new science museum?
--   Tom:  Sounds good, but it costs twelve dollars.
--   Anna: Don't worry, students get a discount. It's only eight dollars with a student card.
--   Tom:  Perfect. Let's meet at the bus station at two o'clock.
--   Anna: Okay. I'll bring some sandwiches for a picnic afterwards.
--   Tom:  Nice idea. See you on Saturday!
INSERT INTO `questions` (`id`, `skill`, `content`, `passage_text`, `audio_path`, `image_path`, `min_words`, `created_by`, `is_active`) VALUES
(1, 'listening', 'What is Tom doing on Saturday morning?',        NULL, 'uploads/audio/sample_listening_1.mp3', NULL, 0, 2, 1),
(2, 'listening', 'Where do Anna and Tom decide to go?',           NULL, 'uploads/audio/sample_listening_1.mp3', NULL, 0, 2, 1),
(3, 'listening', 'How much is the ticket with a student card?',   NULL, 'uploads/audio/sample_listening_1.mp3', NULL, 0, 2, 1),
(4, 'listening', 'What will Anna bring for the picnic?',          NULL, 'uploads/audio/sample_listening_1.mp3', NULL, 0, 2, 1);

-- ---- Câu hỏi: ĐỌC (câu 5-8, dùng chung 1 đoạn văn) -------------------------
INSERT INTO `questions` (`id`, `skill`, `content`, `passage_text`, `audio_path`, `image_path`, `min_words`, `created_by`, `is_active`) VALUES
(5, 'reading', 'How many students took part in the survey?',
 'Many teenagers today spend more time on their phones than with books. However, a recent survey of 500 students in Hanoi shows that reading is still popular. About 60 percent of the students read at least one book a month, mostly novels and comics. Teachers say that reading helps students improve their vocabulary and concentration. To encourage the habit, several schools have opened small libraries and organised weekly reading clubs. Students who joined these clubs said they felt more confident when speaking in class.',
 NULL, NULL, 0, 2, 1),
(6, 'reading', 'What do most students read?',
 'Many teenagers today spend more time on their phones than with books. However, a recent survey of 500 students in Hanoi shows that reading is still popular. About 60 percent of the students read at least one book a month, mostly novels and comics. Teachers say that reading helps students improve their vocabulary and concentration. To encourage the habit, several schools have opened small libraries and organised weekly reading clubs. Students who joined these clubs said they felt more confident when speaking in class.',
 NULL, NULL, 0, 2, 1),
(7, 'reading', 'According to teachers, what does reading help students improve?',
 'Many teenagers today spend more time on their phones than with books. However, a recent survey of 500 students in Hanoi shows that reading is still popular. About 60 percent of the students read at least one book a month, mostly novels and comics. Teachers say that reading helps students improve their vocabulary and concentration. To encourage the habit, several schools have opened small libraries and organised weekly reading clubs. Students who joined these clubs said they felt more confident when speaking in class.',
 NULL, NULL, 0, 2, 1),
(8, 'reading', 'How did students in the reading clubs feel?',
 'Many teenagers today spend more time on their phones than with books. However, a recent survey of 500 students in Hanoi shows that reading is still popular. About 60 percent of the students read at least one book a month, mostly novels and comics. Teachers say that reading helps students improve their vocabulary and concentration. To encourage the habit, several schools have opened small libraries and organised weekly reading clubs. Students who joined these clubs said they felt more confident when speaking in class.',
 NULL, NULL, 0, 2, 1);

-- ---- Câu hỏi: VIẾT (9) và NÓI (10) -----------------------------------------
INSERT INTO `questions` (`id`, `skill`, `content`, `passage_text`, `audio_path`, `image_path`, `min_words`, `created_by`, `is_active`) VALUES
(9,  'writing',  'Some people think that students should wear school uniforms, while others disagree. Write an essay of at least 120 words giving your opinion.', NULL, NULL, NULL, 120, 2, 1),
(10, 'speaking', 'Describe your favourite place in your city. You should say: where it is, what you can do there, and why you like it.',                          NULL, NULL, NULL, 0,   2, 1);

-- ---- Phương án trắc nghiệm (is_correct = 1 là đáp án đúng) -----------------
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`) VALUES
-- Câu 1 (đúng: B)
(1, 'A', 'Going to the museum', 0),
(1, 'B', 'Playing football', 1),
(1, 'C', 'Studying at home', 0),
(1, 'D', 'Visiting a friend', 0),
-- Câu 2 (đúng: A)
(2, 'A', 'The new science museum', 1),
(2, 'B', 'The cinema', 0),
(2, 'C', 'The football stadium', 0),
(2, 'D', 'The city park', 0),
-- Câu 3 (đúng: C)
(3, 'A', '12 dollars', 0),
(3, 'B', '10 dollars', 0),
(3, 'C', '8 dollars', 1),
(3, 'D', '6 dollars', 0),
-- Câu 4 (đúng: D)
(4, 'A', 'Some drinks', 0),
(4, 'B', 'The tickets', 0),
(4, 'C', 'A camera', 0),
(4, 'D', 'Some sandwiches', 1),
-- Câu 5 (đúng: B)
(5, 'A', '50 students', 0),
(5, 'B', '500 students', 1),
(5, 'C', '5,000 students', 0),
(5, 'D', '60 students', 0),
-- Câu 6 (đúng: C)
(6, 'A', 'Newspapers', 0),
(6, 'B', 'Textbooks', 0),
(6, 'C', 'Novels and comics', 1),
(6, 'D', 'Scientific magazines', 0),
-- Câu 7 (đúng: A)
(7, 'A', 'Vocabulary and concentration', 1),
(7, 'B', 'Sports skills', 0),
(7, 'C', 'Cooking skills', 0),
(7, 'D', 'Typing speed', 0),
-- Câu 8 (đúng: D)
(8, 'A', 'More tired', 0),
(8, 'B', 'Less interested', 0),
(8, 'C', 'More worried', 0),
(8, 'D', 'More confident when speaking in class', 1);

-- ---- Đề thi mẫu đủ 4 kỹ năng -------------------------------------------------
INSERT INTO `exams` (`id`, `title`, `description`, `duration_minutes`, `created_by`) VALUES
(1, 'Đề thi thử Tiếng Anh tổng hợp - Mẫu 01',
    'Đề mẫu gồm 4 kỹ năng: Nghe (4 câu), Đọc (4 câu), Viết (1 bài luận), Nói (1 câu hỏi). Nghe và Đọc mỗi phần 10 điểm; Viết và Nói chấm theo 4 tiêu chí, tối đa 10 điểm.',
    90, 2);

INSERT INTO `exam_questions` (`exam_id`, `question_id`, `question_order`, `points`) VALUES
(1, 1,  1,  2.50),
(1, 2,  2,  2.50),
(1, 3,  3,  2.50),
(1, 4,  4,  2.50),
(1, 5,  5,  2.50),
(1, 6,  6,  2.50),
(1, 7,  7,  2.50),
(1, 8,  8,  2.50),
(1, 9,  9, 10.00),
(1, 10, 10, 10.00);

-- ---- Ca thi mẫu: luôn ở trạng thái "đang mở" để chạy thử ngay --------------
INSERT INTO `exam_sessions` (`id`, `exam_id`, `session_name`, `room_name`, `start_time`, `end_time`) VALUES
(1, 1, 'Ca thi thử số 1', 'Phòng máy A101', '2026-01-01 00:00:00', '2036-12-31 23:59:59');

-- ---- Gán 3 thí sinh vào ca thi (mã dự thi) ----------------------------------
INSERT INTO `registrations` (`id`, `session_id`, `user_id`, `exam_code`) VALUES
(1, 1, 3, 'SBD001'),
(2, 1, 4, 'SBD002'),
(3, 1, 5, 'SBD003');
