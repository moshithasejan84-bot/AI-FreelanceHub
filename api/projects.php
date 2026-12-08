<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = get_db();

    if ($method === 'GET') {
        $sql = "
            SELECT p.project_id, p.title, p.brief, p.budget, p.status, p.posted_at, p.client_id,
                   a.display_name AS client_name,
                   COALESCE(oc.organization_name, a.display_name) AS company_name,
                   c.client_type,
                   (SELECT COUNT(*) FROM proposal pr WHERE pr.project_id = p.project_id) AS proposals_count,
                   GROUP_CONCAT(DISTINCT s.skill_name ORDER BY s.skill_name SEPARATOR ',') AS skills,
                   MIN(cat.category_name) AS category_name
            FROM project p
            INNER JOIN client c ON c.account_id = p.client_id
            INNER JOIN account a ON a.account_id = c.account_id
            LEFT JOIN organization_client oc ON oc.account_id = c.account_id
            LEFT JOIN project_skill ps ON ps.project_id = p.project_id
            LEFT JOIN ai_skill s ON s.skill_id = ps.skill_id
            LEFT JOIN category cat ON cat.category_id = s.category_id
            GROUP BY p.project_id, p.title, p.brief, p.budget, p.status, p.posted_at, p.client_id, a.display_name, oc.organization_name, c.client_type
            ORDER BY p.posted_at DESC, p.project_id DESC
        ";
        $rows = $pdo->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['skills'] = $r['skills'] ? explode(',', $r['skills']) : ['AI'];
            $r['category_name'] = $r['category_name'] ?: 'Machine Learning';
        }
        json_response(['projects' => $rows]);
    }

    if ($method === 'POST') {
        $body = read_json_body();
        $title = trim((string)($body['title'] ?? ''));
        $brief = trim((string)($body['brief'] ?? ''));
        $budget = (float)($body['budget'] ?? 0);
        $clientId = (int)($_SESSION['user']['account_id'] ?? ($body['client_id'] ?? 111));

        if ($title === '' || $brief === '' || $budget <= 0) {
            json_response(['error' => 'Title, brief, and positive budget are required.'], 422);
        }

        $stmt = $pdo->prepare("INSERT INTO project (title, brief, budget, status, client_id) VALUES (?, ?, ?, 'open', ?)");
        $stmt->execute([$title, $brief, $budget, $clientId]);
        json_response(['ok' => true, 'project_id' => (int)$pdo->lastInsertId()], 201);
    }

    json_response(['error' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    json_response(['error' => $e->getMessage()], 500);
}
