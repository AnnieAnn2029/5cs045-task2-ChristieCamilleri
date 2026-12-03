<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/twig.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: anime.php');
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: anime.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM anime WHERE id = ?');
$stmt->execute([$id]);
$anime = $stmt->fetch();

if (!$anime) {
    header('Location: anime.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $anime['mal_id'] = filter_input(INPUT_POST, 'mal_id', FILTER_VALIDATE_INT) ?: null;
    $anime['title'] = trim($_POST['title'] ?? '');
    $anime['cover_image'] = trim($_POST['cover_image'] ?? '') ?: null;
    $anime['genre'] = trim($_POST['genre'] ?? '');
    $anime['release_year'] = filter_input(INPUT_POST, 'release_year', FILTER_VALIDATE_INT) ?: null;
    $anime['total_episodes'] = filter_input(INPUT_POST, 'total_episodes', FILTER_VALIDATE_INT) ?: null;
    $anime['status'] = $_POST['status'] ?? 'Ongoing';
    $anime['description'] = trim($_POST['description'] ?? '');

    if ($anime['title'] === '') {
        $errors[] = 'Title is required.';
    }

    if (!empty($_FILES['cover_file']['name'])) {
        if ($_FILES['cover_file']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Cover image must be under 2MB.';
        } else {
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = mime_content_type($_FILES['cover_file']['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Cover image must be JPG, PNG, or WEBP.';
            } else {
                $uploadDir = __DIR__ . '/uploads';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $filename = uniqid('cover_', true) . '.' . $allowed[$mime];
                move_uploaded_file($_FILES['cover_file']['tmp_name'], $uploadDir . '/' . $filename);
                $anime['cover_image'] = 'uploads/' . $filename;
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE anime
             SET mal_id = ?, title = ?, description = ?, genre = ?, release_year = ?, total_episodes = ?, status = ?, cover_image = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $anime['mal_id'],
            $anime['title'],
            $anime['description'],
            $anime['genre'],
            $anime['release_year'],
            $anime['total_episodes'],
            $anime['status'],
            $anime['cover_image'],
            $id,
        ]);

        header('Location: anime_view.php?id=' . $id);
        exit;
    }
}

echo $twig->render('anime_form.html.twig', [
    'mode' => 'Edit',
    'errors' => $errors,
    'anime' => $anime,
]);
