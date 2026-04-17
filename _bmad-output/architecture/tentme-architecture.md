# 텐트깔끄미 AI 마케팅 협업 시스템 — 기술 아키텍처 문서

**버전:** 1.2
**작성일:** 2026-04-17
**기반 문서:** tentme-collab-prd.md (v1.3)
**대상 환경:** AWS Lightsail (Bitnami LAMP)

---

## 1. 시스템 아키텍처 개요

### 1.1 아키텍처 다이어그램

```
┌─────────────────────────────────────────────────────┐
│                    클라이언트                          │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐           │
│  │ PC 브라우저 │  │ 모바일 브라우저│  │ 카카오톡   │           │
│  └─────┬────┘  └─────┬────┘  └─────┬────┘           │
└────────┼─────────────┼─────────────┼────────────────┘
         │             │             │
         └──────┬──────┘             │
                ▼                    │
┌───────────────────────────┐        │
│   Apache 2.4.66           │        │
│   ┌───────────────────┐   │        │
│   │   PHP 8.5.2       │   │        │
│   │                   │   │        │
│   │  ┌─────────────┐  │   │        │
│   │  │ 라우터/컨트롤러│  │   │        │
│   │  └──────┬──────┘  │   │        │
│   │         │         │   │        │
│   │  ┌──────┴──────┐  │   │        │
│   │  │ 서비스 레이어 │  │   │        │
│   │  │             │  │   │        │
│   │  │ ┌─────────┐ │  │   │        │
│   │  │ │ AI 서비스│ │──┼───┼──→ Claude API (HTTPS)
│   │  │ └─────────┘ │  │   │
│   │  │ ┌─────────┐ │  │   │
│   │  │ │알림 서비스│ │──┼───┼──→ 카카오 알림톡 API
│   │  │ └─────────┘ │  │   │
│   │  │ ┌─────────┐ │  │   │
│   │  │ │큐 매니저 │ │  │   │
│   │  │ └─────────┘ │  │   │
│   │  └─────────────┘  │   │
│   └────────┬──────────┘   │
│            │              │
│   ┌────────▼──────────┐   │
│   │  MariaDB 12.1.2   │   │
│   └───────────────────┘   │
│                           │
│   ┌───────────────────┐   │
│   │  /uploads (파일)   │   │
│   └───────────────────┘   │
└───────────────────────────┘
  AWS Lightsail (Debian 12)
  2코어 / 945MB RAM / 40GB SSD
```

### 1.2 기술 스택

| 레이어 | 기술 | 선택 이유 |
|--------|------|-----------|
| 프론트엔드 | HTML/CSS + Alpine.js + Fetch API | 빌드 도구 불필요, Alpine.js로 UI 상태 관리 (AI 작업실 복잡도 대응) |
| CSS 프레임워크 | Pico CSS 또는 Simple.css | 경량, 클래스 최소화, 모바일 반응형 기본 제공 |
| 백엔드 | PHP 8.5.2 | 서버에 이미 설치, 추가 설정 없음 |
| DB | MariaDB 12.1.2 | 서버에 이미 설치, phpMyAdmin 관리 가능 |
| 웹서버 | Apache 2.4.66 | Bitnami LAMP 기본 |
| AI | Claude API (Sonnet + Haiku) | Sonnet=초안 생성, Haiku=톤 변환 등 경량 작업 |
| 알림 | Web Push API (VAPID + web-push-php) + 카카오 알림톡 | 웹푸시=무료, 카톡=비즈메시지 API (건당 ~10원) |
| 파일 저장 | 로컬 디스크 (/uploads) | 외부 스토리지 불필요 (10GB 한도) |

> **기술 선택 참고:** Node.js/React 등 프레임워크는 서버 RAM 945MB 제약과 상주 프로세스 메모리 부담으로 배제. PHP의 요청별 프로세스 모델이 3명 사용자 환경에서 최적. 프론트엔드는 Alpine.js(~17KB)를 채택하여 AI 원고 작업실의 단계별 확인, 버전 비교, 확산 모드 등 복잡한 UI 상태를 관리.

---

## 2. 디렉토리 구조

