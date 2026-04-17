# 텐트깔끄미 AI 마케팅 협업 시스템 — Epics & Stories

**버전:** 1.2
**작성일:** 2026-04-17
**기반 문서:** tentme-collab-prd.md (v1.3), tentme-architecture.md (v1.2)

---

## Phase 1 — MVP (1~2주)

### Epic 1: 프로젝트 기반 구축

> DB 스키마, 설정, 인증 등 모든 기능의 토대

#### Story 1.1: 프로젝트 초기 세팅
**설명:** 서버에 프로젝트 디렉토리 구조를 생성하고, config.php(.env 로딩), .htaccess(URL 리라이팅 + 보안 차단)을 구성한다. 공통 레이아웃 구현은 Story 6.1에서 수행.

**수락 기준:**
- [ ] `/opt/bitnami/apache/htdocs/tentme/` 디렉토리 구조가 아키텍처 문서 섹션 2와 일치
- [ ] `.env` 파일에서 DB/API 키를 로드하여 `$config`로 접근 가능
- [ ] `.env`, `reference/`, `templates/`, `services/` 디렉토리가 웹에서 직접 접근 차단됨
- [ ] `http://www.deoklabs.xyz/tentme/` 접속 시 index.php 라우터 동작 확인
- [ ] URL 리라이팅 규칙: `/tentme/dashboard`, `/tentme/studio` 등 → `index.php`로 라우팅. `/tentme/api/*.php`는 리라이팅 대상에서 제외 (직접 접근)

**기술 참조:** 아키텍처 섹션 2 (디렉토리), 9.3 (환경 설정), 8.3 (접근 차단)

---

#### Story 1.2: DB 스키마 생성 (Phase 1 테이블)
**설명:** Phase 1에 필요한 테이블과 인덱스를 MariaDB에 생성한다.

**수락 기준:**
- [ ] `users`, `topics`, `drafts`, `draft_versions`, `tasks`, `ai_queue`, `notifications`, `push_subscriptions`, `channels` 테이블 생성 완료
- [ ] `channels` 테이블에 초기 채널 데이터 INSERT (네이버 블로그=core, 캠핑카페=core, 인스타그램=experiment, 당근마켓=experiment + 각 담당자 배정)
- [ ] 섹션 3.3의 인덱스 모두 생성
- [ ] `users` 테이블에 3명 초기 데이터 INSERT (대표=admin, 조선경=staff, 조찬희=staff) — 초기 비밀번호는 bcrypt 해시로 INSERT, 첫 로그인 후 변경 유도
- [ ] phpMyAdmin에서 테이블/관계 확인 가능
- [ ] 마이그레이션 SQL 파일이 `migrations/001_init.sql`에 저장

**기술 참조:** 아키텍처 섹션 3.2, 3.3

---

#### Story 1.3: 사용자 인증 (로그인/로그아웃)
**설명:** PHP 세션 기반 로그인/로그아웃을 구현한다. 3명 고정 사용자.

**수락 기준:**
- [ ] 로그인 페이지에서 아이디/비밀번호 입력 → 세션 생성
- [ ] 비밀번호는 `password_hash()` (bcrypt)로 저장
- [ ] 세션 만료: 24시간 (활동 시 자동 연장)
- [ ] 로그인 실패 5회 시 5분 잠금
- [ ] 미인증 상태에서 모든 페이지 접근 시 로그인 페이지로 리다이렉트
- [ ] 로그아웃 시 세션 파괴 + 로그인 페이지 이동
- [ ] CSRF 토큰이 모든 POST 요청에 포함/검증
- [ ] 모바일에서도 로그인 페이지 정상 표시

**기술 참조:** 아키텍처 섹션 4.2, 8.1

---

#### Story 1.4: 채널별 표준 틀 및 참조 자료 배치
**설명:** AI 초안 생성에 사용할 채널별 표준 틀(.md) 4개 파일을 작성하고, 텐트깔끄미 상세정보를 서버에 배치한다.

