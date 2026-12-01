<?php
require_once __DIR__ . '/db.php';

function currentSessionId(): string {
    $id = $_COOKIE['agent2_session'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $id)) {
        $id = bin2hex(random_bytes(16));
        setcookie('agent2_session', $id, [
            'expires' => time() + 60 * 60 * 24 * 30,
            'path' => '/', 'httponly' => true, 'samesite' => 'Strict'
        ]);
    }
    $statement = db()->prepare('INSERT OR IGNORE INTO sessions(id, created_at) VALUES(?, ?)');
    $statement->execute([$id, nowIso()]);
    return $id;
}

function saveMessage(string $sessionId, string $role, string $content): void {
    $statement = db()->prepare('INSERT INTO messages(session_id, role, content, created_at) VALUES(?,?,?,?)');
    $statement->execute([$sessionId, $role, $content, nowIso()]);
}

function recentMessages(string $sessionId, int $limit = 6): array {
    $statement = db()->prepare('SELECT role, content FROM messages WHERE session_id = ? ORDER BY id DESC LIMIT ?');
    $statement->bindValue(1, $sessionId, PDO::PARAM_STR);
    $statement->bindValue(2, $limit, PDO::PARAM_INT);
    $statement->execute();
    return array_reverse($statement->fetchAll(PDO::FETCH_ASSOC));
}