```
/opt/bitnami/apache/htdocs/tentme/
│
├── index.php                    # 엔트리 포인트 (라우터)
├── .htaccess                    # URL 리라이팅
├── config.php                   # DB, API 키 등 설정 (환경변수 로드)
│
├── api/                         # AJAX 엔드포인트
│   ├── tasks.php                # 과업 보드 CRUD
│   ├── drafts.php               # AI 원고 작업실
│   ├── calendar.php             # 콘텐츠 캘린더
│   ├── channels.php             # 채널 실적/등급
│   ├── materials.php            # 소재 수집함
│   ├── notifications.php        # 알림
│   ├── auth.php                 # 인증
│   └── queue.php                # AI 큐 상태 조회
│
├── services/                    # 비즈니스 로직
│   ├── ClaudeService.php        # Claude API 호출, 프롬프트 관리
│   ├── QueueService.php         # AI 요청 큐 관리 (동시 1건 제한)
│   ├── NotificationService.php  # 웹푸시 + 카톡 알림
│   ├── ImageService.php         # 이미지 리사이징, 포맷 변환
│   └── AuthService.php          # 로그인, 세션 관리
│
├── templates/                   # 채널별 표준 틀
│   ├── template-blog.md
│   ├── template-instagram.md
│   ├── template-danggeun.md
│   └── template-cafe.md
│
├── reference/                   # 참조 자료
│   └── tentme-info.md           # 텐트깔끄미 상세정보 (팩트체크용)
│
├── views/                       # HTML 페이지
│   ├── layout.php               # 공통 레이아웃 (헤더, 네비게이션, 알림 배지)
│   ├── login.php
│   ├── dashboard.php            # 오늘의 과업 보드
│   ├── writing-studio.php       # AI 원고 작업실
│   ├── calendar.php             # 콘텐츠 캘린더
│   ├── channel-stats.php        # 채널별 실적
│   └── materials.php            # 소재 수집함
│
├── assets/                      # 정적 파일
│   ├── css/
│   │   ├── pico.min.css         # CSS 프레임워크
│   │   └── app.css              # 커스텀 스타일
│   ├── js/
│   │   ├── alpine.min.js         # Alpine.js (~17KB, 경량 상태 관리)
│   │   ├── app.js               # 공통 (AJAX, 알림, localStorage 복원)
│   │   ├── dashboard.js         # 과업 보드 UI
│   │   ├── writing-studio.js    # AI 원고 작업실 UI
│   │   ├── calendar.js          # 캘린더 UI
│   │   ├── channel-stats.js     # 실적 차트
│   │   └── materials.js         # 소재 업로드/태깅
│   └── sw.js                    # Service Worker (웹푸시)
│
└── uploads/                     # 소재 이미지 저장
    └── YYYY/MM/                 # 년/월 폴더로 정리
```

---

## 3. 데이터베이스 스키마

### 3.1 ERD 개요

```
users ──< tasks
users ──< drafts
users ──< materials
channels ──< drafts
channels ──< calendar_entries
drafts ──< draft_versions
drafts ──< tasks
calendar_entries ──< tasks
topics ──< drafts
```

### 3.2 테이블 정의

#### `users` — 사용자 (3명 고정)
```sql
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    display_name VARCHAR(50) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL,
    is_absent TINYINT(1) DEFAULT 0,        -- 부재 설정
    substitute_id INT DEFAULT NULL,         -- 대행자 ID
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (substitute_id) REFERENCES users(id),
    CHECK (substitute_id != id)             -- 자기 자신을 대행자로 지정 불가
);
```

#### `channels` — 마케팅 채널
```sql
CREATE TABLE channels (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,             -- "네이버 블로그", "인스타그램" 등
    tier ENUM('core', 'experiment', 'standby') DEFAULT 'standby',
    assignee_id INT DEFAULT NULL,           -- 담당자
    daily_target INT DEFAULT 1,             -- 일일 목표 발행 건수
    color VARCHAR(7) DEFAULT '#3B82F6',     -- 캘린더 색상
    tier_changed_at DATETIME DEFAULT NULL,  -- 등급 변경일 (4주 추적용)
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (assignee_id) REFERENCES users(id)
);
```

#### `topics` — 주제 (승인/사전승인 풀)
```sql
CREATE TABLE topics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content_type ENUM('ba_photo','review','care_tips','urethane','resale','perception','seasonal','faq','trend_analysis','keyword_trend') DEFAULT NULL,
    status ENUM('suggested', 'approved', 'pool', 'used', 'rejected') DEFAULT 'suggested',
    -- suggested=AI추천, approved=대표승인, pool=사전승인풀, used=사용됨, rejected=반려
    suggested_by ENUM('ai', 'admin', 'staff') DEFAULT 'ai',
    approved_by INT DEFAULT NULL,
    approved_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (approved_by) REFERENCES users(id)
);
```

