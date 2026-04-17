<?php
/**
 * 채널별 실적 (Phase 2)
 */
$pageTitle = '실적';
$currentPage = 'stats';

ob_start();
?>

<h2>채널별 실적</h2>
<p class="text-muted">Phase 2에서 구현 예정</p>

<?php
$pageContent = ob_get_clean();
require __DIR__ . '/layout.php';
?>
