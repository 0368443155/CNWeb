<?php
/**
 * File mẫu ghi đè cấu hình CSDL cho từng máy cá nhân.
 *
 * Cách dùng (chỉ cần tạo nếu máy bạn KHÁC cấu hình mặc định của DDEV/Laragon):
 *   1. Copy file này thành: config/db.local.php
 *   2. Sửa lại thông tin bên dưới cho khớp với máy của bạn.
 *   3. File config/db.local.php đã nằm trong .gitignore nên sẽ không bị push lên Git.
 */

return [
    // Mặc định Laragon: host = '127.0.0.1', port = '3306', user = 'root', pass = ''
    // Mặc định DDEV:    host = 'db',        port = '3306', user = 'db',   pass = 'db'
    'host' => '127.0.0.1',
    'port' => '3306',
    'dbname' => 'nhom1',
    'user' => 'root',
    'pass' => '',

    // Bỏ qua (để null) để tự động nhận diện URL.
    // Chỉ cần đặt nếu chạy trong thư mục con đặc biệt, ví dụ: '/CNWeb'
    'base_url' => null,
];