**수락 기준:**
- [ ] `templates/template-blog.md` 작성 (PRD 부록 A 구조 기반: 제목, 도입부, 본문, B/A 사진 마커, CTA, 해시태그)
- [ ] `templates/template-instagram.md` 작성 (카드 텍스트, 캡션, 해시태그, CTA)
- [ ] `templates/template-danggeun.md` 작성 (제목, 본문, 사진 안내, 지역 정보)
- [ ] `templates/template-cafe.md` 작성 (제목, 본문, 홍보 요소, 사진 안내)
- [ ] `reference/tentme-info.md`에 텐트깔끄미_상세정보.md 내용 복사/배치
- [ ] 각 템플릿으로 Claude API 테스트 호출 → 구조에 맞는 결과 생성 확인 (standalone curl/스크립트 테스트, 큐 시스템 불필요)

**기술 참조:** PRD 부록 A, 아키텍처 섹션 5.2

---

### Epic 2: 오늘의 과업 보드

> 누가 무엇을 어떤 상태로 진행 중인지 한눈에 파악

#### Story 2.1: 과업 목록 표시 및 필터링
**설명:** 날짜별 과업 목록을 표시하고 담당자별 필터링을 제공한다.

**수락 기준:**
- [ ] 오늘 날짜 기준 과업 목록이 기본 표시
- [ ] 날짜 선택으로 다른 날짜의 과업 조회 가능 (과거 날짜는 조회만, 생성/수정 불가)
- [ ] 각 과업에 담당자, 과업 내용, 상태 표시
- [ ] 담당자별 필터 버튼 (전체 / 조선경 / 조찬희)
- [ ] 일일 달성률 표시 (완료 건수 / 전체 건수)
- [ ] 모바일에서 과업 목록 스크롤 + 터치 최적화 (44px 터치 타겟)

**API:** `GET /api/tasks.php?date=YYYY-MM-DD`, `GET /api/tasks.php?action=stats&date=YYYY-MM-DD`

---

#### Story 2.2: 과업 생성/배정 (대표 전용)
**설명:** 대표가 과업을 생성하고 담당자에게 배정한다.

**수락 기준:**
- [ ] 대표(admin) 로그인 시에만 "과업 추가" 버튼 표시
- [ ] 과업 제목, 설명, 담당자 선택, 날짜 지정 입력폼
- [ ] 생성 시 상태는 "대기(pending)"
- [ ] 담당자(staff) 로그인 시 "과업 추가" 버튼 미표시
- [ ] 생성된 과업이 즉시 목록에 반영

**API:** `POST /api/tasks.php?action=create`

---

#### Story 2.3: 과업 상태 변경
**설명:** 담당자가 자신의 과업 상태를 순방향으로 변경하고, 대표만 역방향 되돌리기가 가능하다.

**수락 기준:**
- [ ] 담당자가 자신의 과업 상태를 변경 가능: 대기 → 진행중 → 검수요청 → 완료
- [ ] 순방향만 허용 (예: 완료 → 진행중 불가)
- [ ] 담당자는 타인의 과업 상태 변경 불가 (시도 시 에러 메시지)
- [ ] 대표는 모든 과업의 상태를 역방향으로 되돌리기 가능 (사유 입력 필수)
- [ ] 되돌리기 시 `status_reverted_by`, `status_revert_reason` 기록
- [ ] 완료 시 `completed_at` 자동 기록 (KPI 측정용)
- [ ] 상태 변경 시 시각적 피드백 (색상 변경 또는 애니메이션)

**API:** `POST /api/tasks.php?action=update_status`

---

### Epic 3: AI 원고 작업실 (기본)

> AI 초안 생성 → 검수 → 수정 → 확정의 핵심 워크플로우

#### Story 3.1: AI 큐 시스템 구현
**설명:** Claude API 호출을 큐로 관리하여 동시 1건 제한을 적용한다. cron worker와 인라인 트리거를 병행한다.

**수락 기준:**
- [ ] AI 요청 시 `ai_queue` 테이블에 INSERT (status=waiting)
- [ ] `SELECT ... FOR UPDATE` 트랜잭션으로 race condition 방지
- [ ] 큐 처리 순서: FIFO (created_at ASC), 역할 기반 우선순위 없음
- [ ] processing 중인 건이 있으면 "대기 중" 상태 + 예상 대기 시간 표시
- [ ] 5분 이상 processing 상태인 좀비 항목 자동 failed 처리
- [ ] cron job (매 1분) `queue-worker.php` 설정: `set_time_limit(120)`, Claude API curl timeout 90초
- [ ] 완료/실패 시 `notifications` 테이블에 INSERT (알림 UI 표시는 Story 5.1에서 구현)
- [ ] 클라이언트 10초 간격 폴링으로 큐 상태 표시

