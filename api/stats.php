<?php
/**
 * API: Player Stats
 * GET  — Fetch current user's stats
 * POST — Update stats after a game (requires login)
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');
session_start();

require_once __DIR__ . '/../db/database.php';

// Auth gate
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$userId = $_SESSION['user_id'];

// ─── GET: Fetch stats ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stats = Database::query(
            'SELECT * FROM stats WHERE user_id = ?',
            [$userId]
        )->fetch();

        if (!$stats) {
            // Create default stats row if missing
            Database::query('INSERT IGNORE INTO stats (user_id) VALUES (?)', [$userId]);
            $stats = [
                'total_games' => 0, 'best_score' => 0,
                'total_kills' => 0, 'highest_wave' => 0,
                'total_playtime' => 0
            ];
        }

        echo json_encode([
            'success' => true,
            'stats' => [
                'totalGames'    => (int)$stats['total_games'],
                'bestScore'     => (int)$stats['best_score'],
                'totalKills'    => (int)$stats['total_kills'],
                'highestWave'   => (int)$stats['highest_wave'],
                'totalPlaytime' => (int)$stats['total_playtime']
            ]
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Server error']);
    }
    exit;
}

// ─── POST: Update stats after a game ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    $score = (int)($input['score'] ?? 0);
    $kills = (int)($input['kills'] ?? 0);
    $wave  = (int)($input['wave'] ?? 1);

    try {
        // Ensure stats row exists
        Database::query('INSERT IGNORE INTO stats (user_id) VALUES (?)', [$userId]);

        Database::query("
            UPDATE stats SET
                total_games = total_games + 1,
                best_score = GREATEST(best_score, ?),
                total_kills = total_kills + ?,
                highest_wave = GREATEST(highest_wave, ?)
            WHERE user_id = ?
        ", [$score, $kills, $wave, $userId]);

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Server error']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
