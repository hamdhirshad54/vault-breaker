<?php
session_start();
require_once __DIR__ . '/config/database.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codename = trim($_POST['codename'] ?? '');
    $password = $_POST['password'] ?? '';

    $q = $pdo->prepare('SELECT id,codename,password,clearance,totp_secret,totp_enabled FROM agents WHERE codename=?');
    $q->execute([$codename]);
    $agent = $q->fetch();

    if ($agent && password_verify($password, $agent['password'])) {
        session_regenerate_id(true);
        unset($_SESSION['agent_id'], $_SESSION['codename'], $_SESSION['clearance'], $_SESSION['totp_verified']);

        if ((int)$agent['totp_enabled'] === 1 && !empty($agent['totp_secret'])) {
            $_SESSION['pending_agent_id'] = (int)$agent['id'];
            header('Location: verify_2fa.php');
            exit;
        }

        // First successful password login must complete authenticator enrollment.
        $_SESSION['agent_id'] = (int)$agent['id'];
        $_SESSION['codename'] = $agent['codename'];
        $_SESSION['clearance'] = $agent['clearance'];
        $_SESSION['totp_verified'] = false;
        header('Location: setup_2fa.php');
        exit;
    }
    $error = 'Invalid codename or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login | Vault Breaker</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
<main class="auth-card">
<div class="brand">VAULT<br>BREAKER</div>
<p class="eyebrow">CYBER OPERATIONS DIVISION</p>
<h1>AGENT AUTHENTICATION</h1>
<?php if (isset($_GET['registered'])): ?><p class="notice success">Identity created. Please log in.</p><?php endif; ?>
<?php if ($error): ?><p class="notice error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form method="post">
<label>CODENAME</label>
<input name="codename" required placeholder="Agent codename" autocomplete="username">
<label>PASSWORD</label>
<input type="password" name="password" required placeholder="Access password" autocomplete="current-password">
<button class="btn" type="submit">ACCESS SYSTEM</button>
</form>
<p class="muted">New agent? <a href="register.php">Create identity</a></p>
<p class="muted">Two-step verification with Google Authenticator is required.</p>
</main>
</body>
</html>
