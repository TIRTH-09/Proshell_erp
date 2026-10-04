<?php
/**
 * ProShell ERP – QR Labels: AJAX Roll Search API
 *
 * Returns JSON array of matching paper rolls.
 * Searches by: system_roll_number, supplier_reel_number, supplier_name.
 *
 * GET Parameters:
 *   q  = search query (partial match)
 *
 * Access: Admin, Production 1, Production 2.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$search = trim($_GET['q'] ?? '');

try {
    $db   = getDB();
    $sql  = "SELECT id, system_roll_number, supplier_name, invoice_date,
                    gsm, bf, deckle_size, type_of_paper, gross_weight,
                    supplier_reel_number, note
             FROM   paper_rolls";
    $params = [];

    if ($search !== '') {
        $sql   .= " WHERE system_roll_number   LIKE :q
                       OR  supplier_reel_number LIKE :q
                       OR  supplier_name        LIKE :q";
        $params[':q'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rolls = $stmt->fetchAll();

    // Format for JSON response
    $result = [];
    foreach ($rolls as $r) {
        $result[] = [
            'id'                   => (int) $r['id'],
            'system_roll_number'   => $r['system_roll_number'],
            'supplier_name'        => $r['supplier_name'],
            'invoice_date'         => date('d M Y', strtotime($r['invoice_date'])),
            'invoice_date_raw'     => $r['invoice_date'],
            'gsm'                  => rtrim(rtrim(number_format((float)$r['gsm'], 2), '0'), '.'),
            'bf'                   => rtrim(rtrim(number_format((float)$r['bf'], 2), '0'), '.'),
            'deckle_size'          => $r['deckle_size'],
            'type_of_paper'        => $r['type_of_paper'] ?? '—',
            'gross_weight'         => number_format((float)$r['gross_weight'], 2),
            'supplier_reel_number' => $r['supplier_reel_number'],
            'note'                 => $r['note'] ?? '',
        ];
    }

    echo json_encode($result);

} catch (PDOException $e) {
    error_log('[QR search_rolls] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error.']);
}
