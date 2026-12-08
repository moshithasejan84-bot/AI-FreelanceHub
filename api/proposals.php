<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = get_db();

    if ($method === 'GET') {
        $freelancerId = isset($_GET['freelancer_id']) ? (int)$_GET['freelancer_id'] : null;
        $projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : null;

        $where = [];
        $params = [];
        if ($freelancerId) { $where[] = 'pr.freelancer_id = ?'; $params[] = $freelancerId; }
        if ($projectId) { $where[] = 'pr.project_id = ?'; $params[] = $projectId; }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT pr.proposal_id, pr.cover_letter, pr.bid_amount, pr.proposed_days,
                   pr.status, pr.submitted_at, pr.freelancer_id, pr.project_id,
                   p.title AS project_title, a.display_name AS freelancer_name, ca.display_name AS client_name
            FROM proposal pr
            INNER JOIN project p ON p.project_id = pr.project_id
            INNER JOIN account a ON a.account_id = pr.freelancer_id
            INNER JOIN account ca ON ca.account_id = p.client_id
            {$whereSql}
            ORDER BY pr.submitted_at DESC, pr.proposal_id DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        json_response(['proposals' => $stmt->fetchAll()]);
    }

    if ($method === 'POST') {
        $body = read_json_body();
        if (($body['action'] ?? 'submit') === 'award') {
            $clientId = (int)($body['client_id'] ?? ($_SESSION['user']['account_id'] ?? 102));
            $proposalId = (int)($body['proposal_id'] ?? 0);
            $stmt = $pdo->prepare('CALL sp_award_proposal(?, ?)');
            $stmt->execute([$clientId, $proposalId]);
            $res = $stmt->fetch();
            json_response(['ok' => true, 'assignment_id' => $res['assignment_id'] ?? null]);
        }

        $projectId = (int)($body['project_id'] ?? 0);
        $freelancerId = (int)($_SESSION['user']['account_id'] ?? ($body['freelancer_id'] ?? 1));
        $bidAmount = (float)($body['bid_amount'] ?? 0);
        $proposedDays = (int)($body['proposed_days'] ?? 14);
        $coverLetter = trim((string)($body['cover_letter'] ?? ''));

        if ($projectId <= 0 || $bidAmount <= 0 || $coverLetter === '') {
            json_response(['error' => 'Project, bid amount, and cover letter are required.'], 422);
        }

        $stmt = $pdo->prepare("INSERT INTO proposal (cover_letter, bid_amount, proposed_days, freelancer_id, project_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$coverLetter, $bidAmount, max(1, $proposedDays), $freelancerId, $projectId]);
        json_response(['ok' => true, 'proposal_id' => (int)$pdo->lastInsertId()], 201);
    }

    json_response(['error' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    json_response(['error' => $e->getMessage()], 500);
}
