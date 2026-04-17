<?php
/**
 * 소재 수집함 (Phase 2)
 */
$pageTitle = '소재함';
$currentPage = 'materials';

ob_start();
?>

<h2>소재 수집함</h2>
<p class="text-muted">Phase 2에서 구현 예정</p>

<?php
$pageContent = ob_get_clean();
require __DIR__ . '/layout.php';
?>
