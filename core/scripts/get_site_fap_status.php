<?php
ob_start();
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/db_key_helper.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
    ob_end_clean();
    echo json_encode(['status' => 'Err']);
    exit;
}

$site_db = trim($_POST['site_db'] ?? '');
if ($site_db === '') {
    ob_end_clean();
    echo json_encode(['status' => 'Err']);
    exit;
}

$pdo = getDB(ees_db_key($site_db));

try {
    // A plant can have more than one panel device (e.g. a combined weather+switchgear
    // UC300, or separate units). Take the latest reading PER dev_eui and raise the
    // alarm if any of them is active, so a newer "normal" reading from one device can
    // never mask a real alarm reported by another.
    $reportFault = preg_match('/sainte_marie/', $site_db) === 1;
    $faultSql = '0 AS fault';
    if ($reportFault) {
        $faultCol = $pdo->query("SHOW COLUMNS FROM tbl_main_FAP LIKE 'fault'");
        if ($faultCol && $faultCol->fetch()) {
            $faultSql = 't.fault';
        }
    }
    $stmt = $pdo->query(
        "SELECT t.status, $faultSql
           FROM tbl_main_FAP t
           JOIN (SELECT dev_eui, MAX(id) AS max_id FROM tbl_main_FAP GROUP BY dev_eui) m
             ON m.dev_eui = t.dev_eui AND m.max_id = t.id"
    );
    $rows = $stmt->fetchAll();

    $panel_status = 0;
    $fault_status = 0;
    foreach ($rows as $r) {
        if ((int)$r['status'] === 1) { $panel_status = 1; }
        if ((int)($r['fault'] ?? 0) === 1) { $fault_status = 1; }
    }

    $has_data = count($rows) > 0;

    ob_end_clean();
    echo json_encode([
        'status'       => 'OK',
        'alarm_active' => $has_data && $panel_status === 1,
        'fault_active' => $has_data && $fault_status === 1,
        'panel_status' => $has_data ? $panel_status : null,
        'has_data'     => $has_data,
    ]);
} catch (PDOException $e) {
    error_log('get_site_fap_status error: ' . $e->getMessage());
    ob_end_clean();
    echo json_encode([
        'status'       => 'OK',
        'alarm_active' => false,
        'fault_active' => false,
        'panel_status' => null,
        'has_data'     => false,
        'missing'      => true,
    ]);
}