#### `drafts` — AI 원고
```sql
CREATE TABLE drafts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    topic_id INT NOT NULL,
    channel_id INT NOT NULL,
    assignee_id INT NOT NULL,               -- 담당자
    mode ENUM('spread', 'individual') NOT NULL,  -- 확산/개별 모드
    status ENUM('generating', 'generated', 'review', 'revision_requested', 'approved', 'published', 'failed') DEFAULT 'generating',
    -- 상태 머신 규칙 (API 레이어에서 강제):
    -- generating → generated | failed
    -- generated → review
    -- review → approved | revision_requested
    -- revision_requested → generating (AI 재작성)
    -- approved → published
    -- failed → generating (재시도)
    current_content MEDIUMTEXT,              -- 현재 원고 (MEDIUMTEXT: 최대 16MB, 다국어 장문 대응)
    revision_count INT DEFAULT 0,           -- 수정 요청 횟수 (최대 3)
    revision_note TEXT DEFAULT NULL,         -- 최근 수정 요청 내용
    published_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (topic_id) REFERENCES topics(id),
    FOREIGN KEY (channel_id) REFERENCES channels(id),
    FOREIGN KEY (assignee_id) REFERENCES users(id)
);
```

#### `draft_versions` — 원고 버전 히스토리
```sql
CREATE TABLE draft_versions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    draft_id INT NOT NULL,
    version_num INT NOT NULL,
    content MEDIUMTEXT NOT NULL,
    revision_note TEXT DEFAULT NULL,         -- 이 버전을 만든 수정 요청 내용
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (draft_id) REFERENCES drafts(id) ON DELETE CASCADE
);
```

#### `calendar_entries` — 콘텐츠 캘린더
```sql
CREATE TABLE calendar_entries (
    id INT PRIMARY KEY AUTO_INCREMENT,
    channel_id INT NOT NULL,
    scheduled_date DATE NOT NULL,
    content_type ENUM('ba_photo','review','care_tips','urethane','resale','perception','seasonal','faq','trend_analysis','keyword_trend') DEFAULT NULL,
    title VARCHAR(200) DEFAULT NULL,
    status ENUM('planned', 'writing', 'published') DEFAULT 'planned',
    draft_id INT DEFAULT NULL,              -- 연결된 원고
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (channel_id) REFERENCES channels(id),
    FOREIGN KEY (draft_id) REFERENCES drafts(id) ON DELETE SET NULL
);
```

#### `tasks` — 과업 보드
```sql
CREATE TABLE tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    assignee_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    status ENUM('pending', 'in_progress', 'review_requested', 'completed') DEFAULT 'pending',
    task_date DATE NOT NULL,
    draft_id INT DEFAULT NULL,              -- 연결된 원고
    calendar_entry_id INT DEFAULT NULL,     -- 연결된 캘린더 항목
    status_reverted_by INT DEFAULT NULL,    -- 상태 되돌린 사람 (대표만)
    status_revert_reason TEXT DEFAULT NULL,  -- 되돌리기 사유
    completed_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assignee_id) REFERENCES users(id),
    FOREIGN KEY (draft_id) REFERENCES drafts(id),
    FOREIGN KEY (calendar_entry_id) REFERENCES calendar_entries(id)
);
```

#### `materials` — 소재 수집함
```sql
CREATE TABLE materials (
    id INT PRIMARY KEY AUTO_INCREMENT,
    uploaded_by INT NOT NULL,
    type ENUM('photo', 'memo') NOT NULL,
    file_path VARCHAR(500) DEFAULT NULL,     -- 사진 경로
    file_size BIGINT DEFAULT NULL,            -- 바이트 (SUM 집계 시 오버플로 방지)
    memo TEXT DEFAULT NULL,                  -- 텍스트 메모
    tags VARCHAR(500) DEFAULT NULL,          -- 쉼표 구분 태그
    usage_status ENUM('unused', 'used') DEFAULT 'unused',
    used_in_draft_id INT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id),
    FOREIGN KEY (used_in_draft_id) REFERENCES drafts(id)
);
```

#### `ai_queue` — AI 요청 큐
```sql
CREATE TABLE ai_queue (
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
);
```

