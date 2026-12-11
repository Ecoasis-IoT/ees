<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/common/session_cookie_config.php';

if (session_status() === PHP_SESSION_NONE) {
    applySessionCookieConfig();
    session_start();
}
$session_lifetime = defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 14400;
if (isset($_SESSION['id']) && (time() - ($_SESSION['last_activity'] ?? 0)) < $session_lifetime) {
    header('Location: ' . ees_url_path('dashboard.php'));
    exit;
}

// Invite links carry a signed token. With REGISTRATION_INVITE_ONLY a valid, unexpired
// token is required; otherwise it only pre-fills the email.
require_once __DIR__ . '/common/invite.php';
$invite_token  = (string)($_GET['invite'] ?? '');
$invite        = $invite_token !== '' ? ees_invite_parse($invite_token) : null;
$invited_email = null;
$invite_error  = null;

if ($invite !== null) {
    // Invite link already used? Send the person to login instead of registering again.
    $stmt = getDB('admin')->prepare('SELECT 1 FROM tbl_user WHERE email = ? LIMIT 1');
    $stmt->execute([$invite['email']]);
    if ($stmt->fetchColumn()) {
        header('Location: ' . ees_url_path('login.php') . '?already_registered=1');
        exit;
    }
    if (!$invite['expired']) {
        $invited_email = $invite['email'];
    } elseif (REGISTRATION_INVITE_ONLY) {
        $invite_error = 'This invitation link has expired. Please ask your administrator to send you a new one.';
    }
} elseif (REGISTRATION_INVITE_ONLY) {
    $invite_error = 'Registration is by invitation only. Please use the link from your invitation email.';
}

// With open registration switched off, only signed invite links (sent by an admin) get through.
if (!REGISTRATION_LINK_ENABLED) {
    if ($invite === null) {
        http_response_code(404);
        include __DIR__ . '/error-404.php';
        exit;
    }
    if ($invite['expired']) {
        $invite_error = 'This invitation link has expired. Please ask your administrator to send you a new one.';
    }
}

require_once __DIR__ . '/common/csrf.php';
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Create Account | EES</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge, chrome=1">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="image/x-icon" href="assets/images/logo_icon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/ees-theme.css">
</head>
<body>

<div class="ees-auth-body">

    <!-- Left brand panel -->
    <div class="ees-auth-panel-left">
        <div class="ees-auth-brand">
            <img src="assets/images/logo_icon.png" alt="Ecoasis">
            <h1>Ecoasis EES</h1>
            <p>Ecoasis Energy System — monitor and manage your solar installations in real time.</p>
        </div>
        <div class="ees-auth-features">
            <div class="ees-auth-feature">
                <i class="fa fa-bolt"></i>
                <span>Real-time energy production monitoring</span>
            </div>
            <div class="ees-auth-feature">
                <i class="fa fa-line-chart"></i>
                <span>Multi-site analytics and reporting</span>
            </div>
            <div class="ees-auth-feature">
                <i class="fa fa-shield"></i>
                <span>Secure, role-based access control</span>
            </div>
        </div>
    </div>

    <!-- Right form panel -->
    <div class="ees-auth-panel-right">
        <div class="ees-auth-card">

            <div class="ees-auth-card-header">
                <h2>Create Account</h2>
                <p>Fill in the details below to register</p>
            </div>

            <?php if ($invite_error !== null): ?>
            <div class="alert alert-warning" role="alert"><?= htmlspecialchars($invite_error, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="ees-auth-footer-link" style="margin-top:16px;">
                Already have an account? <a href="login">Sign In</a>
            </div>
            <?php else: ?>
            <form onsubmit="return false;">
                <input type="hidden" id="invite" value="<?= htmlspecialchars($invite_token, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                    <label class="form-label" for="uname">Username</label>
                    <input type="text" class="form-control" id="uname"
                           placeholder="Choose a username" autocomplete="username">
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" class="form-control" id="email" <?= $invited_email !== null ? 'readonly' : '' ?>
                           placeholder="Enter your email" autocomplete="email"
                           value="<?= htmlspecialchars($invited_email ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div style="display:flex;gap:12px;">
                    <div class="form-group" style="flex:1;">
                        <label class="form-label" for="fname">First Name</label>
                        <input type="text" class="form-control" id="fname"
                               placeholder="First name" autocomplete="given-name">
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label class="form-label" for="lname">Last Name</label>
                        <input type="text" class="form-control" id="lname"
                               placeholder="Last name" autocomplete="family-name">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password"
                           placeholder="Create a strong password" autocomplete="new-password">
                </div>

                <div style="margin-top:24px;">
                    <input type="button" class="btn btn-primary btn-lg btn-block"
                           onclick="auth()" value="Create Account">
                </div>

                <div class="ees-auth-footer-link" style="margin-top:16px;">
                    Already have an account? <a href="login">Sign In</a>
                </div>
            </form>
            <?php endif; ?>

        </div>
    </div>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"
        integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="assets/js/ees-utils.js"></script>
<script src="assets/js/pages/register.js"></script>
</body>
</html>
