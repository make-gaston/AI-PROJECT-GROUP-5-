<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth/bootstrap.php';
require_login();
$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? 'dashboard';
$csrf = csrf_token();
?>
<!doctype html>
<html lang="en"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Motor Monitor</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../assets/app.css">
  <script>window.MOTOR_CSRF = <?= json_encode($csrf, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;</script>
</head>
<body class="min-h-screen">
<header class="topbar">
  <a class="brand" href="dashboard.php">MOTOR<span> / </span>MONITOR</a>
  <div class="flex items-center gap-5">
    <div id="connection" class="status"><i></i><span>Connecting</span></div>
    <time id="clock" class="hidden sm:block"></time>
    <div class="text-right"><div><?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?></div><div class="muted text-xs"><?= htmlspecialchars($_SESSION['role'], ENT_QUOTES, 'UTF-8') ?></div></div>
    <form action="../logout.php" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"><button class="button button-muted" type="submit">Sign out</button></form>
  </div>
</header>
<div class="shell">
  <aside class="sidebar">
    <p class="eyebrow px-3 mb-3">MONITORING</p>
    <nav class="space-y-1">
      <a class="nav-link <?= $activePage === 'dashboard' ? 'selected' : '' ?>" href="dashboard.php">Process overview</a>
      <a class="nav-link <?= $activePage === 'trend' ? 'selected' : '' ?>" href="trend.php">Trends</a>
      <a class="nav-link <?= $activePage === 'history' ? 'selected' : '' ?>" href="history.php">History & export</a>
      <a class="nav-link <?= $activePage === 'alarms' ? 'selected' : '' ?>" href="alarms.php">Alarms</a>
      <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a class="nav-link <?= $activePage === 'users' ? 'selected' : '' ?>" href="users.php">User management</a><?php endif; ?>
    </nav>
    <p class="notice mt-8">Observation only. No machinery control is connected to this dashboard.</p>
  </aside>
  <main class="content">
    <div class="mb-6"><p class="eyebrow">MOTOR TEST BENCH / ESP32-01</p><h1 class="text-2xl font-semibold mt-1"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1></div>
    <?php if (isset($pageContent)) { require $pageContent; } ?>
    <p class="muted text-xs mt-8">Classroom-grade condition indicator, not a certified fault detector.</p>
  </main>
</div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="../assets/app.js"></script>
<?php if (!empty($pageScript)): ?><script src="../assets/<?= htmlspecialchars($pageScript, ENT_QUOTES, 'UTF-8') ?>"></script><?php endif; ?>
</body></html>