#### `notifications` — 알림 로그
```sql
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,               -- 'topic_ready', 'draft_ready', 'revision_done', 'daily_report' 등
    title VARCHAR(200) NOT NULL,
    message TEXT DEFAULT NULL,
    channel ENUM('web_push', 'in_app', 'kakao') NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

#### `channel_stats` — 외부 성과 수동 입력
```sql
CREATE TABLE channel_stats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    channel_id INT NOT NULL,
    stat_date DATE NOT NULL,
    views INT DEFAULT NULL,                  -- 조회수
    likes INT DEFAULT NULL,                  -- 좋아요/저장
    comments INT DEFAULT NULL,               -- 댓글
    inquiries INT DEFAULT NULL,              -- 문의 전환
    entered_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (channel_id) REFERENCES channels(id),
    FOREIGN KEY (entered_by) REFERENCES users(id),
    UNIQUE KEY (channel_id, stat_date)
);
```

#### `reference_docs` — 참조 자료 신선도 추적
```sql
CREATE TABLE reference_docs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    last_updated DATE NOT NULL,
    alert_threshold_days INT DEFAULT 30
);
```

#### `push_subscriptions` — 웹푸시 구독 정보
```sql
CREATE TABLE push_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    endpoint TEXT NOT NULL,
    p256dh VARCHAR(500) NOT NULL,
    auth VARCHAR(500) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

### 3.3 인덱스 정의

```sql
-- 과업 보드: 날짜별, 담당자별 조회 빈번
CREATE INDEX idx_tasks_date ON tasks(task_date);
CREATE INDEX idx_tasks_assignee ON tasks(assignee_id);
CREATE INDEX idx_tasks_status ON tasks(status);

-- 원고: 상태별, 담당자별 조회
CREATE INDEX idx_drafts_status ON drafts(status);
CREATE INDEX idx_drafts_assignee ON drafts(assignee_id);
CREATE INDEX idx_drafts_topic ON drafts(topic_id);

-- 캘린더: 날짜 범위, 채널별 조회
CREATE INDEX idx_calendar_date ON calendar_entries(scheduled_date);
CREATE INDEX idx_calendar_channel ON calendar_entries(channel_id);

-- AI 큐: 상태별 조회 (waiting/processing 빈번 조회)
CREATE INDEX idx_queue_status ON ai_queue(status);

-- 알림: 사용자별 미읽은 알림 조회
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);

-- 소재: 사용 상태별 조회
CREATE INDEX idx_materials_usage ON materials(usage_status);

-- 주제: 상태별 조회 (pool 잔여 수 등)
CREATE INDEX idx_topics_status ON topics(status);
```

---

## 4. API 설계

### 4.1 API 엔드포인트 목록

모든 API는 `/tentme/api/` 하위에 위치하며, JSON 요청/응답을 사용한다.

**공통 보안 규칙:**
- 모든 API 파일은 `action` 파라미터를 화이트리스트로 검증: 허용된 action이 아니면 즉시 `400 Bad Request` 반환
- 모든 POST 요청에 CSRF 토큰 검증 필수
- 인증되지 않은 요청은 `401 Unauthorized` 반환 (auth.php의 login 액션 제외)

#### 인증
| 메서드 | 경로 | 설명 |
|--------|------|------|
| POST | `/api/auth.php?action=login` | 로그인 |
| POST | `/api/auth.php?action=logout` | 로그아웃 |
| GET | `/api/auth.php?action=me` | 현재 사용자 정보 |

#### 과업 보드
| 메서드 | 경로 | 설명 |
|--------|------|------|
| GET | `/api/tasks.php?date=YYYY-MM-DD` | 날짜별 과업 목록 |
| POST | `/api/tasks.php?action=create` | 과업 생성 (관리자) |
| POST | `/api/tasks.php?action=update_status` | 상태 변경 (순방향만, 역방향은 관리자+사유) |
| GET | `/api/tasks.php?action=stats&date=YYYY-MM-DD` | 일일 달성률 |

#### AI 원고 작업실
| 메서드 | 경로 | 설명 |
|--------|------|------|
| POST | `/api/drafts.php?action=generate` | AI 초안 생성 요청 (큐에 등록) |
| POST | `/api/drafts.php?action=spread` | 확산 모드 생성 요청 |
| POST | `/api/drafts.php?action=revise` | 수정 요청 (빈 입력 검증, 3회 제한) |
| POST | `/api/drafts.php?action=approve` | 원고 승인 |
| POST | `/api/drafts.php?action=publish` | 발행 완료 처리 |
| GET | `/api/drafts.php?action=versions&draft_id=N` | 버전 히스토리 |
| POST | `/api/drafts.php?action=edit` | 수동 편집 (3회 초과 후) |

#### 주제 관리
| 메서드 | 경로 | 설명 |
|--------|------|------|
| GET | `/api/drafts.php?action=topics` | AI 추천 주제 목록 |
| POST | `/api/drafts.php?action=approve_topic` | 주제 승인 (채널 배정 필수) |
| POST | `/api/drafts.php?action=add_to_pool` | 사전 승인 풀에 추가 |
| GET | `/api/drafts.php?action=pool_count` | 사전 승인 풀 잔여 수 |

