<?php
// includes/header.php
// Expects: $page_title (string), $page_slug (string)
$page_title = $page_title ?? APP_NAME;
$page_slug  = $page_slug  ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?> — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <?php if ($page_slug === 'scanner'): ?>
  <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js" defer></script>
  <script src="<?= BASE_URL ?>/assets/js/scanner.js" defer></script>
  <?php endif; ?>
  <?php if ($page_slug === 'rack-map'): ?>
  <script src="<?= BASE_URL ?>/assets/js/rack-map.js" defer></script>
  <?php endif; ?>
  <meta name="csrf-token" content="<?= csrf_token() ?>">
  <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</head>
<body>
<?php require_once BASE_PATH . '/includes/sidebar.php'; ?>
<div class="main-wrapper">
  <div class="topbar">
    <button class="hamburger-btn" id="sidebarToggle" onclick="toggleSidebar()" aria-label="Toggle menu">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <span class="topbar-title"><?= htmlspecialchars($page_title) ?></span>
    <span class="topbar-badge"><?= APP_NAME ?> Asset Manager</span>
  </div>
  <div class="page-content">
