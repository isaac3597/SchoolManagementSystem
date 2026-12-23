<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/config/app.php';

$count = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($count > 0) {
    http_response_code(403);
    exit('Initial administrator setup is already complete. For security, remove or rename setup_admin.php.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $error = 'Enter a name, valid email and password of at least 8 characters.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO users (full_name,email,password) VALUES (?,?,?)");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int)$pdo->lastInsertId();
            $roleId = $pdo->query("SELECT id FROM roles WHERE role_name='Administrator'")->fetchColumn();
            if (!$roleId) throw new RuntimeException('Administrator role missing. Import database/schema.sql first.');
            $stmt = $pdo->prepare("INSERT INTO user_roles (user_id,role_id) VALUES (?,?)");
            $stmt->execute([$userId, $roleId]);
            $pdo->commit();
            redirect('login.php?created=1');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $error = 'Account creation failed. Check the database setup and application error log.';
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Create administrator | EduManage</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="auth-page"><main class="auth-card"><div class="auth-logo">E</div><h1>Create administrator</h1><p class="muted">Set up the first EduManage account.</p>
<?php if ($error): ?><div class="alert error"><?= escape($error) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
<label>Full name</label><input name="full_name" autocomplete="name" required>
<label>Email address</label><input type="email" name="email" autocomplete="email" required>
<label>Password</label><input type="password" name="password" minlength="8" autocomplete="new-password" required>
<button class="btn primary full" type="submit">Create administrator</button>
</form><p class="auth-note">Use a strong password with at least 8 characters.</p></main></body></html>