**API:** `GET /api/queue.php?action=status`
**기술 참조:** 아키텍처 섹션 5.3

---

#### Story 3.2: Claude API 연동 (ClaudeService)
**설명:** Claude API를 호출하여 콘텐츠 초안을 생성하는 서비스 클래스를 구현한다.

**수락 기준:**
- [ ] `ClaudeService.php` 클래스: `generateOutline()`, `generateDraft()`, `reviseDraft()` 메서드 구현
- [ ] 시스템 프롬프트에 `텐트깔끄미_상세정보.md` 자동 첨부
- [ ] 채널별 표준 틀(`.md`) 자동 로드 및 프롬프트에 포함
- [ ] 초안 생성 → Sonnet 모델 사용
- [ ] API 호출 실패 시 에러 메시지를 `ai_queue.error_message`에 기록
- [ ] API 응답을 `drafts.current_content`에 저장 + `draft_versions`에 버전 1 기록

**기술 참조:** 아키텍처 섹션 5.1, 5.2

---

#### Story 3.3: 주제 입력 → 개요 → 본문 (단계별 확인)
**설명:** 사용자가 주제를 입력하면 AI가 개요를 먼저 생성하고, 개요 승인 후 본문을 생성하는 2단계 흐름.

**수락 기준:**
- [ ] 주제 입력은 대표(admin)만 가능. 담당자는 기존 생성된 원고만 검수/수정 가능
- [ ] 주제 입력 화면: 주제 텍스트 + 채널 선택 (필수, 채널 미선택 시 제출 불가) + 담당자 자동 배정 (채널의 assignee_id)
- [ ] 채널 드롭다운: 담당자가 배정된 채널만 표시 (assignee_id가 NULL인 채널 제외)
- [ ] 개요가 생성된 상태에서 브라우저를 닫아도 개요가 drafts.current_content에 보존됨 → 재접속 시 "개요 확인 → 본문 생성" 단계에서 재개
- [ ] "개요 생성" 버튼 → 큐에 등록 → AI가 개요 생성 → 화면에 표시
- [ ] 개요 확인 후 "본문 생성" 버튼 → 큐에 등록 → AI가 본문 생성
- [ ] 생성 중에는 "생성 중..." 스피너 + 큐 대기 상태 표시 (예상 대기 시간 포함)
- [ ] 개요→본문 2단계로 큐를 2번 타야 하므로, 대기 시간이 길 수 있음을 안내: "다른 요청 처리 중 — 약 N분 후 시작됩니다"
- [ ] 생성 완료 시 자동 새로고침 + 알림
- [ ] draft 상태: generating → generated → review
- [ ] 상태 머신 규칙 강제 (허용되지 않는 전이 차단)

**API:** `POST /api/drafts.php?action=generate`

---

#### Story 3.4: 수정 요청 및 수동 편집
**설명:** 담당자가 AI 원고에 수정을 요청하고 (최대 3회), 초과 시 직접 편집한다.

**수락 기준:**
- [ ] 원고 화면에 "수정 요청" 입력란 표시
- [ ] 빈 입력 또는 공백만 입력 시 제출 불가 (인라인 에러)
- [ ] 수정 요청 제출 → 큐에 등록 → AI 재작성 → 새 버전 생성
- [ ] `revision_count` 증가, 최대 3회 표시 (예: "수정 2/3회")
- [ ] 3회 초과 시 "수정 요청" 버튼 비활성화 + "직접 편집" 모드 활성화
- [ ] 직접 편집: 텍스트 에디터에서 원고를 수정하고 저장 (빈 내용으로 저장 불가 — 최소 10자 검증)
- [ ] 모든 수정 버전이 `draft_versions`에 보존

**API:** `POST /api/drafts.php?action=revise`, `POST /api/drafts.php?action=edit`

---

#### Story 3.5: 원고 승인 및 발행 완료
**설명:** 담당자가 원고를 승인하고, 실제 채널에 업로드한 후 발행 완료를 표시한다.

**수락 기준:**
- [ ] "승인" 버튼 → draft 상태: review → approved
- [ ] 승인된 원고에 "클립보드 복사" 버튼 → 원고 전문을 클립보드에 복사 (외부 채널 업로드용). clipboard API 실패 시 "전체 선택" 가능한 textarea 대체 표시
- [ ] 발행 흐름 안내 표시: "① 원고 복사 → ② 해당 채널에 직접 업로드 → ③ 발행 완료 클릭"
- [ ] "발행 완료" 버튼 → draft 상태: approved → published, `published_at` 기록
- [ ] 발행 완료 시 연결된 과업(task) 상태도 "완료"로 자동 전환
- [ ] draft가 failed 상태일 때 연결된 task에 "초안 생성 실패 — 재시도" 표시 + 재시도 버튼

