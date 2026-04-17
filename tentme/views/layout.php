<?php
/**
 * 공통 레이아웃 — 헤더, 네비게이션, 하단 탭(모바일)
 * 사용법: 각 뷰에서 $pageTitle, $currentPage, $pageContent 설정 후 require
 */
$csrfToken = generateCsrfToken();

$navItems = [
    ['id' => 'dashboard', 'label' => '과업보드',   'href' => '/tentme/dashboard', 'icon' => 'clipboard-list', 'active' => true],
    ['id' => 'studio',    'label' => 'AI작업실',   'href' => '/tentme/studio',    'icon' => 'pencil-square',  'active' => true],
    ['id' => 'calendar',  'label' => '캘린더',     'href' => '/tentme/calendar',  'icon' => 'calendar',       'active' => false],
    ['id' => 'stats',     'label' => '실적',       'href' => '/tentme/stats',     'icon' => 'chart-bar',      'active' => false],
    ['id' => 'materials', 'label' => '소재함',     'href' => '/tentme/materials', 'icon' => 'photo',          'active' => false],
];
?>
<!DOCTYPE html>
<html lang="ko" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? '텐트깔끄미') ?> - 텐트깔끄미</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css">
    <link rel="stylesheet" href="/tentme/assets/css/app.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body x-data="{ mobileMenu: false }">

    <!-- PC 상단 네비게이션 -->
    <header class="top-nav">
        <nav class="container">
            <div class="nav-left">
                <a href="/tentme/dashboard" class="nav-brand">텐트깔끄미</a>
                <ul class="nav-links">
                    <?php foreach ($navItems as $item): ?>
                    <li>
                        <?php if ($item['active']): ?>
                        <a href="<?= $item['href'] ?>"
                           class="nav-link <?= ($currentPage ?? '') === $item['id'] ? 'active' : '' ?>">
                            <?= htmlspecialchars($item['label']) ?>
                        </a>
                        <?php else: ?>
                        <span class="nav-link disabled" title="준비 중">
                            <?= htmlspecialchars($item['label']) ?>
                        </span>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="nav-right">
                <span class="nav-notification" id="notifBadge" title="알림" style="display:none;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span class="badge" id="notifCount">0</span>
                </span>
                <span class="nav-user"><?= htmlspecialchars($currentUser['display_name']) ?>님</span>
                <button class="btn-logout" id="logoutBtn">로그아웃</button>
            </div>
        </nav>
    </header>

    <!-- 메인 콘텐츠 -->
    <main class="container main-content">
        <?= $pageContent ?? '' ?>
    </main>

    <!-- 모바일 하단 탭 네비게이션 -->
    <nav class="bottom-tabs">
        <?php foreach ($navItems as $item): ?>
        <?php if ($item['active']): ?>
        <a href="<?= $item['href'] ?>"
           class="tab-item <?= ($currentPage ?? '') === $item['id'] ? 'active' : '' ?>">
            <span class="tab-icon"><?= getTabIcon($item['icon']) ?></span>
            <span class="tab-label"><?= htmlspecialchars($item['label']) ?></span>
        </a>
        <?php else: ?>
        <span class="tab-item disabled" title="준비 중">
            <span class="tab-icon"><?= getTabIcon($item['icon']) ?></span>
            <span class="tab-label"><?= htmlspecialchars($item['label']) ?></span>
        </span>
        <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <script>
    // 로그아웃
    document.getElementById('logoutBtn').addEventListener('click', async function() {
        try {
            await fetch('/tentme/api/auth.php?action=logout', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ csrf_token: '<?= htmlspecialchars($csrfToken) ?>' }),
            });
        } catch (e) {}
        window.location.href = '/tentme/login';
    });

    // CSRF 토큰 전역 저장
    window.TENTME = {
        csrfToken: '<?= htmlspecialchars($csrfToken) ?>',
        currentUser: <?= json_encode($currentUser, JSON_UNESCAPED_UNICODE) ?>,
    };
    </script>
</body>
</html>
<?php
function getTabIcon(string $icon): string {
    $icons = [
        'clipboard-list' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><line x1="9" y1="12" x2="15" y2="12"/><line x1="9" y1="16" x2="13" y2="16"/></svg>',
        'pencil-square' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>',
        'calendar' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
        'chart-bar' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
        'photo' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>',
    ];
    return $icons[$icon] ?? '';
}
?>