#### 콘텐츠 캘린더
| 메서드 | 경로 | 설명 |
|--------|------|------|
| GET | `/api/calendar.php?month=YYYY-MM` | 월간 캘린더 데이터 |
| GET | `/api/calendar.php?week=YYYY-WNN` | 주간 캘린더 데이터 |
| POST | `/api/calendar.php?action=create` | 항목 등록 (담당자 미배정 채널 거부) |
| POST | `/api/calendar.php?action=update` | 항목 수정 |
| DELETE | `/api/calendar.php?action=delete` | 항목 삭제 |

#### 채널 관리
| 메서드 | 경로 | 설명 |
|--------|------|------|
| GET | `/api/channels.php` | 채널 목록 + 등급 |
| POST | `/api/channels.php?action=change_tier` | 등급 변경 (기존 캘린더 확인 안내) |
| GET | `/api/channels.php?action=stats` | 발행 실적 |
| POST | `/api/channels.php?action=manual_stats` | 외부 성과 수동 입력 |

#### 소재 수집함
| 메서드 | 경로 | 설명 |
|--------|------|------|
| GET | `/api/materials.php` | 소재 목록 |
| POST | `/api/materials.php?action=upload` | 사진 업로드 (용량 사전 체크, HEIC 변환) |
| POST | `/api/materials.php?action=memo` | 메모 등록 |
| POST | `/api/materials.php?action=tag` | 태그 수정 |
| POST | `/api/materials.php?action=mark_used` | 사용 처리 |
| GET | `/api/materials.php?action=storage_status` | 저장 용량 현황 |

#### AI 큐
| 메서드 | 경로 | 설명 |
|--------|------|------|
| GET | `/api/queue.php?action=status` | 현재 큐 상태 (대기 중 건수, 예상 대기 시간) |

#### 알림
| 메서드 | 경로 | 설명 |
|--------|------|------|
| GET | `/api/notifications.php` | 미읽은 알림 목록 |
| POST | `/api/notifications.php?action=read` | 읽음 처리 |
| POST | `/api/notifications.php?action=subscribe` | 웹푸시 구독 등록 |

### 4.2 인증 방식

- PHP 세션 기반 (`session_start()`)
- 3명 고정 사용자 → 복잡한 토큰 방식 불필요
- 세션 만료: 24시간 (자동 연장)
- 세션 만료 시 클라이언트 측 입력 보존 처리 — 섹션 6.3 참조

---

## 5. AI 연동 설계

### 5.1 Claude API 호출 구조

```php
// ClaudeService.php 핵심 구조
class ClaudeService {
    private string $apiKey;
    private string $referenceDoc;    // 텐트깔끄미_상세정보.md 내용
    private string $templateDir;

    // 단계별 호출
    public function generateOutline(string $topic, string $channel): array;   // 개요 생성
    public function generateDraft(string $outline, string $channel): string;  // 본문 생성
    public function reviseDraft(string $draft, string $instruction): string;  // 수정
    public function spreadToChannels(string $draft, array $channels): array;  // 확산

    // 모델 선택
    private function getModel(string $taskType): string {
        // 초안 생성, 수정 → Sonnet (품질 우선)
        // 톤 변환, 확산 → Haiku (비용 절감)
    }
}
```

### 5.2 프롬프트 구조

```
[시스템 프롬프트]
당신은 텐트깔끄미의 마케팅 콘텐츠 작성 전문가입니다.
아래 참조 자료에 기반해서만 작성하세요. 참조 자료에 없는 정보는 포함하지 마세요.

[참조 자료]
{텐트깔끄미_상세정보.md 내용}

[표준 틀]
{채널별 template-*.md 내용}

[사용자 요청]
주제: {topic}
채널: {channel}
단계: {outline | draft | revision}
수정 지시: {revision_note} (수정 시에만)
```

### 5.3 AI 큐 처리 (동시 1건 제한)

**Race condition 방지:**
```sql
-- 큐 항목 선점 시 행 레벨 락으로 동시 처리 방지
START TRANSACTION;
SELECT id FROM ai_queue WHERE status = 'waiting' ORDER BY created_at ASC LIMIT 1 FOR UPDATE;
UPDATE ai_queue SET status = 'processing', started_at = NOW() WHERE id = ?;
COMMIT;
```

**좀비 프로세스 감지:**
```sql
-- 5분 이상 processing 상태인 항목은 실패 처리 (API 타임아웃 또는 프로세스 크래시)
UPDATE ai_queue SET status = 'failed', error_message = 'Processing timeout (5min)'
WHERE status = 'processing' AND started_at < NOW() - INTERVAL 5 MINUTE;
```

