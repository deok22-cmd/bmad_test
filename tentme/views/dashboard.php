<?php
/**
 * 대시보드 — 오늘의 과업 보드
 */
$pageTitle = '과업 보드';
$currentPage = 'dashboard';

// 담당자 목록 (필터용)
$staffList = getDB()->query("SELECT id, display_name FROM users WHERE role='staff' ORDER BY id")->fetchAll();

ob_start();
?>

<div x-data="taskBoard()" x-init="init()">

    <!-- 헤더: 날짜 + 달성률 -->
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.25rem;">
        <div style="display:flex; align-items:center; gap:0.75rem;">
            <h2 style="margin:0; font-size:1.3rem;">과업 보드</h2>
            <input type="date" x-model="selectedDate" @change="loadTasks()"
                   style="padding:0.35rem 0.5rem; font-size:0.85rem; border:1px solid #d1d5db; border-radius:6px; width:auto;">
        </div>
        <div class="stats-badge" x-show="stats.total > 0">
            <span x-text="stats.completed"></span>/<span x-text="stats.total"></span> 완료
            (<span x-text="stats.rate"></span>%)
        </div>
    </div>

    <!-- 필터: 담당자 -->
    <div style="display:flex; gap:0.5rem; margin-bottom:1.25rem; flex-wrap:wrap;">
        <button class="filter-btn" :class="{ active: filterAssignee === null }"
                @click="filterAssignee = null; loadTasks()">전체</button>
        <?php foreach ($staffList as $staff): ?>
        <button class="filter-btn"
                :class="{ active: filterAssignee === <?= $staff['id'] ?> }"
                @click="filterAssignee = <?= $staff['id'] ?>; loadTasks()">
            <?= htmlspecialchars($staff['display_name']) ?>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- 과업 생성 버튼 (admin만) -->
    <?php if ($currentUser['role'] === 'admin'): ?>
    <button class="btn-add-task" @click="showCreateForm = !showCreateForm"
            x-show="!isPastDate()">
        + 과업 추가
    </button>

    <!-- 과업 생성 폼 -->
    <div x-show="showCreateForm" x-cloak
         style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:1.25rem; margin-bottom:1.25rem;">
        <div style="margin-bottom:0.75rem;">
            <input type="text" x-model="newTask.title" placeholder="과업 제목"
                   style="width:100%; padding:0.5rem; font-size:0.9rem;">
        </div>
        <div style="margin-bottom:0.75rem;">
            <textarea x-model="newTask.description" placeholder="설명 (선택)" rows="2"
                      style="width:100%; padding:0.5rem; font-size:0.85rem;"></textarea>
        </div>
        <div style="display:flex; gap:0.75rem; align-items:center; flex-wrap:wrap;">
            <select x-model="newTask.assignee_id" style="padding:0.5rem; font-size:0.85rem;">
                <option value="">담당자 선택</option>
                <?php foreach ($staffList as $staff): ?>
                <option value="<?= $staff['id'] ?>"><?= htmlspecialchars($staff['display_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button @click="createTask()" class="btn-submit"
                    :disabled="!newTask.title.trim() || !newTask.assignee_id">생성</button>
            <button @click="showCreateForm = false" class="btn-cancel">취소</button>
        </div>
        <p x-show="createError" x-text="createError" style="color:#dc2626; font-size:0.85rem; margin-top:0.5rem;"></p>
    </div>
    <?php endif; ?>

    <!-- 로딩 -->
    <p x-show="loading" class="text-muted">불러오는 중...</p>

    <!-- 과업 없음 -->
    <p x-show="!loading && tasks.length === 0" class="text-muted">과업이 없습니다.</p>

    <!-- 과업 목록 -->
    <div class="task-list">
        <template x-for="task in tasks" :key="task.id">
            <div class="task-card" :class="'status-' + task.status">
                <div class="task-header">
                    <span class="task-assignee" x-text="task.assignee_name"></span>
                    <span class="task-status-label" :class="'label-' + task.status"
                          x-text="statusLabel(task.status)"></span>
                </div>
                <div class="task-title" x-text="task.title"></div>
                <div class="task-desc" x-show="task.description" x-text="task.description"></div>

                <!-- 되돌리기 사유 표시 -->
                <div x-show="task.status_revert_reason"
                     style="font-size:0.8rem; color:#b45309; margin-top:0.35rem;">
                    되돌림 사유: <span x-text="task.status_revert_reason"></span>
                </div>

                <!-- 상태 변경 버튼 -->
                <div class="task-actions" x-show="!isPastDate()">
                    <!-- 담당자: 자신의 과업만 순방향 -->
                    <?php if ($currentUser['role'] === 'staff'): ?>
                    <template x-if="task.assignee_id == <?= $currentUser['id'] ?> && nextStatus(task.status)">
                        <button class="btn-status" @click="updateStatus(task.id, nextStatus(task.status))"
                                x-text="nextStatusLabel(task.status)"></button>
                    </template>
                    <?php endif; ?>

                    <!-- 대표: 순방향 + 역방향 -->
                    <?php if ($currentUser['role'] === 'admin'): ?>
                    <template x-if="nextStatus(task.status)">
                        <button class="btn-status" @click="updateStatus(task.id, nextStatus(task.status))"
                                x-text="nextStatusLabel(task.status)"></button>
                    </template>
                    <template x-if="prevStatus(task.status)">
                        <button class="btn-revert" @click="promptRevert(task)">되돌리기</button>
                    </template>
                    <?php endif; ?>
                </div>
            </div>
        </template>
    </div>

    <!-- 되돌리기 모달 (admin) -->
    <?php if ($currentUser['role'] === 'admin'): ?>
    <div x-show="revertModal.show" x-cloak class="modal-overlay" @click.self="revertModal.show = false">
        <div class="modal-card">
            <h3 style="margin-top:0;">상태 되돌리기</h3>
            <p class="text-sm text-muted" x-text="'과업: ' + (revertModal.task?.title || '')"></p>
            <label>
                되돌릴 상태
                <select x-model="revertModal.targetStatus" style="margin-bottom:0.75rem;">
                    <template x-for="s in revertableStatuses()" :key="s">
                        <option :value="s" x-text="statusLabel(s)"></option>
                    </template>
                </select>
            </label>
            <label>
                사유 (필수)
                <textarea x-model="revertModal.reason" rows="2" placeholder="되돌리기 사유를 입력하세요"></textarea>
            </label>
            <div style="display:flex; gap:0.5rem; margin-top:0.75rem;">
                <button @click="executeRevert()" class="btn-submit"
                        :disabled="!revertModal.reason.trim()">확인</button>
                <button @click="revertModal.show = false" class="btn-cancel">취소</button>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function taskBoard() {
    return {
        selectedDate: new Date().toISOString().slice(0, 10),
        tasks: [],
        stats: { total: 0, completed: 0, rate: 0 },
        filterAssignee: null,
        loading: false,
        showCreateForm: false,
        newTask: { title: '', description: '', assignee_id: '' },
        createError: '',
        revertModal: { show: false, task: null, targetStatus: '', reason: '' },

        init() {
            this.loadTasks();
        },

        isPastDate() {
            return this.selectedDate < new Date().toISOString().slice(0, 10);
        },

        async loadTasks() {
            this.loading = true;
            try {
                let url = `/tentme/api/tasks.php?date=${this.selectedDate}`;
                if (this.filterAssignee) url += `&assignee=${this.filterAssignee}`;

                const [tasksRes, statsRes] = await Promise.all([
                    fetch(url).then(r => r.json()),
                    fetch(`/tentme/api/tasks.php?action=stats&date=${this.selectedDate}`).then(r => r.json()),
                ]);

                this.tasks = tasksRes.tasks || [];
                this.stats = statsRes.stats || { total: 0, completed: 0, rate: 0 };
            } catch (e) {
                console.error(e);
            }
            this.loading = false;
        },

        statusLabel(s) {
            return { pending: '대기', in_progress: '진행중', review_requested: '검수요청', completed: '완료' }[s] || s;
        },

        nextStatus(s) {
            return { pending: 'in_progress', in_progress: 'review_requested', review_requested: 'completed' }[s] || null;
        },

        nextStatusLabel(s) {
            const next = this.nextStatus(s);
            if (!next) return '';
            return { in_progress: '진행 시작', review_requested: '검수 요청', completed: '완료 처리' }[next] || '';
        },

        prevStatus(s) {
            return { in_progress: 'pending', review_requested: 'in_progress', completed: 'review_requested' }[s] || null;
        },

        revertableStatuses() {
            if (!this.revertModal.task) return [];
            const order = ['pending', 'in_progress', 'review_requested', 'completed'];
            const idx = order.indexOf(this.revertModal.task.status);
            return order.slice(0, idx);
        },

        async updateStatus(taskId, newStatus) {
            const res = await fetch('/tentme/api/tasks.php?action=update_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    task_id: taskId,
                    status: newStatus,
                    csrf_token: window.TENTME.csrfToken,
                }),
            });
            const result = await res.json();
            if (result.success) {
                this.loadTasks();
            } else {
                alert(result.error || '상태 변경에 실패했습니다.');
            }
        },

        promptRevert(task) {
            this.revertModal = {
                show: true,
                task: task,
                targetStatus: this.prevStatus(task.status) || 'pending',
                reason: '',
            };
        },

        async executeRevert() {
            const res = await fetch('/tentme/api/tasks.php?action=update_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    task_id: this.revertModal.task.id,
                    status: this.revertModal.targetStatus,
                    revert_reason: this.revertModal.reason,
                    csrf_token: window.TENTME.csrfToken,
                }),
            });
            const result = await res.json();
            if (result.success) {
                this.revertModal.show = false;
                this.loadTasks();
            } else {
                alert(result.error || '되돌리기에 실패했습니다.');
            }
        },

        async createTask() {
            this.createError = '';
            const res = await fetch('/tentme/api/tasks.php?action=create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    title: this.newTask.title,
                    description: this.newTask.description,
                    assignee_id: this.newTask.assignee_id,
                    task_date: this.selectedDate,
                    csrf_token: window.TENTME.csrfToken,
                }),
            });
            const result = await res.json();
            if (result.success) {
                this.newTask = { title: '', description: '', assignee_id: '' };
                this.showCreateForm = false;
                this.loadTasks();
            } else {
                this.createError = result.error || '생성에 실패했습니다.';
            }
        },
    };
}
</script>

<?php
$pageContent = ob_get_clean();
require __DIR__ . '/layout.php';
?>
