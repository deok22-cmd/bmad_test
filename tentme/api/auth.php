<?php
/**
 * 인증 API 엔드포인트
 * POST /api/auth.php?action=login
 * POST /api/auth.php?action=logout
 * GET  /api/auth.php?action=me
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../services/AuthService.php';

initSession();

$action = $_GET['action'] ?? '';
$allowedActions = ['login', 'logout', 'me'];

if (!in_array($action, $allowedActions, true)) {
    jsonResponse(['error' => '잘못된 요청입니다.'], 400);
}

$auth = new AuthService();

switch ($action) {
    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['error' => 'POST 요청만 허용됩니다.'], 405);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $csrfToken = $input['csrf_token'] ?? '';
        if (!verifyCsrfToken($csrfToken)) {
            jsonResponse(['error' => '보안 토큰이 유효하지 않습니다. 페이지를 새로고침 해주세요.'], 403);
        }

        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';

        if ($username === '' || $password === '') {
            jsonResponse(['error' => '아이디와 비밀번호를 입력해주세요.'], 400);
        }

        $result = $auth->login($username, $password);

        if ($result['success']) {
            // 로그인 성공 시 새 CSRF 토큰 발급
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            jsonResponse([
                'success' => true,
                'user'    => $result['user'],
                'redirect' => '/tentme/dashboard',
            ]);
        } else {
            jsonResponse(['success' => false, 'error' => $result['error']], 401);
        }
        break;

    case 'logout':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['error' => 'POST 요청만 허용됩니다.'], 405);
        }
        $auth->logout();
        jsonResponse(['success' => true, 'redirect' => '/tentme/login']);
        break;

    case 'me':
        $user = $auth->getCurrentUser();
        if ($user) {
            jsonResponse(['success' => true, 'user' => $user]);
        } else {
            jsonResponse(['error' => '인증이 필요합니다.'], 401);
        }
        break;
}
