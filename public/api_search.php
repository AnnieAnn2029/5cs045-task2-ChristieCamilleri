<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/search_helper.php';

header('Content-Type: application/json');

$title = trim($_GET['title'] ?? '');
$genre = trim($_GET['genre'] ?? '');
$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT) ?: null;
$status = trim($_GET['status'] ?? '');

$results = searchAnime($pdo, $title, $genre, $year, $status);

echo json_encode($results);
