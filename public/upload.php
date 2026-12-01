<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/documents.php';
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new RuntimeException('Usa POST.');
    if (!isset($_FILES['documents']) || !is_array($_FILES['documents'])
    || !isset($_FILES['documents']['name'], $_FILES['documents']['tmp_name'], $_FILES['documents']['error'])
    || !is_array($_FILES['documents']['name'])) {
    throw new RuntimeException('Selecciona al menos un archivo.');
}

$files = $_FILES['documents'];
$saved = [];

for ($i = 0; $i < count($files['name']); $i++) {
    $errorCode = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
    if ($errorCode !== UPLOAD_ERR_OK) {
        throw new RuntimeException('La carga del archivo falló (código ' . $errorCode . ').');
    }
    $saved[] = saveDocument($files['name'][$i], $files['tmp_name'][$i]);
}

    
    echo json_encode(['documents' => $saved], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(400);
    echo json_encode(['error' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>