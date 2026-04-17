-- ============================================================
-- 002: 로그인 실패 추적 컬럼 추가
-- ============================================================

USE tentme;

ALTER TABLE users
    ADD COLUMN login_attempts INT DEFAULT 0 AFTER created_at,
    ADD COLUMN locked_until DATETIME DEFAULT NULL AFTER login_attempts;