**처리 흐름:**
```
1. 요청 → ai_queue 테이블에 INSERT (status=waiting)
2. QueueService: SELECT ... FOR UPDATE로 동시 처리 방지
     → 먼저 좀비 프로세스 감지 (5분 초과 processing → failed로 전환)
     → processing 중인 건이 있는가?
         YES → "대기 중" 응답 (예상 대기 시간 포함)
         NO  → status=processing으로 변경 (트랜잭션 내) → Claude API 호출
              → 완료 시 status=completed, 결과 저장
              → 연결된 task의 상태도 동기화 (실패 시 task에 '초안 생성 실패 — 재시도' 표시)
              → 알림 발송
3. 다음 waiting 건 처리 트리거: 아래 두 가지 방식 병행
     a) 현재 요청의 API 호출 완료 후 같은 프로세스 내에서 다음 waiting 건 자동 실행
     b) cron job (매 1분): 좀비 감지 + waiting 건이 있고 processing 건이 없으면 실행
     ※ cron worker도 반드시 SELECT ... FOR UPDATE 트랜잭션 사용 (inline 트리거와의 중복 방지)
```

**queue-worker.php 안전 장치:**
```php
// queue-worker.php
set_time_limit(120);  // 최대 2분 실행 제한 (Claude API 타임아웃 대비)
// 좀비 감지 먼저 실행
// SELECT ... FOR UPDATE로 waiting 건 선점
// Claude API 호출 (curl timeout: 90초)
// 실패 시 status='failed' + error_message 기록
```

**cron 설정:**
```bash
# /etc/cron.d/tentme-queue
* * * * * bitnami /opt/bitnami/php/bin/php /opt/bitnami/apache/htdocs/tentme/services/queue-worker.php
```

**클라이언트 대기 UI:** 클라이언트는 10초 간격으로 `/api/queue.php?action=status`를 폴링하여 상태 확인. 완료 시 자동 새로고침 + 알림 표시.

> **향후 개선:** PHP SSE(Server-Sent Events)로 전환하면 폴링 없이 실시간 완료 알림 가능. Phase 1에서는 폴링으로 시작.

### 5.4 참조 자료 신선도 관리

- `reference_docs` 테이블에서 `last_updated` 추적
- 대시보드 로그인 시 30일 초과 여부 체크
- 초과 시 상단에 경고 배너: "참조 자료(텐트깔끄미 상세정보)가 {N}일 전에 마지막으로 업데이트되었습니다. 가격/기간 정보가 최신인지 확인해주세요."
- 대표만 참조 자료를 업데이트(업로드)할 수 있음

---

## 6. 프론트엔드 설계

### 6.1 페이지 구조

```
┌──────────────────────────────────┐
│ 헤더: 로고 + 네비게이션 + 알림 배지   │
├──────────────────────────────────┤
│                                  │
│         메인 콘텐츠 영역            │
│                                  │
├──────────────────────────────────┤
│ 모바일: 하단 탭 네비게이션            │
└──────────────────────────────────┘
```

**네비게이션 항목:**
1. 과업 보드 (홈)
2. AI 작업실
3. 캘린더
4. 실적
5. 소재함

### 6.2 모바일 대응

- CSS 미디어 쿼리로 반응형 (768px 브레이크포인트)
- 모바일: 하단 탭 네비게이션 (5개 아이콘)
- 터치 타겟: 최소 44px
- 소재 업로드: `<input type="file" accept="image/*" capture="environment">` (카메라 직접 촬영)
- 태그 선택: 칩 UI (미리 정의된 태그 클릭)

### 6.3 localStorage 활용

```javascript
// 세션 만료 대비 자동 저장 (Safari 프라이빗 모드 등 localStorage 제한 대비)
window.addEventListener('beforeunload', () => {
    try {
        const formData = collectCurrentFormState();
        localStorage.setItem('tentme_unsaved', JSON.stringify(formData));
    } catch (e) {
        // localStorage 쿼터 초과 또는 프라이빗 모드 — silent fail
    }
});

// 페이지 로드 시 복원
window.addEventListener('load', () => {
    try {
        const saved = localStorage.getItem('tentme_unsaved');
        if (saved) restoreFormState(JSON.parse(saved));
    } catch (e) {
        // 파싱 실패 시 무시
    }
});
```

### 6.4 알림 처리

**웹푸시 구현 (VAPID 방식):**

서버 측 의존성: `composer require minishlink/web-push` (web-push-php 라이브러리)