**API:** `POST /api/drafts.php?action=approve`, `POST /api/drafts.php?action=publish`

---

#### Story 3.6: 버전 비교
**설명:** 원고의 이전 버전과 현재 버전을 나란히 비교한다.

**수락 기준:**
- [ ] 원고 화면에 "버전 히스토리" 버튼
- [ ] 버전 목록 표시 (버전 번호, 생성일, 수정 요청 내용)
- [ ] 두 버전을 선택하면 나란히 비교 표시 (좌: 이전, 우: 현재)
- [ ] 모바일에서는 상하 배치로 전환

**API:** `GET /api/drafts.php?action=versions&draft_id=N`

---

### Epic 4: 과업-원고 연동

> 과업 보드와 AI 원고 작업실의 데이터 연결

#### Story 4.1: 원고 생성 시 과업 자동 생성
**설명:** AI 초안 생성 완료 시 해당 담당자에게 과업이 자동으로 생성된다.

**수락 기준:**
- [ ] draft 생성 완료(status=generated) 시 tasks 테이블에 자동 INSERT (단, 동일 draft_id로 pending/in_progress 과업이 이미 있으면 중복 생성 방지)
- [ ] 과업 제목: "[채널명] 주제 — 원고 검수"
- [ ] 과업 담당자: draft의 assignee_id
- [ ] 과업 날짜(task_date): draft 생성 완료일 (오늘). "오늘의 과업 보드"에 즉시 표시
- [ ] 과업 상태: pending
- [ ] 과업에서 원고로 바로 이동하는 링크 제공
- [ ] 원고 발행 완료 시 과업도 자동 완료

---

### Epic 5: 알림 시스템 (MVP)

> 적시에 행동을 유도하여 대시보드 수시 새로고침 불필요

#### Story 5.1: 인앱 알림 (배지 + 배너)
**설명:** 로그인 중인 사용자에게 인앱 배지와 상단 배너로 알림을 표시한다. 웹푸시 전 기본 알림 채널.

**수락 기준:**
- [ ] 네비게이션 바에 알림 배지 (미읽은 알림 수)
- [ ] 배지 클릭 시 알림 목록 드롭다운
- [ ] 알림 클릭 시 해당 화면으로 이동 + 읽음 처리
- [ ] 새 알림 발생 시 상단 배너 자동 표시 (3초 후 자동 사라짐)
- [ ] 알림 종류: 초안 생성 완료, 수정 재작성 완료, 큐 대기 완료
- [ ] 알림 폴링: 큐 상태 폴링(10초)과 통합하여 하나의 폴링 요청으로 큐 상태 + 미읽은 알림 수를 함께 반환 (서버 부하 방지)

**API:** `GET /api/notifications.php`, `POST /api/notifications.php?action=read`

---

#### Story 5.2: 웹푸시 알림 (VAPID)
**설명:** 브라우저 웹푸시 알림을 구현하여 대시보드를 열지 않아도 알림을 받는다.

**수락 기준:**
- [ ] VAPID 키 쌍 생성 및 `.env`에 저장
- [ ] `composer require minishlink/web-push` 설치
- [ ] Service Worker (`sw.js`) 등록 + `PushManager.subscribe()`
- [ ] 구독 정보 `push_subscriptions` 테이블에 저장 (UPSERT: 기존 구독 교체)
- [ ] 권한 거부 시 인앱 알림 모드로 자동 전환 (배지/배너만)
- [ ] 서버에서 이벤트 발생 시 `NotificationService`가 웹푸시 발송
- [ ] 푸시 알림 클릭 시 해당 페이지로 이동

**기술 참조:** 아키텍처 섹션 6.4

---

### Epic 6: 공통 UI/UX

> 전체 화면에 걸친 공통 요소

#### Story 6.1: 공통 레이아웃 및 네비게이션
**설명:** 모든 페이지에 공통으로 적용되는 헤더, 네비게이션, 하단 탭(모바일)을 구현한다.

