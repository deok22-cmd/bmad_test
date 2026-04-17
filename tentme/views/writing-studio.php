<?php
/**
 * AI 원고 작업실 (Story 3.3에서 완성 예정)
 */
$pageTitle = 'AI 작업실';
$currentPage = 'studio';

ob_start();
?>

<h2>AI 원고 작업실</h2>
<p class="text-muted">Story 3.3에서 구현 예정</p>

<?php
$pageContent = ob_get_clean();
require __DIR__ . '/layout.php';
?>
