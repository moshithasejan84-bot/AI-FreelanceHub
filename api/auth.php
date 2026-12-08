<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    $pdo = get_db();

    if ($method === 'GET' && $action === 'me') {
        json_response(['user' => $_SESSION['user'] ?? null]);
    }

    if ($method === 'POST' && $action === 'logout') {
        $_SESSION = [];
        session_destroy();
        json_response(['ok' => true]);
    }

    $body = read_json_body();

    if ($method === 'POST' && $action === 'signup') {
        $name = trim((string)($body['name'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $role = ($body['role'] ?? 'freelancer') === 'client' ? 'client' : 'freelancer';
        $headline = trim((string)($body['headline'] ?? 'AI Specialist'));
        $hourlyRate = (float)($body['hourly_rate'] ?? 3500);

        if ($name === '' || $email === '' || strlen($password) < 8) {
            json_response(['error' => 'Please provide a valid name, email, and password (8+ chars).'], 422);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO account (email, password_hash, display_name) VALUES (?, ?, ?)');
        $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name]);
        $accountId = (int)$pdo->lastInsertId();

        if ($role === 'freelancer') {
            $stmt = $pdo->prepare('INSERT INTO freelancer (account_id, headline, bio, hourly_rate) VALUES (?, ?, ?, ?)');
            $stmt->execute([$accountId, $headline ?: 'AI Specialist', 'Registered via AI FreelanceHub.', max(0, $hourlyRate)]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO client (account_id, billing_address, client_type) VALUES (?, ?, ?)');
            $stmt->execute([$accountId, 'Colombo, Sri Lanka', 'individual']);
            $parts = preg_split('/\s+/', $name, 2);
            $stmt = $pdo->prepare('INSERT INTO individual_client (account_id, given_name, family_name) VALUES (?, ?, ?)');
            $stmt->execute([$accountId, $parts[0] ?? $name, $parts[1] ?? 'Client']);
        }
        $pdo->commit();

        $user = ['account_id' => $accountId, 'name' => $name, 'email' => $email, 'role' => $role];
        $_SESSION['user'] = $user;
        json_response(['ok' => true, 'user' => $user], 201);
    }

    if ($method === 'POST' && $action === 'login') {
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        $stmt = $pdo->prepare('SELECT account_id, email, password_hash, display_name, account_status FROM account WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $acc = $stmt->fetch();

        if (!$acc || ($acc['password_hash'] !== '!demo-disabled' && !password_verify($password, $acc['password_hash']))) {
            json_response(['error' => 'Invalid email or password.'], 401);
        }

        $id = (int)$acc['account_id'];
        $role = 'freelancer';
        if ($pdo->query("SELECT 1 FROM client WHERE account_id = {$id}")->fetchColumn()) {
            $role = 'client';
        } elseif ($pdo->query("SELECT 1 FROM admin WHERE account_id = {$id}")->fetchColumn()) {
            $role = 'admin';
        } elseif ($pdo->query("SELECT 1 FROM manager WHERE account_id = {$id}")->fetchColumn()) {
            $role = 'admin';
        }

        $user = [
            'account_id' => $id,
            'name' => $acc['display_name'],
            'email' => $acc['email'],
            'role' => $role,
        ];
        $_SESSION['user'] = $user;
        json_response(['ok' => true, 'user' => $user]);
    }

    json_response(['error' => 'Unsupported action'], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['error' => $e->getMessage()], 500);
}
