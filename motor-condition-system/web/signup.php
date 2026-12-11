<?php
declare(strict_types=1);
require_once __DIR__ . '/auth/bootstrap.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . WEB_BASE_URL . '/pages/dashboard.php');
    exit;
}
?>
<!doctype html>
<html lang="en"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Motor Monitor | Create account</title><script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body class="min-h-screen flex items-center justify-center px-4">
  <main class="panel w-full max-w-md p-8">
    <div class="mb-8"><p class="eyebrow">MOTOR CONDITION SYSTEM</p><h1 class="mt-2 text-3xl font-semibold">Create operator account</h1><p class="muted mt-2">Registration creates a view-only operator account.</p></div>
    <p id="signup-message" class="alert mb-4" role="alert" hidden></p>
    <form id="signup-form" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
      <label class="block">Username<input class="field mt-1" name="username" autocomplete="username" required minlength="3" maxlength="80" pattern="[A-Za-z0-9_.-]+" title="Use 3–80 letters, numbers, dots, underscores or hyphens."></label>
      <label class="block">Password<input class="field mt-1" name="password" type="password" autocomplete="new-password" required minlength="12" maxlength="128"></label>
      <label class="block">Confirm password<input class="field mt-1" name="password_confirm" type="password" autocomplete="new-password" required minlength="12" maxlength="128"></label>
      <button class="button w-full" type="submit">Create account</button>
    </form>
    <p class="muted mt-5 text-sm">Already registered? <a class="text-cyan-300" href="login.php">Sign in</a></p>
    <p class="muted mt-6 text-sm">Classroom-grade condition indicator, not a certified fault detector.</p>
  </main>
  <script>
    const form = document.getElementById('signup-form');
    const message = document.getElementById('signup-message');
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const values = Object.fromEntries(new FormData(form));
      if (values.password !== values.password_confirm) {
        message.textContent = 'Passwords do not match.';
        message.hidden = false;
        return;
      }
      try {
        const response = await fetch('api/signup.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': values.csrf_token, Accept: 'application/json' },
          body: JSON.stringify(values)
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Account registration failed.');
        form.hidden = true;
        message.className = 'notice mb-4';
        message.textContent = 'Account created. You can now sign in.';
        message.hidden = false;
      } catch (error) {
        message.className = 'alert mb-4';
        message.textContent = error.message;
        message.hidden = false;
      }
    });
  </script>
</body></html>
