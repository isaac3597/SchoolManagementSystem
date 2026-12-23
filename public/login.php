<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/config/app.php';
if (!empty($_SESSION['user_id'])) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT id,password FROM users WHERE email=? AND status='active' LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        redirect('index.php');
    }
    $error = 'Invalid email address or password.';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in | EduManage</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="auth-page"><main class="auth-card"><div class="auth-logo">E</div><h1>Welcome back</h1><p class="muted">Sign in to your school portal.</p>
<?php if (isset($_GET['created'])): ?><div class="alert success">Administrator account created. You can now sign in.</div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= escape($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
<label>Email address</label><input type="email" name="email" autocomplete="username" required>
<label>Password</label><input type="password" name="password" autocomplete="current-password" required>
<button class="btn primary full" type="submit">Sign in</button></form><p class="auth-note">EduManage · Secure school management portal</p></main></body></html>
