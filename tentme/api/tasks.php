<?php
/**
 * 과업 보드 API
 * GET  /api/tasks.php?date=YYYY-MM-DD           — 날짜별 과업 목록
 * GET  /api/tasks.php?action=stats&date=YYYY-MM-DD — 일일 달성률
 * POST /api/tasks.php?action=create              — 과업 생성 (admin)
 * POST /api/tasks.php?action=update_status       — 상태 변경
 */

require_once __DIR__ . '/../config.php';

initSession();
$user = requireAuth();
$db = getDB();

$action = $_GET['action'] ?? 'list';
$allowedActions = ['list', 'stats', 'create', 'update_status'];

if (!in_array($action, $allowedActions, true)) {
    jsonResponse(['error' => '잘못된 요청입니다.'], 400);
}

switch ($action) {
    case 'list':
        $date = $_GET['date'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            jsonResponse(['error' => '날짜 형식이 올바르지 않습니다.'], 400);
        }

        $assignee = $_GET['assignee'] ?? null;

        $sql = 'SELECT t.id, t.title, t.description, t.status, t.task_date, t.draft_id,
                       t.status_reverted_by, t.status_revert_reason, t.completed_at,
                       t.created_at, u.display_name AS assignee_name, u.id AS assignee_id
                FROM tasks t
                JOIN users u ON t.assignee_id = u.id
                WHERE t.task_date = ?';
        $params = [$date];

        if ($assignee && is_numeric($assignee)) {
            $sql .= ' AND t.assignee_id = ?';
            $params[] = (int)$assignee;
        }

        $sql .= ' ORDER BY t.created_at ASC';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $tasks = $stmt->fetchAll();

        jsonResponse(['success' => true, 'tasks' => $tasks, 'date' => $date]);
        break;

    case 'stats':
        $date = $_GET['date'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            jsonResponse(['error' => '날짜 형식이 올바르지 않습니다.'], 400);
        }

        $stmt = $db->prepare(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS completed
             FROM tasks WHERE task_date = ?'
        );
        $stmt->execute([$date]);
        $stats = $stmt->fetch();

        $total = (int)$stats['total'];
        $completed = (int)$stats['completed'];
        $rate = $total > 0 ? round(($completed / $total) * 100) : 0;

        jsonResponse([
            'success' => true,
            'stats' => [
                'total' => $total,
                'completed' => $completed,
                'rate' => $rate,
            ],
            'date' => $date,
        ]);
        break;

    case 'create':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['error' => 'POST 요청만 허용됩니다.'], 405);
        }

        if ($user['role'] !== 'admin') {
            jsonResponse(['error' => '관리자만 과업을 생성할 수 있습니다.'], 403);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!verifyCsrfToken($input['csrf_token'] ?? '')) {
            jsonResponse(['error' => '보안 토큰이 유효하지 않습니다.'], 403);
        }

        $title = trim($input['title'] ?? '');
        $description = trim($input['description'] ?? '');
        $assigneeId = (int)($input['assignee_id'] ?? 0);
        $taskDate = $input['task_date'] ?? date('Y-m-d');

        if ($title === '') {
            jsonResponse(['error' => '과업 제목을 입력해주세요.'], 400);
        }
        if (!$assigneeId) {
            jsonResponse(['error' => '담당자를 선택해주세요.'], 400);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $taskDate)) {
            jsonResponse(['error' => '날짜 형식이 올바르지 않습니다.'], 400);
        }

        // 과거 날짜에 과업 생성 차단
        if ($taskDate < date('Y-m-d')) {
            jsonResponse(['error' => '과거 날짜에는 과업을 생성할 수 없습니다.'], 400);
        }

        $stmt = $db->prepare(
            'INSERT INTO tasks (assignee_id, title, description, task_date, status)
             VALUES (?, ?, ?, ?, "pending")'
        );
        $stmt->execute([$assigneeId, $title, $description ?: null, $taskDate]);

        $taskId = $db->lastInsertId();

        jsonResponse(['success' => true, 'task_id' => $taskId], 201);
        break;

    case 'update_status':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['error' => 'POST 요청만 허용됩니다.'], 405);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!verifyCsrfToken($input['csrf_token'] ?? '')) {
            jsonResponse(['error' => '보안 토큰이 유효하지 않습니다.'], 403);
        }

        $taskId = (int)($input['task_id'] ?? 0);
        $newStatus = $input['status'] ?? '';

        $validStatuses = ['pending', 'in_progress', 'review_requested', 'completed'];
        if (!in_array($newStatus, $validStatuses, true)) {
            jsonResponse(['error' => '유효하지 않은 상태입니다.'], 400);
        }

        $stmt = $db->prepare('SELECT * FROM tasks WHERE id = ?');
        $stmt->execute([$taskId]);
        $task = $stmt->fetch();

        if (!$task) {
            jsonResponse(['error' => '과업을 찾을 수 없습니다.'], 404);
        }

        $statusOrder = array_flip($validStatuses);
        $currentIdx = $statusOrder[$task['status']];
        $newIdx = $statusOrder[$newStatus];

        // 담당자: 자신의 과업만, 순방향만
        if ($user['role'] === 'staff') {
            if ((int)$task['assignee_id'] !== $user['id']) {
                jsonResponse(['error' => '자신의 과업만 상태를 변경할 수 있습니다.'], 403);
            }
            if ($newIdx <= $currentIdx) {
                jsonResponse(['error' => '상태는 순방향으로만 변경할 수 있습니다.'], 400);
            }
        }

        // 대표: 역방향 시 사유 필수
        if ($user['role'] === 'admin' && $newIdx < $currentIdx) {
            $reason = trim($input['revert_reason'] ?? '');
            if ($reason === '') {
                jsonResponse(['error' => '되돌리기 사유를 입력해주세요.'], 400);
            }

            $stmt = $db->prepare(
                'UPDATE tasks SET status = ?, status_reverted_by = ?, status_revert_reason = ?,
                        completed_at = NULL, updated_at = NOW()
                 WHERE id = ?'
            );
            $stmt->execute([$newStatus, $user['id'], $reason, $taskId]);

            jsonResponse(['success' => true]);
            break;
        }

        // 순방향 변경
        $completedAt = ($newStatus === 'completed') ? date('Y-m-d H:i:s') : null;

        $stmt = $db->prepare(
            'UPDATE tasks SET status = ?, completed_at = ?, status_reverted_by = NULL,
                    status_revert_reason = NULL, updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([$newStatus, $completedAt, $taskId]);

        jsonResponse(['success' => true]);
        break;
}
