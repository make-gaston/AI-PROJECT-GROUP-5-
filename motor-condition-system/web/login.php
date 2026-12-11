<?php
declare(strict_types=1);
require_once __DIR__ . '/auth/bootstrap.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . WEB_BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $ip = mb_substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
    $attempts = $pdo->prepare(
        "SELECT COUNT(*) FROM audit_log
         WHERE ip = :ip AND action = 'login_failed'
           AND ts_utc >= UTC_TIMESTAMP(3) - INTERVAL 15 MINUTE"
    );
    $attempts->execute(['ip' => $ip]);
    if ((int) $attempts->fetchColumn() >= LOGIN_ATTEMPT_LIMIT) {
        audit($pdo, null, 'login_blocked', 'Rate-limited login attempt');
        $error = 'Too many attempts. Try again in 15 minutes.';
    } else {
        $usernameInput = $_POST['username'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        if (!is_string($usernameInput) || !is_string($passwordInput)) {
            audit($pdo, null, 'login_failed', 'Malformed login form data');
            $error = 'Invalid username or password.';
        } else {
            $username = trim($usernameInput);
            $stmt = $pdo->prepare('SELECT id, username, password_hash, role, is_active FROM users WHERE username = :username LIMIT 1');
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();
            if ($user && $user['is_active'] && password_verify($passwordInput, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['last_activity'] = time();
                audit($pdo, (int) $user['id'], 'login', 'Successful login');
                header('Location: ' . WEB_BASE_URL . '/pages/dashboard.php');
                exit;
            }
            audit($pdo, $user ? (int) $user['id'] : null, 'login_failed', 'Failed login for username: ' . mb_substr($username, 0, 80));
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!doctype html>
<html lang="en"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Motor Monitor | Sign in</title><script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body class="min-h-screen flex items-center justify-center px-4">
  <main class="panel w-full max-w-md p-8">
    <div class="mb-8"><p class="eyebrow">MOTOR CONDITION SYSTEM</p><h1 class="mt-2 text-3xl font-semibold">Operator sign in</h1><p class="muted mt-2">Read-only condition monitoring</p></div>
    <?php if ($error !== ''): ?><p class="alert mb-4" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if (isset($_GET['timeout'])): ?><p class="muted mb-4">Your session expired. Please sign in again.</p><?php endif; ?>
    <form method="post" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
      <label class="block">Username<input class="field mt-1" name="username" autocomplete="username" required maxlength="80"></label>
      <label class="block">Password<input class="field mt-1" name="password" type="password" autocomplete="current-password" required></label>
      <button class="button w-full" type="submit">Sign in</button>
    </form>
    <p class="muted mt-5 text-sm">Need an account? <a class="text-cyan-300" href="signup.php">Create an operator account</a></p>
    <p class="muted mt-6 text-sm">Classroom-grade condition indicator, not a certified fault detector.</p>
  </main>
</body></html>