```javascript
// 1. Service Worker 등록
navigator.serviceWorker.register('/tentme/assets/sw.js');

// 2. 웹푸시 권한 요청 + 구독
async function subscribePush() {
    const permission = await Notification.requestPermission();
    if (permission === 'denied') {
        enableInAppNotifications();  // 인앱 배지/배너 모드로 전환
        return;
    }
    const reg = await navigator.serviceWorker.ready;
    const subscription = await reg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: VAPID_PUBLIC_KEY  // 서버에서 전달
    });
    // 구독 정보를 서버에 저장 → push_subscriptions 테이블
    // 서버 측: 동일 user_id의 기존 구독 삭제 후 새 구독 INSERT (UPSERT)
    // → 브라우저 변경/재구독 시 stale endpoint 방지
    await fetch('/tentme/api/notifications.php?action=subscribe', {
        method: 'POST',
        body: JSON.stringify(subscription)
    });
}

// 3. 인앱 알림 (웹푸시 거부 시 대체)
function showInAppNotification(title, message) {
    updateBadgeCount();
    showTopBanner(title, message);
}
```

**카카오 알림톡 사전 준비:**
1. 카카오 비즈니스 가입 → 발신 프로필(@텐트깔끄미) 등록
2. 알림톡 메시지 템플릿 사전 심사 (카카오 승인 필요, 3~5영업일)
3. 건당 비용: ~8~15원 (일 5~10건 기준 월 약 1,500~4,500원)
4. Phase 2에서 구현, Phase 1에서는 웹푸시 + 인앱 알림만 사용

---

## 7. 이미지 처리 파이프라인

```
모바일/PC에서 업로드
    │
    ▼
용량 사전 체크 (잔여 공간 확인)
    │ 부족 시 → 에러 + "사용 완료 소재 삭제 안내"
    ▼
포맷 확인 (JPEG, PNG, HEIC)
    │ HEIC → JPEG 변환 (Imagick + libheif 필수, 아래 사전 확인 참조)
    │ PNG → JPEG 변환 (GD로 처리 가능)
    ▼
리사이징 (장변 1920px 이하)
    │
    ▼
JPEG 압축 (품질 80%)
    │
    ▼
/uploads/YYYY/MM/ 에 저장
    │
    ▼
materials 테이블에 메타데이터 저장
```

**PHP 이미지 처리:**
```php
// ImageService.php
class ImageService {
    const MAX_DIMENSION = 1920;
    const JPEG_QUALITY = 80;
    const MAX_FILE_SIZE = 5 * 1024 * 1024;  // 5MB
    const MAX_TOTAL_STORAGE = 10 * 1024 * 1024 * 1024;  // 10GB

    public function processUpload(array $file): string;      // 변환+저장, 경로 반환
    public function checkStorageAvailable(int $fileSize): bool;
    public function getStorageUsage(): array;                 // 사용량/한도
    private function convertHeicToJpeg(string $path): string;
    private function resizeImage(string $path): void;
}
```

**HEIC 변환 사전 확인 (배포 전 필수):**
```bash
# 서버에서 Imagick + libheif 지원 여부 확인
php -r "echo Imagick::queryFormats('HEIC') ? 'HEIC supported' : 'HEIC NOT supported';"

# 미지원 시 설치
sudo apt-get install libheif-dev
sudo pecl install imagick
# 또는 대안: 클라이언트 측에서 JavaScript로 HEIC→JPEG 변환 후 업로드 (heic2any 라이브러리)
```

---

## 8. 보안 설계

### 8.1 인증/인가

| 항목 | 구현 |
|------|------|
| 비밀번호 저장 | `password_hash()` (bcrypt) |
| 세션 | PHP 세션, HttpOnly + Secure 쿠키 |
| CSRF 방지 | 세션 기반 CSRF 토큰 |
| 권한 체크 | 모든 API에서 역할(admin/staff) 확인 |

### 8.2 API 보안

| 항목 | 구현 |
|------|------|
| Claude API 키 | `.env` 파일 → `config.php`에서 로드, 웹 접근 차단 (.htaccess) |
| 입력 검증 | 모든 사용자 입력 이스케이핑 (PDO prepared statements) |
| 파일 업로드 | MIME 타입 검증 + 확장자 제한 + 서버 측 재인코딩 |
| Rate limiting | AI API 호출: 큐로 자연 제한 / 로그인 시도: 5회 실패 시 5분 잠금 |

### 8.3 접근 차단 규칙

**루트 `.htaccess` (프로젝트 루트):**
```apache
# 환경 파일 접근 차단
<Files ".env">
    Require all denied
</Files>

# .md 파일 직접 접근 차단
<FilesMatch "\.md$">
    Require all denied
</FilesMatch>
```

