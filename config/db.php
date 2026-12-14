<?php
declare(strict_types=1);

/**
 * Kết nối CSDL nhom1 bằng PDO và cấu hình đường dẫn dùng chung.
 *
 * Tự động tương thích với cả 2 môi trường:
 * - DDEV (Linux/Docker): host = db, user = db, pass = db, dbname = nhom1
 * - Laragon / XAMPP (Windows): host = 127.0.0.1, user = root, pass = '', dbname = nhom1
 *
 * Nếu máy cá nhân dùng cổng hoặc mật khẩu khác, copy file
 * config/db.local.example.php thành config/db.local.php (đã nằm trong .gitignore)
 * rồi chỉnh trong đó — KHÔNG sửa trực tiếp file này để tránh conflict Git.
 */

date_default_timezone_set('Asia/Ho_Chi_Minh');

$isDdev = getenv('IS_DDEV_PROJECT') === 'true';

$dbConfig = $isDdev
    ? [
        'host' => 'db',
        'port' => '3306',
        'dbname' => 'nhom1',
        'user' => 'db',
        'pass' => 'db',
        'charset' => 'utf8mb4',
        'base_url' => null,
    ]
    : [
        'host' => '127.0.0.1',
        'port' => '3306',
        'dbname' => 'nhom1',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
        'base_url' => null,
    ];

$localConfigFile = __DIR__ . '/db.local.php';
if (is_file($localConfigFile)) {
    $localOverride = require $localConfigFile;
    if (is_array($localOverride)) {
        $dbConfig = array_merge($dbConfig, $localOverride);
    }
}

/**
 * Tự động xác định BASE_URL để link/CSS/JS/redirect chạy đúng trên cả:
 * - DDEV: http://cnweb.ddev.site/           -> BASE_URL = ''
 * - Laragon Pretty URL: http://cnweb.test/  -> BASE_URL = ''
 * - Laragon / XAMPP subfolder: http://localhost/CNWeb/ -> BASE_URL = '/CNWeb'
 */
if (!defined('BASE_URL')) {
    if (is_string($dbConfig['base_url']) && $dbConfig['base_url'] !== '') {
        $detectedBaseUrl = '/' . trim($dbConfig['base_url'], '/');
    } else {
        $projectRoot = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
        $docRoot = str_replace('\\', '/', (string) realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? '')));

        if ($docRoot !== '' && $projectRoot !== '') {
            $docRoot = rtrim($docRoot, '/');
            $isMatch = PHP_OS_FAMILY === 'Windows'
                ? stripos($projectRoot, $docRoot) === 0
                : strpos($projectRoot, $docRoot) === 0;

            $detectedBaseUrl = $isMatch
                ? rtrim(substr($projectRoot, strlen($docRoot)), '/')
                : '';
        } else {
            $detectedBaseUrl = '';
        }
    }

    define('BASE_URL', $detectedBaseUrl);
}

if (!function_exists('app_url')) {
    /**
     * Tạo đường dẫn chuẩn từ gốc dự án (dùng cho href, src, action, header Location).
     * Ví dụ: app_url('login.php'), app_url('assets/css/style.css')
     */
    function app_url(string $path = ''): string
    {
        $cleanPath = ltrim($path, '/');
        if ($cleanPath === '') {
            return BASE_URL !== '' ? BASE_URL . '/' : '/';
        }
        return BASE_URL . '/' . $cleanPath;
    }
}

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $dbConfig['host'],
    $dbConfig['port'],
    $dbConfig['dbname'],
    $dbConfig['charset']
);

try {
    $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Không thể kết nối CSDL "' . htmlspecialchars($dbConfig['dbname'], ENT_QUOTES, 'UTF-8') . '". '
        . 'Hãy kiểm tra MySQL/MariaDB đã chạy và đã import file nhom1.sql chưa. '
        . 'Chi tiết: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    exit;
}
