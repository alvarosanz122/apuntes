<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../vendor/autoload.php';

function splitIntoChunks(string $text, int $size = 900, int $overlap = 120): array {
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if ($text === '') return [];
    $parts = [];
    $length = mb_strlen($text, 'UTF-8');
    for ($start = 0; $start < $length; $start += ($size - $overlap)) {
        $part = trim(mb_substr($text, $start, $size, 'UTF-8'));
        if ($part !== '') $parts[] = $part;
    }
    return $parts;
}

function extractDocumentText(string $path, string $extension): string {
    if ($extension === 'txt' || $extension === 'md') {
        $text = file_get_contents($path);
        if ($text === false) throw new RuntimeException('No se pudo leer el archivo.');
        return $text;
    }
    if ($extension === 'pdf') {
        $parser = new Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($path);
        return $pdf->getText();
    }
    throw new RuntimeException('Tipo de archivo no permitido.');
}

function saveDocument(string $originalName, string $temporaryPath): array {
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, ['txt', 'md', 'pdf'], true)) {
        throw new RuntimeException('Solo se aceptan archivos TXT, MD o PDF.');
    }
    $maxBytes = 5 * 1024 * 1024;
    if (!is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('La carga no es válida.');
    }
    $size = filesize($temporaryPath);
    if ($size === false || $size > $maxBytes) {
        throw new RuntimeException('El archivo supera 5 MB o no se pudo validar su tamaño.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    if ($extension === 'pdf' && $mime !== 'application/pdf') {
        throw new RuntimeException('El contenido no parece ser un PDF válido.');
    }
    if (in_array($extension, ['txt', 'md'], true)
        && (!is_string($mime) || !str_starts_with($mime, 'text/'))) {
        throw new RuntimeException('TXT y MD deben contener texto legible.');
    }
    $id = bin2hex(random_bytes(16));
    $storedName = $id . '.' . $extension;
    $folder = __DIR__ . '/../storage/documents';
    if (!is_dir($folder)) mkdir($folder, 0700, true);
    $destination = $folder . '/' . $storedName;
    if (!move_uploaded_file($temporaryPath, $destination)) {
        throw new RuntimeException('No se pudo guardar el documento.');
    }
    try {
        $text = extractDocumentText($destination, $extension);
        if (trim($text) === '') throw new RuntimeException('No se encontró texto. Si el PDF es una imagen escaneada, esta versión necesita OCR.');
        $chunks = splitIntoChunks($text);
        if (!$chunks) throw new RuntimeException('No se pudo obtener texto útil del archivo.');

        $pdo = db();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO documents(id, original_name, stored_name, mime_type, created_at) VALUES(?,?,?,?,?)');
        $stmt->execute([$id, basename($originalName), $storedName, $extension, nowIso()]);
        $insertChunk = $pdo->prepare('INSERT INTO chunks(document_id, chunk_index, content) VALUES(?,?,?)');
        $insertSearch = $pdo->prepare('INSERT INTO chunks_search(content, document_id, chunk_id) VALUES(?,?,?)');
        foreach ($chunks as $index => $content) {
            $insertChunk->execute([$id, $index, $content]);
            $chunkId = (int)$pdo->lastInsertId();
            $insertSearch->execute([$content, $id, $chunkId]);
        }
        $pdo->commit();
        return ['id' => $id, 'name' => basename($originalName), 'chunks' => count($chunks)];
    } catch (Throwable $error) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        if (is_file($destination)) unlink($destination);
        throw $error;
    }
}
?>