**`reference/.htaccess` (하위 디렉토리별 별도 .htaccess):**
```apache
Require all denied
```

**`templates/.htaccess`:**
```apache
Require all denied
```

**`services/.htaccess`:**
```apache
Require all denied
```

> 주의: `.htaccess`에서는 `<Directory>` 디렉티브를 사용할 수 없음. 하위 디렉토리를 보호하려면 각 디렉토리에 별도 `.htaccess` 파일을 배치.

---

## 9. 배포 전략

### 9.1 배포 방식

```
로컬 개발 → SSH로 서버에 파일 전송 → Apache 자동 반영
```

- PHP는 빌드 과정이 없으므로 파일 복사만으로 배포 완료
- DB 마이그레이션: SQL 파일을 phpMyAdmin 또는 CLI로 실행

### 9.2 배포 명령어

```bash
# 로컬에서 서버로 배포
scp -i ${SSH_KEY_PATH} -r ./tentme/ ${SSH_USER}@${SERVER_IP}:/opt/bitnami/apache/htdocs/tentme/

# DB 마이그레이션
ssh -i ${SSH_KEY_PATH} ${SSH_USER}@${SERVER_IP} \
  "/opt/bitnami/mariadb/bin/mysql -u root -p < /opt/bitnami/apache/htdocs/tentme/migrations/001_init.sql"
```

> 실제 접속 정보(IP, SSH 키 경로 등)는 별도 보안 채널로 관리. 문서에 하드코딩하지 않음.

### 9.3 환경 설정

```php
// config.php
<?php

// .env 파일 로드 (Apache SetEnv 대신 직접 파싱)
// PHP에서 getenv()는 .env를 자동으로 읽지 않으므로 직접 로드 필요
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (!str_contains($line, '=')) continue;  // '=' 없는 잘못된 행 무시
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
    ],
    'claude' => [
        'api_key'    => getenv('CLAUDE_API_KEY'),
        'model_main' => 'claude-sonnet-4-6',     // 초안 생성
        'model_light' => 'claude-haiku-4-5',      // 톤 변환
    ],
    'kakao' => [
        'api_key' => getenv('KAKAO_API_KEY'),     // 비즈메시지 API 키
    ],
    'vapid' => [
        'public_key'  => getenv('VAPID_PUBLIC_KEY'),
        'private_key' => getenv('VAPID_PRIVATE_KEY'),
        'subject'     => 'mailto:deok22@gmail.com',
    ],
    'upload' => [
        'max_file_size'    => 5 * 1024 * 1024,
        'max_total_storage' => 10 * 1024 * 1024 * 1024,
        'upload_dir'       => __DIR__ . '/uploads',
    ],
];
```

---

## 10. Phase별 구현 범위

### Phase 1 — MVP (1~2주)

| 구성요소 | 구현 내용 |
|----------|-----------|
| DB | users, topics, drafts, draft_versions, tasks, ai_queue, notifications 테이블 |
| 인증 | 로그인/로그아웃, 세션 관리 |
| 과업 보드 | CRUD, 상태 변경 (순방향 제한), 달성률 |
| AI 원고 작업실 | 기본 초안 생성, 수정 요청 (3회 제한), 수동 편집, 버전 비교 |
| 알림 | 웹푸시 + 인앱 배지 (카톡은 Phase 2) |
| AI 큐 | 동시 1건 제한, 대기 상태 표시 |

### Phase 2 — 확장 (1~2주)

| 구성요소 | 구현 내용 |
|----------|-----------|
| DB | channels, calendar_entries, materials, channel_stats 테이블 추가 |
| 콘텐츠 캘린더 | 월간/주간 뷰, 채널별 색상, 상태 표시 |
| 소재 수집함 | 업로드 (HEIC 변환), 태그, 사용 상태 |
| 확산 모드 | 1주제 → 다채널 변환, 부분 실패 처리 |
| 채널 실적 | 발행 건수, 달성률, 외부 성과 수동 입력 |
| 카톡 알림 | 알림톡 API 연동 |

### Phase 3 — 고도화 (이후)

| 구성요소 | 구현 내용 |
|----------|-----------|
| DB | reference_docs 테이블 추가 |
| 채널 등급제 | 코어/실험/대기, 등급 변경 시 캘린더 확인 |
| 참조 자료 관리 | 신선도 체크, 30일 경고 |
| 사전 승인 풀 | 주제 풀 관리, 잔여 알림 |
| 부재 관리 | 부재 설정, 대행자 자동 배정 |
| 계절 캘린더 | 연간 템플릿 |
