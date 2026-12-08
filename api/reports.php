<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

try {
    $pdo = get_db();
    $start = $_GET['start'] ?? '2026-01-01';
    $end = $_GET['end'] ?? '2026-12-31';

    $stmt = $pdo->prepare('CALL sp_revenue_report(?, ?)');
    $stmt->execute([$start, $end]);
    $revenue = $stmt->fetchAll();
    $stmt->closeCursor();

    $freelancers = $pdo->query('SELECT * FROM vw_freelancer_delivery_summary ORDER BY freelancer_id ASC')->fetchAll();
    $projects = $pdo->query('SELECT * FROM vw_project_payment_summary ORDER BY project_id ASC')->fetchAll();

    json_response([
        'revenue' => $revenue,
        'freelancer_summary' => $freelancers,
        'project_summary' => $projects,
    ]);
} catch (Throwable $e) {
    json_response(['error' => $e->getMessage()], 500);
}
