# Website Thi thử Tiếng Anh Trực tuyến (4 Kỹ năng) – Nhóm 1

**Môn học:** Công nghệ Web (PHP) – Bài tập cuối kỳ  
**Công nghệ:** PHP thuần (PDO), HTML, CSS, JavaScript, MySQL/MariaDB (`utf8mb4`, `InnoDB`)  
**Tên CSDL bắt buộc:** `nhom1`

---

## 1. Thành viên nhóm & Phân công

| STT | Họ tên sinh viên | MSSV | Môi trường | Phần việc chính | Tỉ lệ |
| :-: | :--- | :---: | :---: | :--- | :-: |
| 1 | Nguyễn Quang Khánh | 725105098 | Laragon (Windows) | CSDL `nhom1.sql`, hàm dùng chung (`includes/`), Admin (`admin/`), Giảng viên (`teacher/`: tổng quan, ngân hàng câu hỏi, đề thi, ca thi, chấm Viết/Nói) | 50% |
| 2 | Hoàng Thái Lãm | 725105104 | DDEV (Linux) | Trang chủ Khách (`index.php`), đăng ký/đăng nhập, Thí sinh (`student/`: lịch thi, phòng thi 4 kỹ năng, đếm giờ/đếm từ/lượt nghe/ghi âm, nộp bài tự chấm, xem kết quả), `assets/` | 50% |

---

## 2. Cấu trúc thư mục

```text
CNWeb/
├── index.php                     # Điểm vào website (trang giới thiệu cho Khách)
├── register.php / login.php / logout.php
├── config/
│   ├── db.php                    # Kết nối PDO tự nhận diện DDEV & Laragon + hàm app_url()
│   ├── db.local.example.php      # Mẫu ghi đè cấu hình cục bộ theo từng máy
│   └── db.local.php              # (Git ignore) File ghi đè riêng nếu máy khác cấu hình mặc định
├── includes/                     # auth.php, functions.php, header.php, footer.php
├── admin/                        # users.php, user_form.php
├── teacher/                      # index.php, questions.php, question_form.php, exams.php, sessions.php, grading.php
├── student/                      # index.php, exam_room.php, submit.php, result.php
├── assets/
│   ├── css/
│   └── js/
├── uploads/
│   ├── audio/                    # File nghe câu hỏi
│   ├── images/                   # Ảnh minh họa câu hỏi
│   └── speaking/                 # File ghi âm bài Nói của thí sinh
├── documents/                    # Tài liệu yêu cầu & phân tích hệ thống
├── nhom1.sql                     # File SQL duy nhất tạo CSDL nhom1 (10 bảng + dữ liệu mẫu)
├── .ddev/config.yaml             # Cấu hình DDEV (chỉ dùng cho thành viên dùng DDEV)
├── .gitignore
├── .gitattributes                # Chuẩn hóa LF tránh lỗi diff Linux <-> Windows
└── .editorconfig
```

---

## 3. Hướng dẫn chạy dự án trên 2 môi trường

File `config/db.php` đã được thiết kế để **tự động nhận diện DDEV và Laragon**, không cần sửa code khi pull/push:

| Môi trường | Host | Port | Database | User | Password |
| :--- | :--- | :---: | :--- | :--- | :--- |
| **DDEV** (`IS_DDEV_PROJECT=true`) | `db` | `3306` | `nhom1` | `db` | `db` |
| **Laragon / XAMPP** (mặc định) | `127.0.0.1` | `3306` | `nhom1` | `root` | *(trống)* |

> **Nếu máy bạn đổi cổng hoặc có mật khẩu MySQL khác:** copy `config/db.local.example.php` thành `config/db.local.php` rồi chỉnh trong file đó. File `config/db.local.php` đã được bỏ qua trong `.gitignore` nên **tuyệt đối không sửa trực tiếp `config/db.php` cho cấu hình cá nhân**.

### A. Dành cho máy dùng DDEV (Linux / macOS)

```bash
# 1. Clone repo (nếu chưa có)
git clone https://github.com/0368443155/CNWeb.git cnweb
cd cnweb

# 2. Khởi động DDEV (hook post-start sẽ tự tạo CSDL nhom1 và cấp quyền cho user db)
ddev start

# 3. Import CSDL nhom1.sql
ddev import-db --database=nhom1 --file=nhom1.sql

# 4. Mở website
ddev launch
# Hoặc truy cập: https://cnweb.ddev.site (khuyên dùng HTTPS để trình duyệt cho phép bật micro ghi âm phần Nói)
```

Mỗi khi đồng đội cập nhật `nhom1.sql`, chạy lại:
```bash
ddev import-db --database=nhom1 --file=nhom1.sql
```

### B. Dành cho máy dùng Laragon (Windows)

1. Mở **Laragon** → bấm **Start All** (Apache/Nginx + MySQL).
2. Mở **Terminal** của Laragon (hoặc Git Bash) trong thư mục `C:\laragon\www` và clone repo:
   ```bash
   cd C:\laragon\www
   git clone https://github.com/0368443155/CNWeb.git CNWeb
   ```
