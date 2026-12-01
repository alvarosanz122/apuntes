<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$data = json_decode(file_get_contents('php://input'), true);
$id = is_array($data) ? ($data['id'] ?? '') : '';
if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/', $id)) {
    http_response_code(400); echo json_encode(['error' => 'Identificador no válido.']); exit;
}
$pdo = db();
$stmt = $pdo->prepare('SELECT stored_name FROM documents WHERE id = ?');
$stmt->execute([$id]);
$document = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$document) { http_response_code(404); echo json_encode(['error' => 'Documento no encontrado.']); exit; }
$pdo->beginTransaction();
$find = $pdo->prepare('SELECT id FROM chunks WHERE document_id = ?');
$find->execute([$id]);
$deleteSearch = $pdo->prepare('DELETE FROM chunks_search WHERE document_id = ?');
$deleteSearch->execute([$id]);
$deleteChunks = $pdo->prepare('DELETE FROM chunks WHERE document_id = ?');
$deleteChunks->execute([$id]);
$deleteDoc = $pdo->prepare('DELETE FROM documents WHERE id = ?');
$deleteDoc->execute([$id]);
$pdo->commit();
$path = __DIR__ . '/../storage/documents/' . $document['stored_name'];
if (is_file($path)) unlink($path);
echo json_encode(['deleted' => true]);

?>