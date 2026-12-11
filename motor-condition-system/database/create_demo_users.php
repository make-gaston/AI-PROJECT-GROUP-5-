<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../web/config/db.php';

$accounts = [
    ['username' => 'admin2', 'role' => 'admin'],
    ['username' => 'operator1', 'role' => 'operator'],
    ['username' => 'operator2', 'role' => 'operator'],
    ['username' => 'operator3', 'role' => 'operator'],
];

try {
    $pdo->beginTransaction();

    $check = $pdo->prepare('SELECT id FROM users WHERE username = :username');
    foreach ($accounts as $account) {
        $check->execute(['username' => $account['username']]);
        if ($check->fetchColumn() !== false) {
            throw new RuntimeException(
                'Username already exists: ' . $account['username'] . '. No accounts were created.'
            );
        }
    }

    $insert = $pdo->prepare(
        'INSERT INTO users (username, password_hash, role, is_active)
         VALUES (:username, :password_hash, :role, 1)'
    );
    $audit = $pdo->prepare(
        "INSERT INTO audit_log (user_id, action, detail, ip, ts_utc)
         VALUES (NULL, 'demo_user_seeded', :detail, '127.0.0.1', UTC_TIMESTAMP(3))"
    );

    $created = [];
    foreach ($accounts as $account) {
        $passwordVariable = 'MOTOR_DEMO_' . strtoupper($account['username']) . '_PASSWORD';
        $configuredPassword = getenv($passwordVariable);
        $temporaryPassword = $configuredPassword === false
            ? bin2hex(random_bytes(12))
            : $configuredPassword;
        if (strlen($temporaryPassword) < 12) {
            throw new RuntimeException($passwordVariable . ' must be at least 12 characters.');
        }
        $insert->execute([
            'username' => $account['username'],
            'password_hash' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
            'role' => $account['role'],
        ]);
        $audit->execute([
            'detail' => 'Created demo account ' . $account['username'] . ' (' . $account['role'] . ')',
        ]);
        $created[] = $account + ['password' => $temporaryPassword];
    }

    $pdo->commit();
    echo "Created four demo accounts. Save these generated passwords now; they are not stored in plaintext.\n";
    foreach ($created as $account) {
        echo $account['username'] . ' (' . $account['role'] . '): ' . $account['password'] . PHP_EOL;
    }
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Account creation failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
