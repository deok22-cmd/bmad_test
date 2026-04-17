<?php
/**
 * 텐트깔끄미 AI 마케팅 협업 시스템 - 라우터
 */

require_once __DIR__ . '/config.php';

// 요청 URI에서 base path 제거
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$basePath = '/tentme';
$path = parse_url($requestUri, PHP_URL_PATH);
$path = substr($path, strlen($basePath));
$path = $path ?: '/';
$path = rtrim($path, '/') ?: '/';

// 라우팅 테이블
$routes = [
    '/'          => 'dashboard',
    '/login'     => 'login',
    '/dashboard' => 'dashboard',
    '/studio'    => 'writing-studio',
    '/calendar'  => 'calendar',
    '/stats'     => 'channel-stats',
    '/materials' => 'materials',
];

// 로그인 페이지는 인증 불필요
if ($path === '/login') {
    initSession();
    if (!empty($_SESSION['user_id'])) {
        header('Location: /tentme/dashboard');
        exit;
    }
    require __DIR__ . '/views/login.php';
    exit;
}

// 그 외 페이지는 인증 필요
$currentUser = requireAuth();

// 라우트 매칭
if (isset($routes[$path])) {
    $viewFile = __DIR__ . '/views/' . $routes[$path] . '.php';
    if (file_exists($viewFile)) {
        require $viewFile;
    } else {
        http_response_code(404);
        echo '페이지를 준비 중입니다.';
    }
} else {
    http_response_code(404);
    echo '페이지를 찾을 수 없습니다.';
}
