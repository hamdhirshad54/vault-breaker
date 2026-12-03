<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/totp.php';

$error = '';
$pendingId = (int)($_SESSION['pending_agent_id'] ?? 0);
if ($pendingId < 1) {
    header('Location: login.php');
    exit;
}

$q = $pdo->prepare('SELECT id,codename,clearance,totp_secret,totp_enabled FROM agents WHERE id=?');
$q->execute([$pendingId]);
$agent = $q->fetch();
if (!$agent || (int)$agent['totp_enabled'] !== 1 || empty($agent['totp_secret'])) {
    unset($_SESSION['pending_agent_id']);
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    if (verify_totp_code($agent['totp_secret'], $code)) {
        session_regenerate_id(true);
        unset($_SESSION['pending_agent_id']);
        $_SESSION['agent_id'] = (int)$agent['id'];
        $_SESSION['codename'] = $agent['codename'];
        $_SESSION['clearance'] = $agent['clearance'];
        $_SESSION['totp_verified'] = true;
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Invalid or expired authenticator code. Check your device time and try again.';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Two-Step Verification | Vault Breaker</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
<main class="auth-card">
<div class="brand">VAULT<br>BREAKER</div>
<p class="eyebrow">CYBER OPERATIONS DIVISION</p>
<h1>SECOND-FACTOR VERIFICATION</h1>
<p>Enter the current six-digit code from Google Authenticator.</p>
<?php if ($error): ?><p class="notice error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form method="post">
<label>AUTHENTICATOR CODE</label>
<input name="code" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required autocomplete="one-time-code" placeholder="000000" autofocus>
<button class="btn" type="submit">VERIFY IDENTITY</button>
</form>
<p class="muted"><a href="login.php">Return to login</a></p>
</main>
</body>
</html>
