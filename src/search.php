<?php
require_once __DIR__ . '/db.php';

function getQuizChunks(int $limit = 4): array {
    $sql = 'SELECT c.id, c.document_id, c.chunk_index, c.content, d.original_name
        FROM chunks c
        JOIN documents d ON d.id = c.document_id
        ORDER BY d.created_at DESC, c.chunk_index ASC
        LIMIT :limit';
    $statement = db()->prepare($sql);
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

?>