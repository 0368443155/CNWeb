CREATE DATABASE IF NOT EXISTS `nhom1`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `nhom1`;

SET NAMES utf8mb4;
SET time_zone = '+07:00';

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

CREATE TABLE `exam_sessions` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id`      INT UNSIGNED NOT NULL,
  `session_name` VARCHAR(120) NOT NULL,
  `room_name`    VARCHAR(50)  NOT NULL,
  `start_time`      DATETIME     NOT NULL,
  `end_time`        DATETIME     NOT NULL,
  `shuffle_options` TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_exam` (`exam_id`),
  CONSTRAINT `fk_sessions_exam`
    FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `chk_session_time` CHECK (`end_time` > `start_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `email`, `student_code`, `role`, `is_active`) VALUES
(1, 'admin',      '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Quản trị viên',   'admin@nhom1.test',      NULL,        'admin',   1),
(2, 'giangvien',  '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Trần Thị Mai',    'giangvien@nhom1.test',  NULL,        'teacher', 1),
(3, 'thisinh1',   '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Nguyễn Văn An',   'thisinh1@nhom1.test',   '725100001', 'student', 1),
(4, 'thisinh2',   '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Lê Thị Bình',     'thisinh2@nhom1.test',   '725100002', 'student', 1),
(5, 'thisinh3',   '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Phạm Quốc Cường', 'thisinh3@nhom1.test',   '725100003', 'student', 1),
(6, 'giangvien2', '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Lê Văn Hùng',     'giangvien2@nhom1.test', NULL,        'teacher', 1),
(7, 'thisinh4',   '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Hoàng Thị Dung',  'thisinh4@nhom1.test',   '725100004', 'student', 1),
(8, 'thisinh5',   '$2y$10$fnHtKhl5/S9ZLrmzoZzJHuMKWGpuWXR3BErORAMWFEhdx9f7dQEk2', 'Vũ Minh Em',      'thisinh5@nhom1.test',   '725100005', 'student', 0);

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

INSERT INTO `exams` (`id`, `title`, `description`, `duration_minutes`, `created_by`) VALUES
(1, 'Đề thi thử Tiếng Anh tổng hợp - Mẫu 01',
    'Đề mẫu gồm 4 kỹ năng: Nghe (4 câu), Đọc (4 câu), Viết (1 bài luận), Nói (1 câu hỏi). Nghe và Đọc mỗi phần 10 điểm; Viết và Nói chấm theo 4 tiêu chí, tối đa 10 điểm.',
    90, 2),
(2, 'Đề thi thử Đọc - Viết - Nói - Mẫu 02',
    'Đề rút gọn gồm Đọc (2 câu), Viết (1 email), Nói (1 câu hỏi). Không có phần Nghe.',
    60, 6);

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

INSERT INTO `exam_sessions` (`id`, `exam_id`, `session_name`, `room_name`, `start_time`, `end_time`, `shuffle_options`) VALUES
(1, 1, 'Ca thi thử số 1 (đang mở)',        'Phòng máy A101', '2026-01-01 00:00:00', '2036-12-31 23:59:59', 1),
(2, 1, 'Ca thi thử số 2 (đã kết thúc)',    'Phòng máy A102', '2026-11-20 08:00:00', '2026-11-20 09:30:00', 0),
(3, 2, 'Ca thi thử số 3 (sắp diễn ra)',    'Phòng máy B201', '2027-01-15 08:00:00', '2027-01-15 09:00:00', 1);

INSERT INTO `registrations` (`id`, `session_id`, `user_id`, `exam_code`) VALUES
(1, 1, 3, 'SBD001'),
(2, 1, 4, 'SBD002'),
(3, 1, 5, 'SBD003'),
(4, 2, 3, 'SBD004'),
(5, 2, 4, 'SBD005'),
(6, 2, 5, 'SBD006'),
(7, 3, 7, 'SBD007'),
(8, 3, 3, 'SBD008');

INSERT INTO `submissions` (`id`, `registration_id`, `started_at`, `submitted_at`, `status`, `listening_score`, `reading_score`) VALUES
(1, 4, '2026-11-20 08:02:10', '2026-11-20 09:21:45', 'submitted',   7.50, 10.00),
(2, 5, '2026-11-20 08:03:30', '2026-11-20 09:25:12', 'submitted',   5.00,  7.50),
(3, 6, '2026-11-20 08:05:00', NULL,                  'in_progress', NULL,  NULL);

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

INSERT INTO `grades` (`submission_id`, `skill`, `grader_id`, `score_task`, `score_organization`, `score_vocabulary`, `score_grammar`, `total_score`, `comment`) VALUES
(1, 'writing',  2, 2.00, 2.00, 1.50, 2.00, 7.50, 'Bố cục rõ ràng, lập luận đủ ý. Cần dùng thêm từ nối và đa dạng cấu trúc câu.'),
(1, 'speaking', 2, 2.00, 1.50, 2.00, 1.50, 7.00, 'Phát âm rõ, nói trôi chảy. Cần mở rộng ý và dùng từ vựng phong phú hơn.');

UPDATE questions SET part = 2, group_key = 'L2-01' WHERE id IN (1, 2, 3, 4);
UPDATE questions SET part = 1, group_key = 'R-01'  WHERE id IN (5, 6, 7, 8);
UPDATE questions SET part = 1, group_key = 'R-02'  WHERE id IN (11, 12);
UPDATE questions SET part = 1 WHERE id = 13;
UPDATE questions SET part = 2 WHERE id = 9;
UPDATE questions SET part = 3 WHERE id IN (10, 14);

INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 1, NULL, 'Where is the woman going this afternoon?', NULL, 'uploads/audio/sample_listening_p1_01.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'To the bank', 0), (@q, 'B', 'To the post office', 1), (@q, 'C', 'To the library', 0), (@q, 'D', 'To the dentist', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 1, NULL, 'What time does the train to Hai Phong leave?', NULL, 'uploads/audio/sample_listening_p1_02.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', '7:15', 0), (@q, 'B', '7:50', 0), (@q, 'C', '8:15', 1), (@q, 'D', '8:50', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 1, NULL, 'What does the man want to order?', NULL, 'uploads/audio/sample_listening_p1_03.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'A cup of tea', 0), (@q, 'B', 'An orange juice', 0), (@q, 'C', 'A coffee with milk', 1), (@q, 'D', 'A bottle of water', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 1, NULL, 'How will the girl get to school tomorrow?', NULL, 'uploads/audio/sample_listening_p1_04.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'By bus', 1), (@q, 'B', 'By bike', 0), (@q, 'C', 'On foot', 0), (@q, 'D', 'By car', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 1, NULL, 'What is the weather going to be like at the weekend?', NULL, 'uploads/audio/sample_listening_p1_05.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Sunny and hot', 0), (@q, 'B', 'Cold and windy', 0), (@q, 'C', 'Rainy', 1), (@q, 'D', 'Cloudy but warm', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 1, NULL, 'Why is the man late for the meeting?', NULL, 'uploads/audio/sample_listening_p1_06.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'He missed the bus', 0), (@q, 'B', 'His car broke down', 0), (@q, 'C', 'He got up late', 0), (@q, 'D', 'There was a traffic jam', 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 1, NULL, 'How much does the woman pay for the shoes?', NULL, 'uploads/audio/sample_listening_p1_07.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', '35 dollars', 0), (@q, 'B', '45 dollars', 1), (@q, 'C', '50 dollars', 0), (@q, 'D', '55 dollars', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 1, NULL, 'Which room is the English class in today?', NULL, 'uploads/audio/sample_listening_p1_08.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Room 101', 0), (@q, 'B', 'Room 110', 0), (@q, 'C', 'Room 201', 0), (@q, 'D', 'Room 210', 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 1, NULL, 'What does the boy want for his birthday?', NULL, 'uploads/audio/sample_listening_p1_09.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'A new phone', 0), (@q, 'B', 'A football', 0), (@q, 'C', 'A guitar', 1), (@q, 'D', 'Some books', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 1, NULL, 'When will the shop open again?', NULL, 'uploads/audio/sample_listening_p1_10.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'On Monday', 1), (@q, 'B', 'On Tuesday', 0), (@q, 'C', 'On Wednesday', 0), (@q, 'D', 'On Thursday', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-02', 'What are the two friends planning?', NULL, 'uploads/audio/sample_listening_l2_02.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'A birthday party', 0), (@q, 'B', 'A camping trip', 1), (@q, 'C', 'A shopping day', 0), (@q, 'D', 'A cooking class', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-02', 'When will they leave?', NULL, 'uploads/audio/sample_listening_l2_02.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Friday evening', 0), (@q, 'B', 'Saturday morning', 1), (@q, 'C', 'Saturday afternoon', 0), (@q, 'D', 'Sunday morning', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-02', 'What does Lan need to buy?', NULL, 'uploads/audio/sample_listening_l2_02.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'A tent', 0), (@q, 'B', 'A torch', 0), (@q, 'C', 'Some food', 1), (@q, 'D', 'A map', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-02', 'How will they travel?', NULL, 'uploads/audio/sample_listening_l2_02.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'By train', 0), (@q, 'B', 'By coach', 0), (@q, 'C', 'By motorbike', 0), (@q, 'D', 'By car', 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-03', 'Where does the conversation take place?', NULL, 'uploads/audio/sample_listening_l2_03.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'At a hotel', 1), (@q, 'B', 'At a hospital', 0), (@q, 'C', 'At an airport', 0), (@q, 'D', 'At a restaurant', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-03', 'How many nights does the man want to stay?', NULL, 'uploads/audio/sample_listening_l2_03.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'One', 0), (@q, 'B', 'Two', 0), (@q, 'C', 'Three', 1), (@q, 'D', 'Four', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-03', 'What kind of room does he ask for?', NULL, 'uploads/audio/sample_listening_l2_03.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'A single room', 0), (@q, 'B', 'A double room', 0), (@q, 'C', 'A room with a sea view', 1), (@q, 'D', 'A family room', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-03', 'What is included in the price?', NULL, 'uploads/audio/sample_listening_l2_03.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Breakfast', 1), (@q, 'B', 'Dinner', 0), (@q, 'C', 'Airport transfer', 0), (@q, 'D', 'Laundry', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-04', 'What is the student''s problem?', NULL, 'uploads/audio/sample_listening_l2_04.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'She lost her bag', 0), (@q, 'B', 'She cannot find a book', 0), (@q, 'C', 'She missed a lesson', 0), (@q, 'D', 'She forgot her password', 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-04', 'Who does she talk to?', NULL, 'uploads/audio/sample_listening_l2_04.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Her teacher', 0), (@q, 'B', 'A librarian', 0), (@q, 'C', 'An IT staff member', 1), (@q, 'D', 'Her classmate', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-04', 'What must she show?', NULL, 'uploads/audio/sample_listening_l2_04.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Her student card', 1), (@q, 'B', 'Her passport', 0), (@q, 'C', 'Her timetable', 0), (@q, 'D', 'Her phone', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 2, 'L2-04', 'When can she use the system again?', NULL, 'uploads/audio/sample_listening_l2_04.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Immediately', 0), (@q, 'B', 'In ten minutes', 1), (@q, 'C', 'In one hour', 0), (@q, 'D', 'Tomorrow', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-01', 'What is the talk mainly about?', NULL, 'uploads/audio/sample_listening_l3_01.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Healthy sleep habits', 1), (@q, 'B', 'Learning languages', 0), (@q, 'C', 'Saving money', 0), (@q, 'D', 'Using social media', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-01', 'How many hours of sleep do teenagers need?', NULL, 'uploads/audio/sample_listening_l3_01.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', '5 to 6', 0), (@q, 'B', '6 to 7', 0), (@q, 'C', '8 to 10', 1), (@q, 'D', '10 to 12', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-01', 'What should people avoid before bed?', NULL, 'uploads/audio/sample_listening_l3_01.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Reading books', 0), (@q, 'B', 'Using phones', 1), (@q, 'C', 'Drinking water', 0), (@q, 'D', 'Listening to music', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-01', 'According to the speaker, poor sleep can affect', NULL, 'uploads/audio/sample_listening_l3_01.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'memory', 1), (@q, 'B', 'height', 0), (@q, 'C', 'eyesight', 0), (@q, 'D', 'hair', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-01', 'What does the speaker suggest at the end?', NULL, 'uploads/audio/sample_listening_l3_01.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Sleeping in the afternoon', 0), (@q, 'B', 'Going to bed at the same time every day', 1), (@q, 'C', 'Drinking coffee in the morning', 0), (@q, 'D', 'Exercising late at night', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-02', 'What is the lecture about?', NULL, 'uploads/audio/sample_listening_l3_02.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Plastic pollution', 1), (@q, 'B', 'Forest fires', 0), (@q, 'C', 'Air pollution', 0), (@q, 'D', 'Water shortage', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-02', 'How long can a plastic bottle last?', NULL, 'uploads/audio/sample_listening_l3_02.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', '10 years', 0), (@q, 'B', '50 years', 0), (@q, 'C', '100 years', 0), (@q, 'D', '450 years', 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-02', 'Where does most plastic waste end up?', NULL, 'uploads/audio/sample_listening_l3_02.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'In the oceans', 1), (@q, 'B', 'In factories', 0), (@q, 'C', 'In schools', 0), (@q, 'D', 'In the mountains', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-02', 'What can students do, according to the speaker?', NULL, 'uploads/audio/sample_listening_l3_02.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Buy more bottles', 0), (@q, 'B', 'Bring their own bags and bottles', 1), (@q, 'C', 'Stop eating fish', 0), (@q, 'D', 'Use paper plates only', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-02', 'What is the speaker''s attitude?', NULL, 'uploads/audio/sample_listening_l3_02.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Hopeful', 1), (@q, 'B', 'Angry', 0), (@q, 'C', 'Bored', 0), (@q, 'D', 'Confused', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-03', 'Who is the speaker?', NULL, 'uploads/audio/sample_listening_l3_03.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'A doctor', 0), (@q, 'B', 'A tour guide', 1), (@q, 'C', 'A teacher', 0), (@q, 'D', 'A shop assistant', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-03', 'When was the old town built?', NULL, 'uploads/audio/sample_listening_l3_03.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'In the 15th century', 0), (@q, 'B', 'In the 16th century', 1), (@q, 'C', 'In the 18th century', 0), (@q, 'D', 'In the 19th century', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-03', 'What is the town famous for?', NULL, 'uploads/audio/sample_listening_l3_03.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Its lanterns', 1), (@q, 'B', 'Its beaches', 0), (@q, 'C', 'Its mountains', 0), (@q, 'D', 'Its universities', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-03', 'What are visitors asked not to do?', NULL, 'uploads/audio/sample_listening_l3_03.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Take photos', 0), (@q, 'B', 'Touch the old walls', 1), (@q, 'C', 'Buy souvenirs', 0), (@q, 'D', 'Eat local food', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-03', 'Where will the group meet at the end?', NULL, 'uploads/audio/sample_listening_l3_03.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'At the bridge', 1), (@q, 'B', 'At the market', 0), (@q, 'C', 'At the bus station', 0), (@q, 'D', 'At the hotel', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-04', 'What is the main topic of the talk?', NULL, 'uploads/audio/sample_listening_l3_04.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Working from home', 1), (@q, 'B', 'Choosing a university', 0), (@q, 'C', 'Starting a business', 0), (@q, 'D', 'Finding a part-time job', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-04', 'What is one advantage mentioned?', NULL, 'uploads/audio/sample_listening_l3_04.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Higher salary', 0), (@q, 'B', 'No travel time', 1), (@q, 'C', 'More meetings', 0), (@q, 'D', 'Free lunch', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-04', 'What is one disadvantage mentioned?', NULL, 'uploads/audio/sample_listening_l3_04.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Feeling lonely', 1), (@q, 'B', 'Long journeys', 0), (@q, 'C', 'Expensive food', 0), (@q, 'D', 'Noisy offices', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-04', 'What does the speaker advise?', NULL, 'uploads/audio/sample_listening_l3_04.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Work in bed', 0), (@q, 'B', 'Have a fixed working space', 1), (@q, 'C', 'Work at night only', 0), (@q, 'D', 'Never take breaks', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('listening', 3, 'L3-04', 'How many companies in the survey allow working from home?', NULL, 'uploads/audio/sample_listening_l3_04.mp3', NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'One in ten', 0), (@q, 'B', 'One in five', 0), (@q, 'C', 'Half', 1), (@q, 'D', 'Most', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-03', 'When was coffee brought to Vietnam?', 'Coffee is one of the most popular drinks in Vietnam. The plant was brought to the country by the French in 1857, and today Vietnam is the second largest coffee producer in the world, after Brazil. Most Vietnamese coffee is Robusta, which has a strong and slightly bitter taste. It grows well in the Central Highlands, where the soil is rich and the weather is warm. Vietnamese people usually drink coffee with condensed milk, either hot or with ice. In recent years, egg coffee, a mix of coffee, egg yolk and sugar, has become famous among tourists in Hanoi. Coffee shops are also important social places. Young people meet friends there, students study, and office workers hold small meetings. However, farmers often earn little money because prices change a lot, so many of them now grow other plants as well.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'In 1757', 0), (@q, 'B', 'In 1857', 1), (@q, 'C', 'In 1875', 0), (@q, 'D', 'In 1957', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-03', 'Which country produces more coffee than Vietnam?', 'Coffee is one of the most popular drinks in Vietnam. The plant was brought to the country by the French in 1857, and today Vietnam is the second largest coffee producer in the world, after Brazil. Most Vietnamese coffee is Robusta, which has a strong and slightly bitter taste. It grows well in the Central Highlands, where the soil is rich and the weather is warm. Vietnamese people usually drink coffee with condensed milk, either hot or with ice. In recent years, egg coffee, a mix of coffee, egg yolk and sugar, has become famous among tourists in Hanoi. Coffee shops are also important social places. Young people meet friends there, students study, and office workers hold small meetings. However, farmers often earn little money because prices change a lot, so many of them now grow other plants as well.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Brazil', 1), (@q, 'B', 'France', 0), (@q, 'C', 'Colombia', 0), (@q, 'D', 'Ethiopia', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-03', 'What kind of coffee is most common in Vietnam?', 'Coffee is one of the most popular drinks in Vietnam. The plant was brought to the country by the French in 1857, and today Vietnam is the second largest coffee producer in the world, after Brazil. Most Vietnamese coffee is Robusta, which has a strong and slightly bitter taste. It grows well in the Central Highlands, where the soil is rich and the weather is warm. Vietnamese people usually drink coffee with condensed milk, either hot or with ice. In recent years, egg coffee, a mix of coffee, egg yolk and sugar, has become famous among tourists in Hanoi. Coffee shops are also important social places. Young people meet friends there, students study, and office workers hold small meetings. However, farmers often earn little money because prices change a lot, so many of them now grow other plants as well.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Arabica', 0), (@q, 'B', 'Robusta', 1), (@q, 'C', 'Liberica', 0), (@q, 'D', 'Mocha', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-03', 'How is Robusta described?', 'Coffee is one of the most popular drinks in Vietnam. The plant was brought to the country by the French in 1857, and today Vietnam is the second largest coffee producer in the world, after Brazil. Most Vietnamese coffee is Robusta, which has a strong and slightly bitter taste. It grows well in the Central Highlands, where the soil is rich and the weather is warm. Vietnamese people usually drink coffee with condensed milk, either hot or with ice. In recent years, egg coffee, a mix of coffee, egg yolk and sugar, has become famous among tourists in Hanoi. Coffee shops are also important social places. Young people meet friends there, students study, and office workers hold small meetings. However, farmers often earn little money because prices change a lot, so many of them now grow other plants as well.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Sweet and light', 0), (@q, 'B', 'Strong and slightly bitter', 1), (@q, 'C', 'Sour and fruity', 0), (@q, 'D', 'Weak and smooth', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-03', 'Where does coffee grow well in Vietnam?', 'Coffee is one of the most popular drinks in Vietnam. The plant was brought to the country by the French in 1857, and today Vietnam is the second largest coffee producer in the world, after Brazil. Most Vietnamese coffee is Robusta, which has a strong and slightly bitter taste. It grows well in the Central Highlands, where the soil is rich and the weather is warm. Vietnamese people usually drink coffee with condensed milk, either hot or with ice. In recent years, egg coffee, a mix of coffee, egg yolk and sugar, has become famous among tourists in Hanoi. Coffee shops are also important social places. Young people meet friends there, students study, and office workers hold small meetings. However, farmers often earn little money because prices change a lot, so many of them now grow other plants as well.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'The Mekong Delta', 0), (@q, 'B', 'The Red River Delta', 0), (@q, 'C', 'The Central Highlands', 1), (@q, 'D', 'The northern mountains', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-03', 'What do Vietnamese people often add to coffee?', 'Coffee is one of the most popular drinks in Vietnam. The plant was brought to the country by the French in 1857, and today Vietnam is the second largest coffee producer in the world, after Brazil. Most Vietnamese coffee is Robusta, which has a strong and slightly bitter taste. It grows well in the Central Highlands, where the soil is rich and the weather is warm. Vietnamese people usually drink coffee with condensed milk, either hot or with ice. In recent years, egg coffee, a mix of coffee, egg yolk and sugar, has become famous among tourists in Hanoi. Coffee shops are also important social places. Young people meet friends there, students study, and office workers hold small meetings. However, farmers often earn little money because prices change a lot, so many of them now grow other plants as well.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Honey', 0), (@q, 'B', 'Fresh cream', 0), (@q, 'C', 'Condensed milk', 1), (@q, 'D', 'Salt', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-03', 'Egg coffee is popular among tourists in', 'Coffee is one of the most popular drinks in Vietnam. The plant was brought to the country by the French in 1857, and today Vietnam is the second largest coffee producer in the world, after Brazil. Most Vietnamese coffee is Robusta, which has a strong and slightly bitter taste. It grows well in the Central Highlands, where the soil is rich and the weather is warm. Vietnamese people usually drink coffee with condensed milk, either hot or with ice. In recent years, egg coffee, a mix of coffee, egg yolk and sugar, has become famous among tourists in Hanoi. Coffee shops are also important social places. Young people meet friends there, students study, and office workers hold small meetings. However, farmers often earn little money because prices change a lot, so many of them now grow other plants as well.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Hue', 0), (@q, 'B', 'Da Nang', 0), (@q, 'C', 'Hanoi', 1), (@q, 'D', 'Ho Chi Minh City', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-03', 'According to the passage, coffee shops are places where people', 'Coffee is one of the most popular drinks in Vietnam. The plant was brought to the country by the French in 1857, and today Vietnam is the second largest coffee producer in the world, after Brazil. Most Vietnamese coffee is Robusta, which has a strong and slightly bitter taste. It grows well in the Central Highlands, where the soil is rich and the weather is warm. Vietnamese people usually drink coffee with condensed milk, either hot or with ice. In recent years, egg coffee, a mix of coffee, egg yolk and sugar, has become famous among tourists in Hanoi. Coffee shops are also important social places. Young people meet friends there, students study, and office workers hold small meetings. However, farmers often earn little money because prices change a lot, so many of them now grow other plants as well.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'only buy coffee beans', 0), (@q, 'B', 'meet, study and work', 1), (@q, 'C', 'learn to grow coffee', 0), (@q, 'D', 'sell egg yolks', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-03', 'Why do coffee farmers often earn little money?', 'Coffee is one of the most popular drinks in Vietnam. The plant was brought to the country by the French in 1857, and today Vietnam is the second largest coffee producer in the world, after Brazil. Most Vietnamese coffee is Robusta, which has a strong and slightly bitter taste. It grows well in the Central Highlands, where the soil is rich and the weather is warm. Vietnamese people usually drink coffee with condensed milk, either hot or with ice. In recent years, egg coffee, a mix of coffee, egg yolk and sugar, has become famous among tourists in Hanoi. Coffee shops are also important social places. Young people meet friends there, students study, and office workers hold small meetings. However, farmers often earn little money because prices change a lot, so many of them now grow other plants as well.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Because prices change a lot', 1), (@q, 'B', 'Because nobody drinks coffee', 0), (@q, 'C', 'Because the soil is poor', 0), (@q, 'D', 'Because it is too cold', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-03', 'The word ''them'' in the last sentence refers to', 'Coffee is one of the most popular drinks in Vietnam. The plant was brought to the country by the French in 1857, and today Vietnam is the second largest coffee producer in the world, after Brazil. Most Vietnamese coffee is Robusta, which has a strong and slightly bitter taste. It grows well in the Central Highlands, where the soil is rich and the weather is warm. Vietnamese people usually drink coffee with condensed milk, either hot or with ice. In recent years, egg coffee, a mix of coffee, egg yolk and sugar, has become famous among tourists in Hanoi. Coffee shops are also important social places. Young people meet friends there, students study, and office workers hold small meetings. However, farmers often earn little money because prices change a lot, so many of them now grow other plants as well.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'prices', 0), (@q, 'B', 'farmers', 1), (@q, 'C', 'plants', 0), (@q, 'D', 'coffee shops', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-04', 'What is the passage mainly about?', 'Online learning has grown quickly in the last few years. Many universities now offer courses that students can take from home using a computer or a phone. One big advantage is flexibility: learners can watch lessons at any time and repeat difficult parts as many times as they need. Online courses are also often cheaper because students do not have to pay for transport or accommodation. However, online learning is not easy for everyone. Some students find it hard to stay motivated without a teacher in the room, and others feel lonely because they rarely meet classmates. A good internet connection is also necessary, which can be a problem in rural areas. Experts say the best solution may be blended learning, which mixes online lessons with face-to-face classes. In this way, students enjoy the freedom of online study but still get support and contact with other people.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'The history of universities', 0), (@q, 'B', 'Online learning', 1), (@q, 'C', 'Computer games', 0), (@q, 'D', 'Life in rural areas', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-04', 'According to the passage, online courses can be taken', 'Online learning has grown quickly in the last few years. Many universities now offer courses that students can take from home using a computer or a phone. One big advantage is flexibility: learners can watch lessons at any time and repeat difficult parts as many times as they need. Online courses are also often cheaper because students do not have to pay for transport or accommodation. However, online learning is not easy for everyone. Some students find it hard to stay motivated without a teacher in the room, and others feel lonely because they rarely meet classmates. A good internet connection is also necessary, which can be a problem in rural areas. Experts say the best solution may be blended learning, which mixes online lessons with face-to-face classes. In this way, students enjoy the freedom of online study but still get support and contact with other people.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'only at school', 0), (@q, 'B', 'from home', 1), (@q, 'C', 'only at night', 0), (@q, 'D', 'only on computers', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-04', 'What is one advantage of online learning?', 'Online learning has grown quickly in the last few years. Many universities now offer courses that students can take from home using a computer or a phone. One big advantage is flexibility: learners can watch lessons at any time and repeat difficult parts as many times as they need. Online courses are also often cheaper because students do not have to pay for transport or accommodation. However, online learning is not easy for everyone. Some students find it hard to stay motivated without a teacher in the room, and others feel lonely because they rarely meet classmates. A good internet connection is also necessary, which can be a problem in rural areas. Experts say the best solution may be blended learning, which mixes online lessons with face-to-face classes. In this way, students enjoy the freedom of online study but still get support and contact with other people.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Flexibility', 1), (@q, 'B', 'Free meals', 0), (@q, 'C', 'Shorter courses', 0), (@q, 'D', 'No exams', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-04', 'Why are online courses often cheaper?', 'Online learning has grown quickly in the last few years. Many universities now offer courses that students can take from home using a computer or a phone. One big advantage is flexibility: learners can watch lessons at any time and repeat difficult parts as many times as they need. Online courses are also often cheaper because students do not have to pay for transport or accommodation. However, online learning is not easy for everyone. Some students find it hard to stay motivated without a teacher in the room, and others feel lonely because they rarely meet classmates. A good internet connection is also necessary, which can be a problem in rural areas. Experts say the best solution may be blended learning, which mixes online lessons with face-to-face classes. In this way, students enjoy the freedom of online study but still get support and contact with other people.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Teachers earn less', 0), (@q, 'B', 'Students do not pay for transport or accommodation', 1), (@q, 'C', 'Books are free', 0), (@q, 'D', 'Lessons are shorter', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-04', 'What problem do some online learners have?', 'Online learning has grown quickly in the last few years. Many universities now offer courses that students can take from home using a computer or a phone. One big advantage is flexibility: learners can watch lessons at any time and repeat difficult parts as many times as they need. Online courses are also often cheaper because students do not have to pay for transport or accommodation. However, online learning is not easy for everyone. Some students find it hard to stay motivated without a teacher in the room, and others feel lonely because they rarely meet classmates. A good internet connection is also necessary, which can be a problem in rural areas. Experts say the best solution may be blended learning, which mixes online lessons with face-to-face classes. In this way, students enjoy the freedom of online study but still get support and contact with other people.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Too many classmates', 0), (@q, 'B', 'Staying motivated', 1), (@q, 'C', 'Too much homework', 0), (@q, 'D', 'Expensive computers', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-04', 'Why do some online students feel lonely?', 'Online learning has grown quickly in the last few years. Many universities now offer courses that students can take from home using a computer or a phone. One big advantage is flexibility: learners can watch lessons at any time and repeat difficult parts as many times as they need. Online courses are also often cheaper because students do not have to pay for transport or accommodation. However, online learning is not easy for everyone. Some students find it hard to stay motivated without a teacher in the room, and others feel lonely because they rarely meet classmates. A good internet connection is also necessary, which can be a problem in rural areas. Experts say the best solution may be blended learning, which mixes online lessons with face-to-face classes. In this way, students enjoy the freedom of online study but still get support and contact with other people.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'They live alone', 0), (@q, 'B', 'They rarely meet classmates', 1), (@q, 'C', 'They have no family', 0), (@q, 'D', 'They study at night', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-04', 'What is necessary for online learning?', 'Online learning has grown quickly in the last few years. Many universities now offer courses that students can take from home using a computer or a phone. One big advantage is flexibility: learners can watch lessons at any time and repeat difficult parts as many times as they need. Online courses are also often cheaper because students do not have to pay for transport or accommodation. However, online learning is not easy for everyone. Some students find it hard to stay motivated without a teacher in the room, and others feel lonely because they rarely meet classmates. A good internet connection is also necessary, which can be a problem in rural areas. Experts say the best solution may be blended learning, which mixes online lessons with face-to-face classes. In this way, students enjoy the freedom of online study but still get support and contact with other people.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'A car', 0), (@q, 'B', 'A good internet connection', 1), (@q, 'C', 'A large house', 0), (@q, 'D', 'A printer', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-04', 'Where can internet connection be a problem?', 'Online learning has grown quickly in the last few years. Many universities now offer courses that students can take from home using a computer or a phone. One big advantage is flexibility: learners can watch lessons at any time and repeat difficult parts as many times as they need. Online courses are also often cheaper because students do not have to pay for transport or accommodation. However, online learning is not easy for everyone. Some students find it hard to stay motivated without a teacher in the room, and others feel lonely because they rarely meet classmates. A good internet connection is also necessary, which can be a problem in rural areas. Experts say the best solution may be blended learning, which mixes online lessons with face-to-face classes. In this way, students enjoy the freedom of online study but still get support and contact with other people.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'In big cities', 0), (@q, 'B', 'In universities', 0), (@q, 'C', 'In rural areas', 1), (@q, 'D', 'In libraries', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-04', 'What is blended learning?', 'Online learning has grown quickly in the last few years. Many universities now offer courses that students can take from home using a computer or a phone. One big advantage is flexibility: learners can watch lessons at any time and repeat difficult parts as many times as they need. Online courses are also often cheaper because students do not have to pay for transport or accommodation. However, online learning is not easy for everyone. Some students find it hard to stay motivated without a teacher in the room, and others feel lonely because they rarely meet classmates. A good internet connection is also necessary, which can be a problem in rural areas. Experts say the best solution may be blended learning, which mixes online lessons with face-to-face classes. In this way, students enjoy the freedom of online study but still get support and contact with other people.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Only online lessons', 0), (@q, 'B', 'Only face-to-face classes', 0), (@q, 'C', 'A mix of online and face-to-face lessons', 1), (@q, 'D', 'Learning with music', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-04', 'The word ''freedom'' in the last sentence is closest in meaning to', 'Online learning has grown quickly in the last few years. Many universities now offer courses that students can take from home using a computer or a phone. One big advantage is flexibility: learners can watch lessons at any time and repeat difficult parts as many times as they need. Online courses are also often cheaper because students do not have to pay for transport or accommodation. However, online learning is not easy for everyone. Some students find it hard to stay motivated without a teacher in the room, and others feel lonely because they rarely meet classmates. A good internet connection is also necessary, which can be a problem in rural areas. Experts say the best solution may be blended learning, which mixes online lessons with face-to-face classes. In this way, students enjoy the freedom of online study but still get support and contact with other people.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'cost', 0), (@q, 'B', 'liberty', 1), (@q, 'C', 'difficulty', 0), (@q, 'D', 'pressure', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-05', 'Where is Ha Long Bay?', 'Ha Long Bay, in Quang Ninh Province, is one of the most beautiful places in Vietnam. It has nearly 2,000 limestone islands of different shapes and sizes, many of which are covered with green forests. In 1994, UNESCO recognised Ha Long Bay as a World Heritage Site. Every year, millions of visitors come to the bay to enjoy the scenery, visit caves and swim at small beaches. The most famous cave is Sung Sot, which means ''Surprise Cave'' in English. Visitors can stay overnight on cruise boats, where they can try kayaking and cook local seafood. However, the large number of tourists has caused some problems, such as rubbish in the water and noise from boats. The local government has introduced rules to protect the bay, for example banning plastic bags on boats and limiting the number of boats in some areas.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'In Quang Ninh Province', 1), (@q, 'B', 'In Quang Nam Province', 0), (@q, 'C', 'In Ninh Binh Province', 0), (@q, 'D', 'In Khanh Hoa Province', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-05', 'About how many islands are there in Ha Long Bay?', 'Ha Long Bay, in Quang Ninh Province, is one of the most beautiful places in Vietnam. It has nearly 2,000 limestone islands of different shapes and sizes, many of which are covered with green forests. In 1994, UNESCO recognised Ha Long Bay as a World Heritage Site. Every year, millions of visitors come to the bay to enjoy the scenery, visit caves and swim at small beaches. The most famous cave is Sung Sot, which means ''Surprise Cave'' in English. Visitors can stay overnight on cruise boats, where they can try kayaking and cook local seafood. However, the large number of tourists has caused some problems, such as rubbish in the water and noise from boats. The local government has introduced rules to protect the bay, for example banning plastic bags on boats and limiting the number of boats in some areas.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', '200', 0), (@q, 'B', '1,000', 0), (@q, 'C', '2,000', 1), (@q, 'D', '20,000', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-05', 'What are the islands made of?', 'Ha Long Bay, in Quang Ninh Province, is one of the most beautiful places in Vietnam. It has nearly 2,000 limestone islands of different shapes and sizes, many of which are covered with green forests. In 1994, UNESCO recognised Ha Long Bay as a World Heritage Site. Every year, millions of visitors come to the bay to enjoy the scenery, visit caves and swim at small beaches. The most famous cave is Sung Sot, which means ''Surprise Cave'' in English. Visitors can stay overnight on cruise boats, where they can try kayaking and cook local seafood. However, the large number of tourists has caused some problems, such as rubbish in the water and noise from boats. The local government has introduced rules to protect the bay, for example banning plastic bags on boats and limiting the number of boats in some areas.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Sand', 0), (@q, 'B', 'Limestone', 1), (@q, 'C', 'Granite', 0), (@q, 'D', 'Coral', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-05', 'When did UNESCO recognise Ha Long Bay?', 'Ha Long Bay, in Quang Ninh Province, is one of the most beautiful places in Vietnam. It has nearly 2,000 limestone islands of different shapes and sizes, many of which are covered with green forests. In 1994, UNESCO recognised Ha Long Bay as a World Heritage Site. Every year, millions of visitors come to the bay to enjoy the scenery, visit caves and swim at small beaches. The most famous cave is Sung Sot, which means ''Surprise Cave'' in English. Visitors can stay overnight on cruise boats, where they can try kayaking and cook local seafood. However, the large number of tourists has caused some problems, such as rubbish in the water and noise from boats. The local government has introduced rules to protect the bay, for example banning plastic bags on boats and limiting the number of boats in some areas.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'In 1984', 0), (@q, 'B', 'In 1994', 1), (@q, 'C', 'In 2004', 0), (@q, 'D', 'In 2014', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-05', 'What can visitors NOT do, according to the passage?', 'Ha Long Bay, in Quang Ninh Province, is one of the most beautiful places in Vietnam. It has nearly 2,000 limestone islands of different shapes and sizes, many of which are covered with green forests. In 1994, UNESCO recognised Ha Long Bay as a World Heritage Site. Every year, millions of visitors come to the bay to enjoy the scenery, visit caves and swim at small beaches. The most famous cave is Sung Sot, which means ''Surprise Cave'' in English. Visitors can stay overnight on cruise boats, where they can try kayaking and cook local seafood. However, the large number of tourists has caused some problems, such as rubbish in the water and noise from boats. The local government has introduced rules to protect the bay, for example banning plastic bags on boats and limiting the number of boats in some areas.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Visit caves', 0), (@q, 'B', 'Swim at beaches', 0), (@q, 'C', 'Go skiing', 1), (@q, 'D', 'Try kayaking', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-05', 'What does ''Sung Sot'' mean in English?', 'Ha Long Bay, in Quang Ninh Province, is one of the most beautiful places in Vietnam. It has nearly 2,000 limestone islands of different shapes and sizes, many of which are covered with green forests. In 1994, UNESCO recognised Ha Long Bay as a World Heritage Site. Every year, millions of visitors come to the bay to enjoy the scenery, visit caves and swim at small beaches. The most famous cave is Sung Sot, which means ''Surprise Cave'' in English. Visitors can stay overnight on cruise boats, where they can try kayaking and cook local seafood. However, the large number of tourists has caused some problems, such as rubbish in the water and noise from boats. The local government has introduced rules to protect the bay, for example banning plastic bags on boats and limiting the number of boats in some areas.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Dark Cave', 0), (@q, 'B', 'Surprise Cave', 1), (@q, 'C', 'Water Cave', 0), (@q, 'D', 'Big Cave', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-05', 'Where can visitors stay overnight?', 'Ha Long Bay, in Quang Ninh Province, is one of the most beautiful places in Vietnam. It has nearly 2,000 limestone islands of different shapes and sizes, many of which are covered with green forests. In 1994, UNESCO recognised Ha Long Bay as a World Heritage Site. Every year, millions of visitors come to the bay to enjoy the scenery, visit caves and swim at small beaches. The most famous cave is Sung Sot, which means ''Surprise Cave'' in English. Visitors can stay overnight on cruise boats, where they can try kayaking and cook local seafood. However, the large number of tourists has caused some problems, such as rubbish in the water and noise from boats. The local government has introduced rules to protect the bay, for example banning plastic bags on boats and limiting the number of boats in some areas.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'In caves', 0), (@q, 'B', 'On cruise boats', 1), (@q, 'C', 'On the islands'' forests', 0), (@q, 'D', 'In schools', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-05', 'What problem has tourism caused?', 'Ha Long Bay, in Quang Ninh Province, is one of the most beautiful places in Vietnam. It has nearly 2,000 limestone islands of different shapes and sizes, many of which are covered with green forests. In 1994, UNESCO recognised Ha Long Bay as a World Heritage Site. Every year, millions of visitors come to the bay to enjoy the scenery, visit caves and swim at small beaches. The most famous cave is Sung Sot, which means ''Surprise Cave'' in English. Visitors can stay overnight on cruise boats, where they can try kayaking and cook local seafood. However, the large number of tourists has caused some problems, such as rubbish in the water and noise from boats. The local government has introduced rules to protect the bay, for example banning plastic bags on boats and limiting the number of boats in some areas.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Rubbish in the water', 1), (@q, 'B', 'Fewer islands', 0), (@q, 'C', 'Cold weather', 0), (@q, 'D', 'Expensive seafood', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-05', 'What has been banned on boats?', 'Ha Long Bay, in Quang Ninh Province, is one of the most beautiful places in Vietnam. It has nearly 2,000 limestone islands of different shapes and sizes, many of which are covered with green forests. In 1994, UNESCO recognised Ha Long Bay as a World Heritage Site. Every year, millions of visitors come to the bay to enjoy the scenery, visit caves and swim at small beaches. The most famous cave is Sung Sot, which means ''Surprise Cave'' in English. Visitors can stay overnight on cruise boats, where they can try kayaking and cook local seafood. However, the large number of tourists has caused some problems, such as rubbish in the water and noise from boats. The local government has introduced rules to protect the bay, for example banning plastic bags on boats and limiting the number of boats in some areas.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Cameras', 0), (@q, 'B', 'Seafood', 0), (@q, 'C', 'Plastic bags', 1), (@q, 'D', 'Music', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-05', 'The word ''limiting'' is closest in meaning to', 'Ha Long Bay, in Quang Ninh Province, is one of the most beautiful places in Vietnam. It has nearly 2,000 limestone islands of different shapes and sizes, many of which are covered with green forests. In 1994, UNESCO recognised Ha Long Bay as a World Heritage Site. Every year, millions of visitors come to the bay to enjoy the scenery, visit caves and swim at small beaches. The most famous cave is Sung Sot, which means ''Surprise Cave'' in English. Visitors can stay overnight on cruise boats, where they can try kayaking and cook local seafood. However, the large number of tourists has caused some problems, such as rubbish in the water and noise from boats. The local government has introduced rules to protect the bay, for example banning plastic bags on boats and limiting the number of boats in some areas.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'increasing', 0), (@q, 'B', 'controlling the amount of', 1), (@q, 'C', 'painting', 0), (@q, 'D', 'selling', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-06', 'How many students took part in the study?', 'Many people believe that teenagers spend too much time on social media. A study of 1,000 high school students found that the average student uses social media for about four hours a day. Most of this time is spent watching short videos and chatting with friends. Social media has some clear benefits. It helps young people keep in touch with friends who live far away, and it can be a useful place to learn new skills, such as cooking or drawing. Some students also join online groups to practise English. On the other hand, using social media late at night can lead to poor sleep, and seeing perfect photos of other people can make teenagers feel unhappy about themselves. Doctors suggest that teenagers should turn off notifications while studying and stop using their phones at least one hour before going to bed.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', '100', 0), (@q, 'B', '400', 0), (@q, 'C', '1,000', 1), (@q, 'D', '4,000', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-06', 'How long does the average student use social media each day?', 'Many people believe that teenagers spend too much time on social media. A study of 1,000 high school students found that the average student uses social media for about four hours a day. Most of this time is spent watching short videos and chatting with friends. Social media has some clear benefits. It helps young people keep in touch with friends who live far away, and it can be a useful place to learn new skills, such as cooking or drawing. Some students also join online groups to practise English. On the other hand, using social media late at night can lead to poor sleep, and seeing perfect photos of other people can make teenagers feel unhappy about themselves. Doctors suggest that teenagers should turn off notifications while studying and stop using their phones at least one hour before going to bed.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'About one hour', 0), (@q, 'B', 'About two hours', 0), (@q, 'C', 'About four hours', 1), (@q, 'D', 'About six hours', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-06', 'What do students spend most of their social media time on?', 'Many people believe that teenagers spend too much time on social media. A study of 1,000 high school students found that the average student uses social media for about four hours a day. Most of this time is spent watching short videos and chatting with friends. Social media has some clear benefits. It helps young people keep in touch with friends who live far away, and it can be a useful place to learn new skills, such as cooking or drawing. Some students also join online groups to practise English. On the other hand, using social media late at night can lead to poor sleep, and seeing perfect photos of other people can make teenagers feel unhappy about themselves. Doctors suggest that teenagers should turn off notifications while studying and stop using their phones at least one hour before going to bed.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Reading news', 0), (@q, 'B', 'Watching short videos and chatting', 1), (@q, 'C', 'Shopping', 0), (@q, 'D', 'Playing games', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-06', 'Which is a benefit of social media mentioned in the passage?', 'Many people believe that teenagers spend too much time on social media. A study of 1,000 high school students found that the average student uses social media for about four hours a day. Most of this time is spent watching short videos and chatting with friends. Social media has some clear benefits. It helps young people keep in touch with friends who live far away, and it can be a useful place to learn new skills, such as cooking or drawing. Some students also join online groups to practise English. On the other hand, using social media late at night can lead to poor sleep, and seeing perfect photos of other people can make teenagers feel unhappy about themselves. Doctors suggest that teenagers should turn off notifications while studying and stop using their phones at least one hour before going to bed.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Keeping in touch with friends far away', 1), (@q, 'B', 'Getting better grades automatically', 0), (@q, 'C', 'Saving money', 0), (@q, 'D', 'Sleeping better', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-06', 'What new skills can young people learn online?', 'Many people believe that teenagers spend too much time on social media. A study of 1,000 high school students found that the average student uses social media for about four hours a day. Most of this time is spent watching short videos and chatting with friends. Social media has some clear benefits. It helps young people keep in touch with friends who live far away, and it can be a useful place to learn new skills, such as cooking or drawing. Some students also join online groups to practise English. On the other hand, using social media late at night can lead to poor sleep, and seeing perfect photos of other people can make teenagers feel unhappy about themselves. Doctors suggest that teenagers should turn off notifications while studying and stop using their phones at least one hour before going to bed.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Driving and swimming', 0), (@q, 'B', 'Cooking and drawing', 1), (@q, 'C', 'Flying and sailing', 0), (@q, 'D', 'Singing and dancing', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-06', 'Why do some students join online groups?', 'Many people believe that teenagers spend too much time on social media. A study of 1,000 high school students found that the average student uses social media for about four hours a day. Most of this time is spent watching short videos and chatting with friends. Social media has some clear benefits. It helps young people keep in touch with friends who live far away, and it can be a useful place to learn new skills, such as cooking or drawing. Some students also join online groups to practise English. On the other hand, using social media late at night can lead to poor sleep, and seeing perfect photos of other people can make teenagers feel unhappy about themselves. Doctors suggest that teenagers should turn off notifications while studying and stop using their phones at least one hour before going to bed.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'To sell things', 0), (@q, 'B', 'To practise English', 1), (@q, 'C', 'To find jobs', 0), (@q, 'D', 'To play sports', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-06', 'What can happen if teenagers use social media late at night?', 'Many people believe that teenagers spend too much time on social media. A study of 1,000 high school students found that the average student uses social media for about four hours a day. Most of this time is spent watching short videos and chatting with friends. Social media has some clear benefits. It helps young people keep in touch with friends who live far away, and it can be a useful place to learn new skills, such as cooking or drawing. Some students also join online groups to practise English. On the other hand, using social media late at night can lead to poor sleep, and seeing perfect photos of other people can make teenagers feel unhappy about themselves. Doctors suggest that teenagers should turn off notifications while studying and stop using their phones at least one hour before going to bed.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'They sleep poorly', 1), (@q, 'B', 'They become taller', 0), (@q, 'C', 'They study better', 0), (@q, 'D', 'They eat more', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-06', 'Why might teenagers feel unhappy, according to the passage?', 'Many people believe that teenagers spend too much time on social media. A study of 1,000 high school students found that the average student uses social media for about four hours a day. Most of this time is spent watching short videos and chatting with friends. Social media has some clear benefits. It helps young people keep in touch with friends who live far away, and it can be a useful place to learn new skills, such as cooking or drawing. Some students also join online groups to practise English. On the other hand, using social media late at night can lead to poor sleep, and seeing perfect photos of other people can make teenagers feel unhappy about themselves. Doctors suggest that teenagers should turn off notifications while studying and stop using their phones at least one hour before going to bed.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'They see perfect photos of others', 1), (@q, 'B', 'They have no phone', 0), (@q, 'C', 'Their friends live far away', 0), (@q, 'D', 'They learn new skills', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-06', 'What do doctors suggest doing while studying?', 'Many people believe that teenagers spend too much time on social media. A study of 1,000 high school students found that the average student uses social media for about four hours a day. Most of this time is spent watching short videos and chatting with friends. Social media has some clear benefits. It helps young people keep in touch with friends who live far away, and it can be a useful place to learn new skills, such as cooking or drawing. Some students also join online groups to practise English. On the other hand, using social media late at night can lead to poor sleep, and seeing perfect photos of other people can make teenagers feel unhappy about themselves. Doctors suggest that teenagers should turn off notifications while studying and stop using their phones at least one hour before going to bed.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Watching videos', 0), (@q, 'B', 'Turning off notifications', 1), (@q, 'C', 'Chatting with friends', 0), (@q, 'D', 'Using two phones', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-06', 'When should teenagers stop using their phones?', 'Many people believe that teenagers spend too much time on social media. A study of 1,000 high school students found that the average student uses social media for about four hours a day. Most of this time is spent watching short videos and chatting with friends. Social media has some clear benefits. It helps young people keep in touch with friends who live far away, and it can be a useful place to learn new skills, such as cooking or drawing. Some students also join online groups to practise English. On the other hand, using social media late at night can lead to poor sleep, and seeing perfect photos of other people can make teenagers feel unhappy about themselves. Doctors suggest that teenagers should turn off notifications while studying and stop using their phones at least one hour before going to bed.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'At least one hour before bed', 1), (@q, 'B', 'Right before bed', 0), (@q, 'C', 'After midnight', 0), (@q, 'D', 'In the morning', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-07', 'What does volunteering mean?', 'Volunteering means giving your time to help others without being paid. In Vietnam, more and more young people are taking part in volunteer activities. One of the best known is the Green Summer campaign, in which students spend their summer holidays helping people in poor or remote areas. They build small roads, repair schools and teach children English or maths. Other volunteers work in hospitals, help clean beaches or collect old clothes for people in need. Volunteering is good not only for the community but also for the volunteers themselves. They learn to work in teams, solve problems and communicate with different people. Many employers also like to see volunteer experience on a CV, because it shows that a person is responsible and caring. Of course, volunteers should choose activities that match their interests and time, so that they can continue helping for a long time.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Working for a high salary', 0), (@q, 'B', 'Helping others without being paid', 1), (@q, 'C', 'Studying abroad', 0), (@q, 'D', 'Travelling in summer', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-07', 'What is the Green Summer campaign?', 'Volunteering means giving your time to help others without being paid. In Vietnam, more and more young people are taking part in volunteer activities. One of the best known is the Green Summer campaign, in which students spend their summer holidays helping people in poor or remote areas. They build small roads, repair schools and teach children English or maths. Other volunteers work in hospitals, help clean beaches or collect old clothes for people in need. Volunteering is good not only for the community but also for the volunteers themselves. They learn to work in teams, solve problems and communicate with different people. Many employers also like to see volunteer experience on a CV, because it shows that a person is responsible and caring. Of course, volunteers should choose activities that match their interests and time, so that they can continue helping for a long time.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'A sports competition', 0), (@q, 'B', 'A summer volunteer campaign for students', 1), (@q, 'C', 'A tree-planting company', 0), (@q, 'D', 'A summer school abroad', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-07', 'Where do Green Summer volunteers usually work?', 'Volunteering means giving your time to help others without being paid. In Vietnam, more and more young people are taking part in volunteer activities. One of the best known is the Green Summer campaign, in which students spend their summer holidays helping people in poor or remote areas. They build small roads, repair schools and teach children English or maths. Other volunteers work in hospitals, help clean beaches or collect old clothes for people in need. Volunteering is good not only for the community but also for the volunteers themselves. They learn to work in teams, solve problems and communicate with different people. Many employers also like to see volunteer experience on a CV, because it shows that a person is responsible and caring. Of course, volunteers should choose activities that match their interests and time, so that they can continue helping for a long time.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'In big cities', 0), (@q, 'B', 'In poor or remote areas', 1), (@q, 'C', 'In other countries', 0), (@q, 'D', 'In offices', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-07', 'Which activity is NOT mentioned for Green Summer volunteers?', 'Volunteering means giving your time to help others without being paid. In Vietnam, more and more young people are taking part in volunteer activities. One of the best known is the Green Summer campaign, in which students spend their summer holidays helping people in poor or remote areas. They build small roads, repair schools and teach children English or maths. Other volunteers work in hospitals, help clean beaches or collect old clothes for people in need. Volunteering is good not only for the community but also for the volunteers themselves. They learn to work in teams, solve problems and communicate with different people. Many employers also like to see volunteer experience on a CV, because it shows that a person is responsible and caring. Of course, volunteers should choose activities that match their interests and time, so that they can continue helping for a long time.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Building small roads', 0), (@q, 'B', 'Repairing schools', 0), (@q, 'C', 'Teaching children', 0), (@q, 'D', 'Selling food', 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-07', 'What else do some volunteers do?', 'Volunteering means giving your time to help others without being paid. In Vietnam, more and more young people are taking part in volunteer activities. One of the best known is the Green Summer campaign, in which students spend their summer holidays helping people in poor or remote areas. They build small roads, repair schools and teach children English or maths. Other volunteers work in hospitals, help clean beaches or collect old clothes for people in need. Volunteering is good not only for the community but also for the volunteers themselves. They learn to work in teams, solve problems and communicate with different people. Many employers also like to see volunteer experience on a CV, because it shows that a person is responsible and caring. Of course, volunteers should choose activities that match their interests and time, so that they can continue helping for a long time.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Clean beaches', 1), (@q, 'B', 'Build factories', 0), (@q, 'C', 'Open shops', 0), (@q, 'D', 'Drive buses', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-07', 'According to the passage, volunteers learn to', 'Volunteering means giving your time to help others without being paid. In Vietnam, more and more young people are taking part in volunteer activities. One of the best known is the Green Summer campaign, in which students spend their summer holidays helping people in poor or remote areas. They build small roads, repair schools and teach children English or maths. Other volunteers work in hospitals, help clean beaches or collect old clothes for people in need. Volunteering is good not only for the community but also for the volunteers themselves. They learn to work in teams, solve problems and communicate with different people. Many employers also like to see volunteer experience on a CV, because it shows that a person is responsible and caring. Of course, volunteers should choose activities that match their interests and time, so that they can continue helping for a long time.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'work in teams', 1), (@q, 'B', 'earn money', 0), (@q, 'C', 'travel cheaply', 0), (@q, 'D', 'play music', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-07', 'Why do employers like volunteer experience on a CV?', 'Volunteering means giving your time to help others without being paid. In Vietnam, more and more young people are taking part in volunteer activities. One of the best known is the Green Summer campaign, in which students spend their summer holidays helping people in poor or remote areas. They build small roads, repair schools and teach children English or maths. Other volunteers work in hospitals, help clean beaches or collect old clothes for people in need. Volunteering is good not only for the community but also for the volunteers themselves. They learn to work in teams, solve problems and communicate with different people. Many employers also like to see volunteer experience on a CV, because it shows that a person is responsible and caring. Of course, volunteers should choose activities that match their interests and time, so that they can continue helping for a long time.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'It shows the person is responsible and caring', 1), (@q, 'B', 'It shows the person is rich', 0), (@q, 'C', 'It shows the person can drive', 0), (@q, 'D', 'It shows the person speaks French', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-07', 'The word ''remote'' is closest in meaning to', 'Volunteering means giving your time to help others without being paid. In Vietnam, more and more young people are taking part in volunteer activities. One of the best known is the Green Summer campaign, in which students spend their summer holidays helping people in poor or remote areas. They build small roads, repair schools and teach children English or maths. Other volunteers work in hospitals, help clean beaches or collect old clothes for people in need. Volunteering is good not only for the community but also for the volunteers themselves. They learn to work in teams, solve problems and communicate with different people. Many employers also like to see volunteer experience on a CV, because it shows that a person is responsible and caring. Of course, volunteers should choose activities that match their interests and time, so that they can continue helping for a long time.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'far away', 1), (@q, 'B', 'crowded', 0), (@q, 'C', 'modern', 0), (@q, 'D', 'dangerous', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-07', 'What advice does the writer give at the end?', 'Volunteering means giving your time to help others without being paid. In Vietnam, more and more young people are taking part in volunteer activities. One of the best known is the Green Summer campaign, in which students spend their summer holidays helping people in poor or remote areas. They build small roads, repair schools and teach children English or maths. Other volunteers work in hospitals, help clean beaches or collect old clothes for people in need. Volunteering is good not only for the community but also for the volunteers themselves. They learn to work in teams, solve problems and communicate with different people. Many employers also like to see volunteer experience on a CV, because it shows that a person is responsible and caring. Of course, volunteers should choose activities that match their interests and time, so that they can continue helping for a long time.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Volunteer only once', 0), (@q, 'B', 'Choose activities that match your interests and time', 1), (@q, 'C', 'Volunteer every day', 0), (@q, 'D', 'Volunteer only in hospitals', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('reading', 1, 'R-07', 'What is the writer''s attitude towards volunteering?', 'Volunteering means giving your time to help others without being paid. In Vietnam, more and more young people are taking part in volunteer activities. One of the best known is the Green Summer campaign, in which students spend their summer holidays helping people in poor or remote areas. They build small roads, repair schools and teach children English or maths. Other volunteers work in hospitals, help clean beaches or collect old clothes for people in need. Volunteering is good not only for the community but also for the volunteers themselves. They learn to work in teams, solve problems and communicate with different people. Many employers also like to see volunteer experience on a CV, because it shows that a person is responsible and caring. Of course, volunteers should choose activities that match their interests and time, so that they can continue helping for a long time.', NULL, NULL, 0, 2, 1);
SET @q = LAST_INSERT_ID();
INSERT INTO question_options (question_id, option_label, option_text, is_correct) VALUES (@q, 'A', 'Negative', 0), (@q, 'B', 'Positive', 1), (@q, 'C', 'Uninterested', 0), (@q, 'D', 'Angry', 0);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('writing', 1, NULL, 'Task 1: You have just moved to a new neighbourhood. Write an email to your friend. In your email, describe your new neighbourhood, say what you like about it and invite your friend to visit. Write about 120 words.', NULL, NULL, NULL, 120, 2, 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('writing', 1, NULL, 'Task 1: Your English club is organising a trip next month. Write an email to your teacher to ask for permission, explain the plan and ask for advice. Write about 120 words.', NULL, NULL, NULL, 120, 2, 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('writing', 2, NULL, 'Task 2: Some people think that students should learn at home online, while others believe they should go to school. Discuss both views and give your own opinion with reasons and examples. Write about 250 words.', NULL, NULL, NULL, 250, 2, 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('writing', 2, NULL, 'Task 2: Many young people now prefer to live in big cities rather than in the countryside. What are the advantages and disadvantages of this trend? Give reasons and examples. Write about 250 words.', NULL, NULL, NULL, 250, 2, 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('speaking', 1, NULL, 'Part 1 – Social Interaction. Topic 1 – Your hometown: Where is your hometown? What do you like most about it? Has it changed in recent years? Topic 2 – Free time: What do you usually do in your free time? Do you prefer spending free time alone or with friends? Why?', NULL, NULL, NULL, 0, 2, 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('speaking', 1, NULL, 'Part 1 – Social Interaction. Topic 1 – Your studies: What are you studying? Why did you choose it? What is the most difficult subject for you? Topic 2 – Food: What is your favourite food? Do you often cook at home? Why or why not?', NULL, NULL, NULL, 0, 2, 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('speaking', 2, NULL, 'Part 2 – Solution Discussion. Situation: Your class wants to raise money for children in a poor area. Three options are suggested: (1) selling handmade cards, (2) organising a music show, (3) collecting and selling old books. Which option is the best? Explain your choice and why the other options are less suitable.', NULL, NULL, NULL, 0, 2, 1);
INSERT INTO questions (skill, part, group_key, content, passage_text, audio_path, image_path, min_words, created_by, is_active) VALUES ('speaking', 2, NULL, 'Part 2 – Solution Discussion. Situation: You want to improve your English speaking skills in three months. Three options are: (1) joining an English club, (2) taking an online course with a native teacher, (3) watching English films every day. Which option is the best? Explain your choice and why the other options are less suitable.', NULL, NULL, NULL, 0, 2, 1);