3. **Import CSDL `nhom1.sql`**:
   - Mở **HeidiSQL** (bấm nút **Database** trên Laragon) hoặc **phpMyAdmin** → chọn `File -> Run SQL file...` → chọn `C:\laragon\www\CNWeb\nhom1.sql` để tạo CSDL `nhom1` và các bảng.
   - Hoặc chạy bằng dòng lệnh trong Laragon Terminal:
     ```bash
     mysql -u root < C:\laragon\www\CNWeb\nhom1.sql
     ```
4. **Kiểm tra cấu hình PHP upload** (để upload audio/ghi âm <= 20MB):
   - Menu Laragon → **PHP** → `php.ini` → đảm bảo:
     - `upload_max_filesize = 32M`
     - `post_max_size = 32M`
   - Nếu có chỉnh `php.ini` thì bấm **Reload** trên Laragon.
5. **Mở website**:
   - Qua Pretty URL: `http://cnweb.test` (nếu cần test micro phần Nói bằng Pretty URL, bật **Menu → Apache/Nginx → SSL → Enabled** để truy cập `https://cnweb.test`).
   - Hoặc qua localhost: `http://localhost/CNWeb` (**Chrome/Edge cho phép dùng micro trên `http://localhost` mà không cần SSL**).

---

## 4. Quy ước làm việc chung (Tránh lỗi giữa Linux/DDEV và Windows/Laragon)

1. **Dùng hàm `app_url()` cho mọi đường dẫn nội bộ**:
   - Đừng viết cứng `/login.php` hay `/assets/css/style.css` vì sẽ bị lỗi 404 khi chạy ở `http://localhost/CNWeb`.
   - Luôn viết: `<?= app_url('login.php') ?>`, `<?= app_url('assets/css/style.css') ?>`, `header('Location: ' . app_url('student/index.php'));`.
2. **Đặt tên file & thư mục hoàn toàn chữ thường (`snake_case`)**:
   - Windows không phân biệt hoa/thường (`Exam_Room.php` và `exam_room.php` như nhau), nhưng Linux/DDEV **có phân biệt**. Luôn đặt đúng chữ thường như trong tài liệu phân tích.
3. **Đường dẫn file trên PHP**:
   - Luôn dùng `__DIR__` và dấu `/` (ví dụ: `require_once __DIR__ . '/../config/db.php';`), không dùng `\`.
4. **Tương thích phiên bản PHP & SQL**:
   - Viết PHP tương thích từ PHP 8.1 trở lên; dùng chuẩn SQL `InnoDB` + `utf8mb4_unicode_ci` chạy tốt trên cả MySQL 8.x (Laragon) và MariaDB 11.x (DDEV).
5. **Upload file mẫu**:
   - Các file upload khi test trong `uploads/audio/`, `uploads/images/`, `uploads/speaking/` được Git bỏ qua tự động để không làm rác repo.
   - Nếu cần đưa file audio/ảnh **mẫu** lên Git để cả 2 máy cùng có dữ liệu demo, đặt tên bắt đầu bằng `sample_` (ví dụ: `uploads/audio/sample_listening_1.mp3`) — `.gitignore` đã mở ngoại lệ cho `sample_*`.

---

## 5. Quy trình dùng Git cho nhóm 2 người

### Thiết lập Git lần đầu trên mỗi máy
```bash
git config --global core.autocrlf false
```
*(Repo đã có `.gitattributes` ép LF nên cả Windows và Linux sẽ luôn đồng bộ xuống dòng, không bị lệch diff.)*

### Quy ước nhánh (Branching)
- `main`: nhánh ổn định, luôn chạy được để demo và nộp bài.
- Mỗi tính năng tạo nhánh riêng theo tên thành viên để không đè code nhau:
  - Khánh: `feat/khanh-db-schema`, `feat/khanh-admin-users`, `feat/khanh-teacher-questions`, ...
  - Lãm: `feat/lam-home-auth`, `feat/lam-student-dashboard`, `feat/lam-exam-room`, ...

### Luồng làm việc hằng ngày
```bash
# 1. Cập nhật code mới nhất từ main
git checkout main
git pull origin main

# 2. Tạo nhánh cho phần việc đang làm
git checkout -b feat/ten-ban-chuc-nang

# 3. Code, kiểm tra chạy ổn, rồi commit & push
git status
git add .
git commit -m "feat(student): thêm trang danh sách ca thi"
git push -u origin feat/ten-ban-chuc-nang
```
Sau đó tạo **Pull Request** trên GitHub để gộp vào `main` (hoặc thống nhất merge vào `main` sau khi cả 2 cùng kiểm tra).

### Đồng bộ CSDL (`nhom1.sql`)
- `nhom1.sql` là **nguồn duy nhất** cho cấu trúc CSDL và dữ liệu mẫu.
- Khi sửa bảng hoặc thêm cột: cập nhật `nhom1.sql`, commit lên Git và nhắn thành viên còn lại import lại `nhom1.sql`.
