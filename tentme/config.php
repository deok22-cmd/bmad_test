<?php
/**
 * 텐트깔끄미 AI 마케팅 협업 시스템 - 환경 설정
 */

// .env 파일 로드
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (!str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        putenv(trim($key) . '=' . trim($value));
    }
}

$config = [
    'db' => [
        'host' => 'localhost',
        'name' => 'tentme',
        'user' => getenv('DB_USER') ?: 'tentme_user',
        'pass' => getenv('DB_PASS'),
        'charset' => 'utf8mb4',
    ],
    'claude' => [
        'api_key'    => getenv('CLAUDE_API_KEY'),
        'model_main' => 'claude-sonnet-4-6',
        'model_light' => 'claude-haiku-4-5',
    ],
    'kakao' => [
        'api_key' => getenv('KAKAO_API_KEY'),
    ],
    'vapid' => [
        'public_key'  => getenv('VAPID_PUBLIC_KEY'),
        'private_key' => getenv('VAPID_PRIVATE_KEY'),
        'subject'     => 'mailto:deok22@gmail.com',
    ],
    'upload' => [
        'max_file_size'     => 5 * 1024 * 1024,
        'max_total_storage' => 10 * 1024 * 1024 * 1024,
        'upload_dir'        => __DIR__ . '/uploads',
    ],
];

// DB 연결 (PDO)
function getDB(): PDO {
    global $config;
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $config['db']['host'],
            $config['db']['name'],
            $config['db']['charset']
        );
        $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// 세션 설정
function initSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.gc_maxlifetime', '86400'); // 24시간
        session_set_cookie_params([
            'lifetime' => 86400,
            'path'     => '/tentme/',
            'httponly'  => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    // 세션 활동 시 자동 연장
    if (isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > 86400) {
            session_unset();
            session_destroy();
            session_start();
        }
    }
    $_SESSION['last_activity'] = time();
}

// CSRF 토큰 생성/검증
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// JSON 응답 헬퍼
function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// 인증 체크
function requireAuth(): array {
    initSession();
    if (empty($_SESSION['user_id'])) {
        if (isApiRequest()) {
            jsonResponse(['error' => '인증이 필요합니다.'], 401);
        }
        header('Location: /tentme/login');
        exit;
    }
    return [
        'id'           => $_SESSION['user_id'],
        'username'     => $_SESSION['username'],
        'display_name' => $_SESSION['display_name'],
        'role'         => $_SESSION['role'],
    ];
}

// 관리자 권한 체크
function requireAdmin(): array {
    $user = requireAuth();
    if ($user['role'] !== 'admin') {
        if (isApiRequest()) {
            jsonResponse(['error' => '관리자 권한이 필요합니다.'], 403);
        }
        header('Location: /tentme/dashboard');
        exit;
    }
    return $user;
}

// API 요청 여부 판별
function isApiRequest(): bool {
    return str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');
}
