<?php
// includes/sidebar.php
$current = $page_slug ?? 'dashboard';

$nav_items = [
    ['slug' => 'dashboard',           'label' => 'Dashboard',         'section' => 'Overview'],
    ['slug' => 'register-equipment',  'label' => 'Register Equipment', 'section' => 'Assets'],
    ['slug' => 'scanner',             'label' => 'Scanner',            'section' => 'Assets'],
    ['slug' => 'equipment-hub',       'label' => 'Equipment Hub',      'section' => 'Assets'],
    ['slug' => 'inventory-log',       'label' => 'Inventory Log',      'section' => 'Monitoring'],
    ['slug' => 'activity-log',        'label' => 'Activity Log',       'section' => 'Monitoring'],
    ['slug' => 'rack-map',            'label' => 'Rack Map',           'section' => 'Visuals'],
];

$icons = [
    'dashboard'           => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>',
    'register-equipment'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>',
    'scanner'             => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="7 3 3 3 3 7"/><polyline points="17 3 21 3 21 7"/><polyline points="7 21 3 21 3 17"/><polyline points="17 21 21 21 21 17"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg>',
    'equipment-hub'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
    'inventory-log'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>',
    'activity-log'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>',
    'rack-map'            => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>',
];

$last_section = '';
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="sidebar-logo-icon">⚡</div>
    <div>
      <div class="sidebar-logo-text"><?= APP_NAME ?></div>
      <div class="sidebar-logo-sub">Asset Lifecycle Manager</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php foreach ($nav_items as $item):
      if ($item['section'] !== $last_section):
        $last_section = $item['section'];
    ?>
      <div class="nav-section-label"><?= htmlspecialchars($item['section']) ?></div>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/?page=<?= $item['slug'] ?>"
       class="nav-item <?= $current === $item['slug'] ? 'active' : '' ?>">
      <?= $icons[$item['slug']] ?? '' ?>
      <?= htmlspecialchars($item['label']) ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    v1.0 &nbsp;·&nbsp; <?= date('Y') ?> <?= APP_NAME ?>
  </div>
</aside>
