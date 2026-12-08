<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

try {
    $pdo = get_db();
    $sql = "
        SELECT f.account_id, a.display_name, a.email, f.headline, f.bio, f.hourly_rate,
               ROUND(COALESCE(fn_freelancer_rating(f.account_id), 4.9), 2) AS avg_rating,
               GROUP_CONCAT(DISTINCT s.skill_name ORDER BY s.skill_name SEPARATOR ',') AS skills,
               MIN(cat.category_name) AS category_name
        FROM freelancer f
        INNER JOIN account a ON a.account_id = f.account_id
        LEFT JOIN freelancer_skill fs ON fs.freelancer_id = f.account_id
        LEFT JOIN ai_skill s ON s.skill_id = fs.skill_id
        LEFT JOIN category cat ON cat.category_id = s.category_id
        WHERE a.account_status = 'active'
        GROUP BY f.account_id, a.display_name, a.email, f.headline, f.bio, f.hourly_rate
        ORDER BY f.account_id ASC
    ";
    $rows = $pdo->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $r['skills'] = $r['skills'] ? explode(',', $r['skills']) : ['AI'];
        $r['category_name'] = $r['category_name'] ?: 'Machine Learning';
    }
    json_response(['freelancers' => $rows]);
} catch (Throwable $e) {
    json_response(['error' => $e->getMessage()], 500);
}
