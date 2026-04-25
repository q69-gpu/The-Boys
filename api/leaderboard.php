<?php
/**
 * API: Leaderboard
 * GET  — Fetch top 10 global leaderboard entries
 * POST — Save a new score (requires login)
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');
session_start();

require_once __DIR__ . '/../db/database.php';

// ─── GET: Fetch global leaderboard ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $rows = Database::query("
            SELECT l.score, l.kills, l.wave, l.played_at,
                   u.username AS name
            FROM leaderboard l
            JOIN users u ON l.user_id = u.id
            ORDER BY l.score DESC
            LIMIT 10
        ")->fetchAll();

        // Format dates
        foreach ($rows as &$row) {
            $row['date'] = date('n/j/Y', strtotime($row['played_at']));
            unset($row['played_at']);
        }

        echo json_encode(['success' => true, 'leaderboard' => $rows]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Server error']);
    }
    exit;
}

// ─── POST: Save a new score ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $score = (int)($input['score'] ?? 0);
    $kills = (int)($input['kills'] ?? 0);
    $wave  = (int)($input['wave'] ?? 1);

    if ($score < 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid score']);
        exit;
    }

    try {
        Database::query(
            'INSERT INTO leaderboard (user_id, score, kills, wave) VALUES (?, ?, ?, ?)',
            [$_SESSION['user_id'], $score, $kills, $wave]
        );

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Server error']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
