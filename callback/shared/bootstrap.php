<?php
/**
 * Callback Bootstrap
 * Loads the central config.php so every callback site can call
 *   $pdo = getDB('site_key');
 * instead of hardcoding credentials.
 */
require_once __DIR__ . '/../../config.php';

/**
 * Optionally verify incoming webhook requests.
 *
 * Controlled by .env / config.php constants:
 *   WEBHOOK_REQUIRE_SIGNATURE  — master on/off switch (default: false)
 *   WEBHOOK_IP_WHITELIST       — comma-separated IP list; empty = any IP allowed
 *   WEBHOOK_SECRET             — shared secret, sent as X-Webhook-Token header or used for an X-Signature HMAC
 *
 * The raw POST body must be passed in so the HMAC is computed over the
 * original bytes (before any json_decode).
 *
 * Terminates with HTTP 403 if a check fails.
 */
function verifyWebhookRequest(string $rawBody = ''): void
{
    // Master switch — default off so existing deployments are unaffected
    if (!WEBHOOK_REQUIRE_SIGNATURE) {
        return;
    }

    // ── IP whitelist ───────────────────────────────────────────────────────
    $whitelist = trim(WEBHOOK_IP_WHITELIST);
    if ($whitelist !== '') {
        $allowed  = array_map('trim', explode(',', $whitelist));
        // Forwarding headers are only honoured from TRUSTED_PROXIES (see ees_client_ip)
        $clientIp = ees_client_ip();

        if (!in_array($clientIp, $allowed, true)) {
            error_log("Webhook blocked: IP {$clientIp} not in whitelist");
            http_response_code(403);
            exit;
        }
    }

    // ── HMAC-SHA256 signature ──────────────────────────────────────────────
    $secret = WEBHOOK_SECRET;
    if ($secret === '') {
        // Signature verification is required but no secret is configured — reject all requests.
        error_log("Webhook blocked: WEBHOOK_REQUIRE_SIGNATURE is true but WEBHOOK_SECRET is empty");
        http_response_code(403);
        exit;
    }

    // Shared token: ChirpStack's HTTP integration cannot sign payloads, but it can send
    // a fixed header. Configure the integration with  X-Webhook-Token: <WEBHOOK_SECRET>
    $receivedToken = $_SERVER['HTTP_X_WEBHOOK_TOKEN'] ?? '';
    if ($receivedToken !== '' && hash_equals($secret, $receivedToken)) {
        return;
    }

    // Generic signed webhooks: header "X-Signature" (hex-encoded HMAC-SHA256 of the body)
    $receivedSig = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
    $expectedSig = hash_hmac('sha256', $rawBody, $secret);

    if (!hash_equals($expectedSig, strtolower($receivedSig))) {
        error_log("Webhook blocked: missing or invalid X-Webhook-Token / X-Signature");
        http_response_code(403);
        exit;
    }
}

/** Log incoming ChirpStack / device webhook to audit trail. */
function ees_audit_log_webhook(string $siteKey, array $payload): void
{
    if (!function_exists('logAuditEvent')) {
        require_once __DIR__ . '/../../core/common/audit_logging.php';
    }
    logAuditEvent('system', 'webhook_received', [
        'site'   => $siteKey,
        'fPort'  => $payload['fPort'] ?? null,
        'devEui' => $payload['deviceInfo']['devEui'] ?? null,
    ], 'INFO', $siteKey, 'ChirpStack webhook received');
}
