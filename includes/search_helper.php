<?php
function searchAnime(PDO $pdo, string $title = '', string $genre = '', ?int $year = null, string $status = ''): array {
    $sql = 'SELECT id, title, genre, release_year, status FROM anime WHERE 1=1';
    $params = [];

    if ($title !== '') {
        $sql .= ' AND title LIKE ?';
        $params[] = '%' . $title . '%';
    }
    if ($genre !== '') {
        $sql .= ' AND genre LIKE ?';
        $params[] = '%' . $genre . '%';
    }
    if ($year) {
        $sql .= ' AND release_year = ?';
        $params[] = $year;
    }
    if ($status !== '') {
        $sql .= ' AND status = ?';
        $params[] = $status;
    }

    $sql .= ' ORDER BY title';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
