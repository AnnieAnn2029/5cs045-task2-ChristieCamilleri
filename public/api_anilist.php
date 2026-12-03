<?php
require_once __DIR__ . '/../includes/anilist.php';

header('Content-Type: application/json');

$title = trim($_GET['title'] ?? '');
if ($title === '') {
    echo json_encode(['error' => 'Enter a title first']);
    exit;
}

$info = getAnimeByTitle($title);
echo json_encode($info ?: ['error' => 'Anime not found']);
