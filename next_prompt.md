# 다음 세션에서 이어가기

아래 내용을 복사해서 Claude Code에 붙여넣으세요:

---

텐트깔끄미 AI 마케팅 협업 시스템 Phase 1 구현을 이어가자.

완료된 Story:
- Story 1.1 프로젝트 초기 세팅
- Story 1.2 DB 스키마 (9개 테이블 + 인덱스 + 초기 데이터)
- Story 1.3 사용자 인증 (로그인/로그아웃, 5회 실패 잠금, CSRF)
- Story 1.4 표준 틀/참조 자료 배치 (API 테스트만 보류 - 크레딧 부족)
- Story 6.1 공통 레이아웃 (PC 상단 네비 + 모바일 하단 탭)
- Story 2.1 과업 목록 표시 및 필터링
- Story 2.2 과업 생성/배정 (대표 전용)
- Story 2.3 과업 상태 변경 (순방향 + 역방향 되돌리기)

다음: Story 3.1 (AI 큐 시스템)부터 시작해줘.

서버 접속 정보:
- IP: 52.78.54.161
- SSH Key: d:\lightsail\LAMP_deok22.pem
- 사용자: bitnami
- 프로젝트 경로: /opt/bitnami/apache/htdocs/tentme/
- 로컬 작업 경로: tentme/ (이 프로젝트 폴더 안)
- 도메인: http://www.deoklabs.xyz/tentme/
- PHP 경로: /opt/bitnami/php/bin/php

DB 정보:
- DB명: tentme (MariaDB 12.1)
- DB 유저: tentme_user
- DB 비번: Tentme2026!Secure
- MariaDB root 비번: 3jUdV!TJr/AZ

로그인 계정 (초기 비밀번호 모두 tentme2026):
- admin / 조성덕 / 관리자
- sunkyung / 조선경 / 담당자 (인스타그램, 당근마켓)
- chanhee / 조찬희 / 담당자 (네이버블로그, 캠핑카페)

산출물:
- PRD: _bmad-output/prd/tentme-collab-prd.md (v1.3)
- 아키텍처: _bmad-output/architecture/tentme-architecture.md (v1.2)
- Stories: _bmad-output/stories/tentme-epics-and-stories.md (v1.2)

참고:
- Claude API 키가 서버 .env에 설정되어 있으나 크레딧 부족 상태 (충전 필요)
- 대시보드 화면에서 글자가 잘 안보이는 문제가 있음, 먼저 확인 필요

---

## Claude 메모리 파일 위치 (이 PC에서만 유효)

- 메모리 인덱스: `C:\Users\USER\.claude\projects\D--0--LAMP-Antigravity----Bmad-test\memory\MEMORY.md`
- 프로젝트 상태: `C:\Users\USER\.claude\projects\D--0--LAMP-Antigravity----Bmad-test\memory\project_tentme_collab_system.md`
- 사용자 프로필: `C:\Users\USER\.claude\projects\D--0--LAMP-Antigravity----Bmad-test\memory\user_profile.md`
