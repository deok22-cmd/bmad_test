<?php
/**
 * AuthService — 로그인/로그아웃, 실패 횟수 추적, 계정 잠금
 */

require_once __DIR__ . '/../config.php';

class AuthService {
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 5;

    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * 로그인 시도
     * @return array ['success' => bool, 'error' => string|null, 'user' => array|null]
     */
    public function login(string $username, string $password): array {
        $stmt = $this->db->prepare(
            'SELECT id, username, password_hash, display_name, role, login_attempts, locked_until
             FROM users WHERE username = ?'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'error' => '아이디 또는 비밀번호가 올바르지 않습니다.'];
        }

        // 잠금 상태 확인
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
            return [
                'success' => false,
                'error' => "로그인 시도 횟수를 초과했습니다. {$remaining}분 후 다시 시도해주세요.",
            ];
        }

        // 잠금 시간이 지났으면 초기화
        if ($user['locked_until'] && strtotime($user['locked_until']) <= time()) {
            $this->resetAttempts($user['id']);
            $user['login_attempts'] = 0;
        }

        // 비밀번호 검증
        if (!password_verify($password, $user['password_hash'])) {
            $attempts = $user['login_attempts'] + 1;
            if ($attempts >= self::MAX_ATTEMPTS) {
                $this->lockAccount($user['id'], $attempts);
                return [
                    'success' => false,
                    'error' => '로그인 시도 횟수를 초과했습니다. ' . self::LOCK_MINUTES . '분 후 다시 시도해주세요.',
                ];
            }
            $this->incrementAttempts($user['id'], $attempts);
            $remaining = self::MAX_ATTEMPTS - $attempts;
            return [
                'success' => false,
                'error' => "아이디 또는 비밀번호가 올바르지 않습니다. (남은 시도: {$remaining}회)",
            ];
        }

        // 로그인 성공 → 실패 횟수 초기화 + 세션 생성
        $this->resetAttempts($user['id']);
        $this->createSession($user);

        return [
            'success' => true,
            'error' => null,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'display_name' => $user['display_name'],
                'role' => $user['role'],
            ],
        ];
    }

    /**
     * 로그아웃
     */
    public function logout(): void {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * 현재 로그인 사용자 정보
     */
    public function getCurrentUser(): ?array {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        return [
            'id'           => $_SESSION['user_id'],
            'username'     => $_SESSION['username'],
            'display_name' => $_SESSION['display_name'],
            'role'         => $_SESSION['role'],
        ];
    }

    private function createSession(array $user): void {
        session_regenerate_id(true);
        $_SESSION['user_id']      = $user['id'];
        $_SESSION['username']     = $user['username'];
        $_SESSION['display_name'] = $user['display_name'];
        $_SESSION['role']         = $user['role'];
        $_SESSION['last_activity'] = time();
    }

    private function incrementAttempts(int $userId, int $attempts): void {
        $stmt = $this->db->prepare('UPDATE users SET login_attempts = ? WHERE id = ?');
        $stmt->execute([$attempts, $userId]);
    }

    private function lockAccount(int $userId, int $attempts): void {
        $lockedUntil = date('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60);
        $stmt = $this->db->prepare('UPDATE users SET login_attempts = ?, locked_until = ? WHERE id = ?');
        $stmt->execute([$attempts, $lockedUntil, $userId]);
    }

    private function resetAttempts(int $userId): void {
        $stmt = $this->db->prepare('UPDATE users SET login_attempts = 0, locked_until = NULL WHERE id = ?');
        $stmt->execute([$userId]);
    }
}
