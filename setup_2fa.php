<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/totp.php';

if (empty($_SESSION['agent_id'])) {
    header('Location: login.php');
    exit;
}

$agentId = (int)$_SESSION['agent_id'];
$q = $pdo->prepare('SELECT codename,totp_enabled FROM agents WHERE id=?');
$q->execute([$agentId]);
$agent = $q->fetch();
if (!$agent) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}
if ((int)$agent['totp_enabled'] === 1) {
    $_SESSION['totp_verified'] = true;
    header('Location: dashboard.php');
    exit;
}

if (empty($_SESSION['totp_setup_secret'])) {
    $_SESSION['totp_setup_secret'] = generate_totp_secret();
}
$secret = $_SESSION['totp_setup_secret'];
$issuer = 'Vault Breaker';
$label = rawurlencode($issuer . ':' . $agent['codename']);
$otpauthUri = 'otpauth://totp/' . $label . '?secret=' . rawurlencode($secret)
    . '&issuer=' . rawurlencode($issuer)
    . '&algorithm=SHA1&digits=6&period=30';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    if (verify_totp_code($secret, $code)) {
        $update = $pdo->prepare('UPDATE agents SET totp_secret=?,totp_enabled=1 WHERE id=?');
        $update->execute([$secret, $agentId]);
        unset($_SESSION['totp_setup_secret']);
        $_SESSION['totp_verified'] = true;
        header('Location: dashboard.php?authenticator=enabled');
        exit;
    }
    $error = 'That code is not valid. Enter the current code shown in your authenticator app.';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Set Up Authenticator | Vault Breaker</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
<main class="auth-card">
<div class="brand">VAULT<br>BREAKER</div>
<p class="eyebrow">CYBER OPERATIONS DIVISION</p>
<h1>SET UP TWO-STEP VERIFICATION</h1>
<p>1. Open Google Authenticator on your phone and tap <strong>+</strong>.</p>
<p>2. Select <strong>Scan a QR code</strong>, then scan the code below.</p>
<div style="display:flex;justify-content:center;margin:22px 0">
  <div id="authenticator-qr" role="img" aria-label="QR code for setting up Google Authenticator"
       style="background:#fff;padding:14px;border-radius:10px;min-width:228px;min-height:228px;display:flex;align-items:center;justify-content:center">
    <span style="color:#222">Loading QR code…</span>
  </div>
</div>
<p id="qr-status" class="muted" style="text-align:center">If the QR code does not appear, use the manual setup key below.</p>
<p><strong>Account:</strong> <?= htmlspecialchars($agent['codename'], ENT_QUOTES, 'UTF-8') ?></p>
<details>
<summary>Can't scan? Enter setup key manually</summary>
<p><strong>Your setup key:</strong></p>
<p style="font-size:1.1rem;letter-spacing:.12em;word-break:break-all"><strong><?= htmlspecialchars($secret, ENT_QUOTES, 'UTF-8') ?></strong></p>
<p class="muted">Choose time-based key (TOTP). Keep this secret private. Do not share it or commit it to GitHub.</p>
</details>
<details>
<summary>Advanced: authenticator provisioning URI</summary>
<p style="word-break:break-all"><?= htmlspecialchars($otpauthUri, ENT_QUOTES, 'UTF-8') ?></p>
</details>
<?php if ($error): ?><p class="notice error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form method="post">
<label>ENTER THE SIX-DIGIT CODE TO CONFIRM SETUP</label>
<input name="code" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required autocomplete="one-time-code" placeholder="000000">
<button class="btn" type="submit">ENABLE AUTHENTICATOR</button>
</form>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
    const qrContainer = document.getElementById('authenticator-qr');
    const status = document.getElementById('qr-status');
    const provisioningUri = <?= json_encode($otpauthUri, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    if (typeof QRCode === 'undefined') {
        qrContainer.innerHTML = '<span style="color:#222;text-align:center">QR library unavailable</span>';
        status.textContent = 'Check your internet connection, or open the manual setup key above.';
        return;
    }

    qrContainer.innerHTML = '';
    new QRCode(qrContainer, {
        text: provisioningUri,
        width: 200,
        height: 200,
        colorDark: '#000000',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M
    });
    status.textContent = 'Scan this QR code using Google Authenticator.';
})();
</script>
</body>
</html>
