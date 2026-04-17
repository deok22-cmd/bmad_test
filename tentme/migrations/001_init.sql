-- ============================================================
-- 텐트깔끄미 AI 마케팅 협업 시스템 - 초기 스키마
-- Migration: 001_init.sql
-- 대상 DB: tentme (MariaDB 12.1.2, utf8mb4)
-- ============================================================

USE tentme;

-- -----------------------------------------------------------
-- 1. users — 사용자 (3명 고정)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    display_name VARCHAR(50) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL,
    is_absent TINYINT(1) DEFAULT 0,
    substitute_id INT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (substitute_id) REFERENCES users(id)
    -- substitute_id != id 제약은 애플리케이션 레이어에서 검증 (MariaDB 12 AUTO_INCREMENT CHECK 제한)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 2. channels — 마케팅 채널
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS channels (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    tier ENUM('core', 'experiment', 'standby') DEFAULT 'standby',
    assignee_id INT DEFAULT NULL,
    daily_target INT DEFAULT 1,
    color VARCHAR(7) DEFAULT '#3B82F6',
    tier_changed_at DATETIME DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (assignee_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 3. topics — 주제 (승인/사전승인 풀)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS topics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content_type ENUM('ba_photo','review','care_tips','urethane','resale','perception','seasonal','faq','trend_analysis','keyword_trend') DEFAULT NULL,
    status ENUM('suggested', 'approved', 'pool', 'used', 'rejected') DEFAULT 'suggested',
    suggested_by ENUM('ai', 'admin', 'staff') DEFAULT 'ai',
    approved_by INT DEFAULT NULL,
    approved_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 4. drafts — AI 원고
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS drafts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    topic_id INT NOT NULL,
    channel_id INT NOT NULL,
    assignee_id INT NOT NULL,
    mode ENUM('spread', 'individual') NOT NULL,
    status ENUM('generating', 'generated', 'review', 'revision_requested', 'approved', 'published', 'failed') DEFAULT 'generating',
    current_content MEDIUMTEXT,
    revision_count INT DEFAULT 0,
    revision_note TEXT DEFAULT NULL,
    published_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (topic_id) REFERENCES topics(id),
    FOREIGN KEY (channel_id) REFERENCES channels(id),
    FOREIGN KEY (assignee_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 5. draft_versions — 원고 버전 히스토리
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS draft_versions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    draft_id INT NOT NULL,
    version_num INT NOT NULL,
    content MEDIUMTEXT NOT NULL,
    revision_note TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (draft_id) REFERENCES drafts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 6. tasks — 과업 보드
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    assignee_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    status ENUM('pending', 'in_progress', 'review_requested', 'completed') DEFAULT 'pending',
    task_date DATE NOT NULL,
    draft_id INT DEFAULT NULL,
    calendar_entry_id INT DEFAULT NULL,
    status_reverted_by INT DEFAULT NULL,
    status_revert_reason TEXT DEFAULT NULL,
    completed_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assignee_id) REFERENCES users(id),
    FOREIGN KEY (draft_id) REFERENCES drafts(id),
    FOREIGN KEY (status_reverted_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 7. ai_queue — AI 요청 큐
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS ai_queue (
    id INT PRIMARY KEY AUTO_INCREMENT,
    requested_by INT NOT NULL,
    request_type ENUM('draft', 'revision', 'spread', 'tone_convert') NOT NULL,
    related_draft_id INT DEFAULT NULL,
    status ENUM('waiting', 'processing', 'completed', 'failed') DEFAULT 'waiting',
    error_message TEXT DEFAULT NULL,
    started_at DATETIME DEFAULT NULL,
    completed_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requested_by) REFERENCES users(id),
    FOREIGN KEY (related_draft_id) REFERENCES drafts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 8. notifications — 알림 로그
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT DEFAULT NULL,
    channel ENUM('web_push', 'in_app', 'kakao') NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 9. push_subscriptions — 웹푸시 구독 정보
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS push_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    endpoint TEXT NOT NULL,
    p256dh VARCHAR(500) NOT NULL,
    auth VARCHAR(500) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 인덱스 정의 (섹션 3.3)
-- ============================================================

-- 과업 보드
CREATE INDEX idx_tasks_date ON tasks(task_date);
CREATE INDEX idx_tasks_assignee ON tasks(assignee_id);
CREATE INDEX idx_tasks_status ON tasks(status);

-- 원고
CREATE INDEX idx_drafts_status ON drafts(status);
CREATE INDEX idx_drafts_assignee ON drafts(assignee_id);
CREATE INDEX idx_drafts_topic ON drafts(topic_id);

-- AI 큐
CREATE INDEX idx_queue_status ON ai_queue(status);

-- 알림
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);

-- 주제
CREATE INDEX idx_topics_status ON topics(status);

-- ============================================================
-- 초기 데이터: 사용자 3명
-- 초기 비밀번호: tentme2026 (첫 로그인 후 변경 유도)
-- ============================================================

INSERT INTO users (username, password_hash, display_name, role) VALUES
('admin', '$2y$12$7lkS8w17Ck2HwEKVLaRmtuYjp6QVEYVC8uNi95.M4FeL3dBhBYbDC', '조성덕', 'admin'),
('sunkyung', '$2y$12$7lkS8w17Ck2HwEKVLaRmtuYjp6QVEYVC8uNi95.M4FeL3dBhBYbDC', '조선경', 'staff'),
('chanhee', '$2y$12$7lkS8w17Ck2HwEKVLaRmtuYjp6QVEYVC8uNi95.M4FeL3dBhBYbDC', '조찬희', 'staff');

-- ============================================================
-- 초기 데이터: 채널 4개
-- 네이버 블로그(core), 캠핑카페(core), 인스타그램(experiment), 당근마켓(experiment)
-- assignee_id: 조선경=2, 조찬희=3
-- ============================================================

INSERT INTO channels (name, tier, assignee_id, daily_target, color) VALUES
('네이버 블로그', 'core', 3, 1, '#2DB400'),
('캠핑카페', 'core', 3, 1, '#FF6B35'),
('인스타그램', 'experiment', 2, 1, '#E4405F'),
('당근마켓', 'experiment', 2, 1, '#FF6F0F');
