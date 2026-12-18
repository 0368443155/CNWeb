<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$envName = getenv('IS_DDEV_PROJECT') === 'true' ? 'DDEV (Docker)' : 'Local / Laragon';
$dbVersion = (string) $conn->query('SELECT VERSION()')->fetch_row()[0];
$tableCount = (int) $conn->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Thi thử Tiếng Anh Trực tuyến - Nhóm 1</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; max-width: 760px; margin: 40px auto; padding: 0 20px; line-height: 1.6; color: #1f2937; }
        .card { border: 1px solid #e5e7eb; border-radius: 10px; padding: 20px 24px; background: #f9fafb; }
        .ok { color: #047857; font-weight: 600; }
        code { background: #e5e7eb; padding: 2px 6px; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Website Thi thử Tiếng Anh Trực tuyến (4 Kỹ năng)</h1>
    <p>Môn Công nghệ Web (PHP) – Dự án cuối kỳ – Nhóm 1</p>

    <div class="card">
        <p class="ok">Kết nối hệ thống &amp; CSDL <code>nhom1</code> thành công!</p>
        <ul>
            <li><strong>Môi trường:</strong> <?= htmlspecialchars($envName, ENT_QUOTES, 'UTF-8') ?></li>
            <li><strong>PHP:</strong> <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></li>
            <li><strong>CSDL:</strong> <?= htmlspecialchars($dbVersion, ENT_QUOTES, 'UTF-8') ?> (<code>nhom1</code> – <?= $tableCount ?> bảng)</li>
            <li><strong>BASE_URL:</strong> <code><?= htmlspecialchars(BASE_URL === '' ? '/' : BASE_URL, ENT_QUOTES, 'UTF-8') ?></code></li>
        </ul>
    </div>
</body>
</html>