**수락 기준:**
- [ ] PC: 상단 네비게이션 바 (과업보드, AI작업실 + Phase 2 탭은 비활성/그레이 처리 with "준비 중" 툴팁: 캘린더, 실적, 소재함 + 알림배지 + 사용자명)
- [ ] 모바일: 하단 탭 네비게이션 (5개 아이콘)
- [ ] 현재 페이지 탭 활성 표시
- [ ] Alpine.js CDN 또는 로컬 파일 로드
- [ ] Pico CSS 적용 (모바일 반응형 기본 제공)
- [ ] 768px 브레이크포인트로 PC/모바일 전환

---

#### Story 6.2: localStorage 자동 저장/복원
**설명:** 세션 만료나 실수로 페이지를 닫아도 작성 중 입력이 보존된다.

**수락 기준:**
- [ ] `beforeunload` 이벤트에서 현재 폼 상태를 localStorage에 저장
- [ ] 페이지 로드 시 저장된 폼 상태 복원 + "이전 입력이 복원되었습니다" 안내
- [ ] localStorage 쿼터 초과/프라이빗 모드 시 try-catch로 silent fail
- [ ] 정상 제출 완료 시 저장된 데이터 삭제

---

## Phase 2 — 확장 (1~2주)

> Phase 2-3 Stories는 Phase 1 완료 후 상세화 예정. 아래는 Epic/Story 제목과 범위만 정의.

### Epic 7: 콘텐츠 캘린더

#### Story 7.1: 월간/주간 캘린더 뷰
#### Story 7.2: 캘린더 항목 등록/수정/삭제 (담당자 미배정 채널 거부)
#### Story 7.3: 채널별 색상 구분 + 상태 표시

### Epic 8: 소재 수집함

#### Story 8.1: 사진 업로드 (HEIC 변환, 리사이징, 용량 체크)
#### Story 8.2: 텍스트 메모 등록 + 태그/카테고리
#### Story 8.3: 사용 상태 관리 + AI 작업실 연동

### Epic 9: 확산 모드

#### Story 9.1: 1주제 → 다채널 톤 변환 (Haiku 모델)
#### Story 9.2: 부분 실패 처리 (성공 채널 보존, 실패 채널 재시도)

### Epic 10: 채널별 실적 현황

#### Story 10.1: 채널별 발행 건수 및 달성률 시각화
#### Story 10.2: 외부 성과 수동 입력 (조회수, 좋아요, 문의 등)
#### Story 10.3: 채널 등급제 표시 및 관리

### Epic 11: 카카오 알림톡

#### Story 11.1: 비즈메시지 API 연동 + 템플릿 등록
#### Story 11.2: 이벤트별 알림톡 발송

---

## Phase 3 — 고도화 (이후)

### Epic 12: 참조 자료 관리
#### Story 12.1: 상세정보.md 신선도 체크 (30일 경고)
#### Story 12.2: 대표 전용 참조 자료 업데이트

### Epic 13: 사전 승인 풀 및 부재 관리
#### Story 13.1: 주제 풀 관리 (잔여 3개 미만 알림)
#### Story 13.2: 부재 설정 + 대행자 자동 배정

### Epic 14: 자동화 고도화
#### Story 14.1: 성과 기반 AI 자동 주제 추천
#### Story 14.2: 계절 캘린더 템플릿

---

## 구현 순서 (Phase 1 권장)

```
Story 1.1 프로젝트 세팅
  └→ Story 1.2 DB 스키마 (channels 포함)
      └→ Story 1.3 인증
          └→ Story 1.4 표준 틀 + 참조 자료 배치
              ├→ Story 6.1 공통 레이아웃
              │   └→ Story 2.1 과업 목록
              │       ├→ Story 2.2 과업 생성
              │       └→ Story 2.3 과업 상태 변경
              ├→ Story 3.1 AI 큐 시스템
              │   └→ Story 3.2 Claude API 연동
              │       └→ Story 3.3 단계별 확인 (주제→개요→본문)
              │           ├→ Story 3.4 수정 요청/수동 편집
              │           ├→ Story 3.5 승인/발행 + 클립보드 복사
              │           └→ Story 3.6 버전 비교
              ├→ Story 4.1 과업-원고 연동
              ├→ Story 5.1 인앱 알림 (통합 폴링)
              │   └→ Story 5.2 웹푸시
              └→ Story 6.2 localStorage
```

총 Phase 1: **6 Epics, 16 Stories**
