<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/twig.php';
require_once __DIR__ . '/../includes/search_helper.php';

$title = trim($_GET['title'] ?? '');
$genre = trim($_GET['genre'] ?? '');
$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT) ?: null;
$status = trim($_GET['status'] ?? '');

$animeList = searchAnime($pdo, $title, $genre, $year, $status);

echo $twig->render('anime_list.html.twig', [
    'animeList' => $animeList,
    'filters' => [
        'title' => $title,
        'genre' => $genre,
        'year' => $year,
        'status' => $status,
    ],
]);
