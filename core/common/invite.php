<?php
/**
 * Invitation helpers
 * - Signed invite tokens so register.php knows which email an invite link belongs to
 * - "You have been registered" confirmation email
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

function ees_invite_key(): string {
    $secret = defined('REGISTRATION_LINK_SECRET') && REGISTRATION_LINK_SECRET !== ''
        ? REGISTRATION_LINK_SECRET
        : ($_ENV['INVITE_SECRET'] ?? '');
    if ($secret !== '') {
        return hash('sha256', $secret, true);
    }
    $name = $_ENV['ADMIN_DB_NAME'] ?? (defined('ADMIN_DB_NAME') ? ADMIN_DB_NAME : 'ees');
    $pass = $_ENV['ADMIN_DB_PASSWORD'] ?? (defined('ADMIN_DB_PASSWORD') ? ADMIN_DB_PASSWORD : 'ees');
    return hash('sha256', 'invite|' . $name . '|' . $pass, true);
}

function ees_b64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function ees_b64url_decode(string $data) {
    return base64_decode(strtr($data, '-_', '+/'), true);
}

/** Build a tamper-proof, expiring token that carries the invited email. */
function ees_invite_token(string $email): string {
    $ttl     = defined('REGISTRATION_LINK_EXPIRY') ? (int)REGISTRATION_LINK_EXPIRY : 86400;
    $payload = ees_b64url_encode(strtolower(trim($email)) . '|' . (time() + $ttl));
    $sig     = ees_b64url_encode(hash_hmac('sha256', $payload, ees_invite_key(), true));
    return $payload . '.' . $sig;
}

/**
 * Decode a token. Returns ['email' => ..., 'expired' => bool] when the signature
 * is valid, or null when the token is malformed or tampered with.
 */
function ees_invite_parse(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        return null;
    }
    [$payload, $sig] = $parts;
    $expected = ees_b64url_encode(hash_hmac('sha256', $payload, ees_invite_key(), true));
    if (!hash_equals($expected, $sig)) {
        return null;
    }
    $decoded = ees_b64url_decode($payload);
    if ($decoded === false || strpos($decoded, '|') === false) {
        return null;
    }
    [$email, $exp] = explode('|', $decoded, 2);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !ctype_digit($exp)) {
        return null;
    }
    return ['email' => $email, 'expired' => time() > (int)$exp];
}

/** Return the invited email for a valid, unexpired token, or null. */
function ees_invite_email_from_token(string $token): ?string {
    $invite = ees_invite_parse($token);
    return ($invite && !$invite['expired']) ? $invite['email'] : null;
}

function ees_new_mailer(): PHPMailer {
    $mail = new PHPMailer();
    $mail->isSMTP();
    $mail->SMTPDebug  = SMTP::DEBUG_OFF;
    $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.hostinger.com';
    $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : 587;
    $mail->SMTPAuth   = true;
    $mail->Username   = defined('SMTP_USERNAME') ? SMTP_USERNAME : '';
    $mail->Password   = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '';
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'allow_self_signed' => false,
        ],
    ];
    $from_email = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : 'no-reply@ecoasisenergy.com';
    $from_name  = defined('SMTP_FROM_NAME')  ? SMTP_FROM_NAME  : 'Ecoasis';
    $mail->setFrom($from_email, $from_name);
    $mail->addReplyTo($from_email, $from_name);
    $mail->CharSet = 'UTF-8';
    return $mail;
}

/** Tell a newly registered user their account exists and how to log in. */
function ees_send_registered_email(string $email, string $fname, string $username): bool {
    $login_url = htmlspecialchars(ees_public_url('login.php'), ENT_QUOTES, 'UTF-8');
    $name      = htmlspecialchars($fname, ENT_QUOTES, 'UTF-8');
    $user      = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');

    try {
        $mail = ees_new_mailer();
        $mail->addAddress($email);
        $mail->Subject = 'Your account is ready - Ecoasis PV Monitoring Platform';
        $mail->isHTML(true);
        $mail->Body =
            '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;color:#222;line-height:1.5;">' .
            '<h2 style="margin:0 0 16px;">Welcome to Ecoasis PV Monitoring Platform</h2>' .
            '<p>Hi ' . $name . ',</p>' .
            '<p>Your account has been created successfully. Your username is <b>' . $user . '</b>.</p>' .
            '<p><b>You do not need to register again.</b> From now on, sign in using the button below. ' .
            'We recommend bookmarking the login page.</p>' .
            '<p style="margin:28px 0;">' .
            '<a href="' . $login_url . '" style="background:#1e7e34;color:#fff;text-decoration:none;' .
            'padding:12px 28px;border-radius:6px;font-weight:bold;display:inline-block;">Log in to EES</a></p>' .
            '<p style="font-size:13px;color:#666;">Or copy this link into your browser:<br>' .
            '<a href="' . $login_url . '">' . $login_url . '</a></p>' .
            '<p style="font-size:13px;color:#666;">If you did not create this account, please contact us.</p>' .
            '</div>';
        $mail->AltBody = "Hi {$fname},\n\nYour Ecoasis EES account ({$username}) has been created. " .
                         "You do not need to register again. Log in here: " . ees_public_url('login.php');

        if (!$mail->send()) {
            error_log('ees_send_registered_email PHPMailer error: ' . $mail->ErrorInfo);
            return false;
        }
        return true;
    } catch (\Exception $e) {
        error_log('ees_send_registered_email error: ' . $e->getMessage());
        return false;
    }
}
