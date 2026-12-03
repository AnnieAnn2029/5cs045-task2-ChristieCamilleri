<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/twig.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: anime.php');
    exit;
}

$errors = [];
$data = ['mal_id' => '', 'title' => '', 'cover_image' => '', 'genre' => '', 'release_year' => '', 'total_episodes' => '', 'status' => 'Ongoing', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $data['mal_id'] = filter_input(INPUT_POST, 'mal_id', FILTER_VALIDATE_INT) ?: null;
    $data['title'] = trim($_POST['title'] ?? '');
    $data['cover_image'] = trim($_POST['cover_image'] ?? '') ?: null;
    $data['genre'] = trim($_POST['genre'] ?? '');
    $data['release_year'] = filter_input(INPUT_POST, 'release_year', FILTER_VALIDATE_INT) ?: null;
    $data['total_episodes'] = filter_input(INPUT_POST, 'total_episodes', FILTER_VALIDATE_INT) ?: null;
    $data['status'] = $_POST['status'] ?? 'Ongoing';
    $data['description'] = trim($_POST['description'] ?? '');

    if ($data['title'] === '') {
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
                $data['cover_image'] = 'uploads/' . $filename;
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO anime (mal_id, title, description, genre, release_year, total_episodes, status, cover_image)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['mal_id'],
            $data['title'],
            $data['description'],
            $data['genre'],
            $data['release_year'],
            $data['total_episodes'],
            $data['status'],
            $data['cover_image'],
        ]);

        header('Location: anime.php');
        exit;
    }
}

echo $twig->render('anime_form.html.twig', [
    'mode' => 'Add',
    'errors' => $errors,
    'anime' => $data,
]);
