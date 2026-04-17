<?php
/**
 * 콘텐츠 캘린더 (Phase 2)
 */
$pageTitle = '캘린더';
$currentPage = 'calendar';

ob_start();
?>

<h2>콘텐츠 캘린더</h2>
<p class="text-muted">Phase 2에서 구현 예정</p>

<?php
$pageContent = ob_get_clean();
require __DIR__ . '/layout.php';
?>
