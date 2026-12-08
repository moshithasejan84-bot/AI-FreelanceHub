<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = get_db();

    if ($method === 'GET') {
        $sql = "
            SELECT pay.payment_id, pay.amount, pay.status, pay.created_at, pay.paid_at, pay.reference,
                   pay.assignment_id, p.title AS project_title,
                   ca.display_name AS client_name, fa.display_name AS freelancer_name,
                   fn_assignment_balance(pay.assignment_id) AS remaining_balance
            FROM payment pay
            INNER JOIN assignment a ON a.assignment_id = pay.assignment_id
            INNER JOIN proposal pr ON pr.proposal_id = a.proposal_id
            INNER JOIN project p ON p.project_id = pr.project_id
            INNER JOIN account ca ON ca.account_id = p.client_id
            INNER JOIN account fa ON fa.account_id = pr.freelancer_id
            ORDER BY pay.payment_id DESC
        ";
        $payments = $pdo->query($sql)->fetchAll();
        $summary = $pdo->query("SELECT * FROM vw_project_payment_summary ORDER BY project_id ASC")->fetchAll();
        json_response(['payments' => $payments, 'project_summary' => $summary]);
    }

    if ($method === 'POST') {
        $body = read_json_body();
        $paymentId = (int)($body['payment_id'] ?? 0);
        if ($paymentId <= 0) {
            json_response(['error' => 'Invalid payment_id'], 422);
        }
        $stmt = $pdo->prepare("UPDATE payment SET status = 'paid', paid_at = NOW() WHERE payment_id = ? AND status = 'pending'");
        $stmt->execute([$paymentId]);
        json_response(['ok' => true]);
    }

    json_response(['error' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    json_response(['error' => $e->getMessage()], 500);
}
