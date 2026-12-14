<?php
/**
 * User Registration Handler
 * POST: username, fname, lname, email, password, csrf_token
 * Returns JSON: { statusCode: "auth"|"Err"|"duplicate", message?: string }
 */

ob_start();

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../common/csrf.php';
require_once __DIR__ . '/../common/security_logging.php';
require_once __DIR__ . '/../common/validation.php';
require_once __DIR__ . '/../common/session_cookie_config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['statusCode' => 'Err', 'message' => 'Method not allowed']);
    exit;
}

// With open registration switched off, only a valid invite (sent by an admin) may register
require_once __DIR__ . '/../common/invite.php';
$invited_email = ees_invite_email_from_token((string)($_POST['invite'] ?? ''));
if (!REGISTRATION_LINK_ENABLED && $invited_email === null) {
    http_response_code(403);
    echo json_encode(['statusCode' => 'Err', 'message' => 'Registration is currently disabled.']);
    exit;
}

applySessionCookieConfig();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$csrf_token = trim($_POST['csrf_token'] ?? '');
if (!validateCSRFToken($csrf_token)) {
    logSecurityEvent('csrf_failure', ['endpoint' => 'userregister'], 'WARNING');
    http_response_code(403);
    echo json_encode(['statusCode' => 'Err', 'message' => 'Invalid request token']);
    exit;
}

// A valid invite token fixes the email. With REGISTRATION_INVITE_ONLY the token is required.
if ($invited_email === null && REGISTRATION_INVITE_ONLY) {
    logSecurityEvent('register_invalid_invite', ['ip' => $_SERVER['REMOTE_ADDR'] ?? ''], 'WARNING');
    ob_end_clean();
    http_response_code(403);
    echo json_encode(['statusCode' => 'Err', 'message' => 'Your invitation link is invalid or has expired. Please ask for a new one.']);
    exit;
}

$username = sanitizeString($_POST['username'] ?? '');
$fname    = sanitizeString($_POST['fname']    ?? '');
$lname    = sanitizeString($_POST['lname']    ?? '');
$email    = $invited_email ?? sanitizeEmail($_POST['email'] ?? '');
$pass     = $_POST['password'] ?? '';

// Validate inputs
if (empty($username) || empty($fname) || empty($lname) || empty($email) || empty($pass)) {
    ob_end_clean();
    echo json_encode(['statusCode' => 'Err', 'message' => 'All fields are required']);
    exit;
}

$email_check = validateEmail($email);
if ($email_check !== true) {
    ob_end_clean();
    echo json_encode(['statusCode' => 'Err', 'message' => $email_check]);
    exit;
}

$pass_check = REGISTRATION_STRONG_PASSWORD ? validatePasswordStrength($pass) : true;
if ($pass_check !== true) {
    ob_end_clean();
    echo json_encode(['statusCode' => 'Err', 'message' => $pass_check]);
    exit;
}

$pdo = getDB('admin');

try {
    // Check for duplicates
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_user WHERE username = :u OR email = :e");
    $stmt->execute([':u' => $username, ':e' => $email]);
    if ((int)$stmt->fetchColumn() > 0) {
        ob_end_clean();
        echo json_encode(['statusCode' => 'duplicate', 'message' => 'Username or email already exists']);
        exit;
    }

    $hashed = password_hash($pass, PASSWORD_DEFAULT);

    $ins = $pdo->prepare(
        "INSERT INTO tbl_user (firstname, lastname, username, password, email, date_added)
         VALUES (:fname, :lname, :username, :password, :email, NOW())"
    );
    $ins->execute([
        ':fname'    => $fname,
        ':lname'    => $lname,
        ':username' => $username,
        ':password' => $hashed,
        ':email'    => $email,
    ]);

    require_once __DIR__ . '/../common/user_notifications.php';
    ees_set_password_changed_at((int)$pdo->lastInsertId(), $pdo);

    logSecurityEvent('user_registered', ['username' => $username, 'email' => $email], 'INFO');

    // Confirmation email with login link; a mail failure must not fail the registration
    require_once __DIR__ . '/../common/invite.php';
    ees_send_registered_email($email, $fname, $username);

    ob_end_clean();
    echo json_encode(['statusCode' => 'auth']);
} catch (PDOException $e) {
    error_log("userregister PDO error: " . $e->getMessage());
    ob_end_clean();
    echo json_encode(['statusCode' => 'Err', 'message' => 'Server error']);
}
