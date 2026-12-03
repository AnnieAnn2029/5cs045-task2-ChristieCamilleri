<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/twig.php';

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

$userId = $_SESSION['user_id'] ?? null;
$watchSaved = false;

if ($userId && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_watch') {
    verifyCsrfToken();

    $status = $_POST['watch_status'] ?? 'Watching';
    $allowedStatuses = ['Watching', 'Completed', 'Plan to Watch', 'Dropped'];
    if (!in_array($status, $allowedStatuses, true)) {
        $status = 'Watching';
    }

    $ep = max(0, (int) ($_POST['current_episode'] ?? 0));
    if (!empty($anime['total_episodes']) && $ep > (int) $anime['total_episodes']) {
        $ep = (int) $anime['total_episodes'];
    }
    if ($status === 'Completed' && !empty($anime['total_episodes'])) {
        $ep = (int) $anime['total_episodes'];
    }

    $ratingInput = $_POST['rating'] ?? '';
    $rating = ($ratingInput !== '' && is_numeric($ratingInput))
        ? max(1, min(10, (int) $ratingInput))
        : null;

    $check = $pdo->prepare('SELECT id FROM watchlist WHERE user_id = ? AND anime_id = ?');
    $check->execute([$userId, $id]);
    $existing = $check->fetch();

    if ($existing) {
        $upd = $pdo->prepare(
            'UPDATE watchlist SET watch_status = ?, current_episode = ?, rating = ? WHERE id = ?'
        );
        $upd->execute([$status, $ep, $rating, $existing['id']]);
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO watchlist (user_id, anime_id, watch_status, current_episode, rating)
             VALUES (?, ?, ?, ?, ?)'
        );
        $ins->execute([$userId, $id, $status, $ep, $rating]);
    }

    $watchSaved = true;
}

$watchEntry = null;
if ($userId) {
    $wStmt = $pdo->prepare('SELECT watch_status, current_episode, rating FROM watchlist WHERE user_id = ? AND anime_id = ?');
    $wStmt->execute([$userId, $id]);
    $watchEntry = $wStmt->fetch() ?: null;
}

echo $twig->render('anime_detail.html.twig', [
    'anime' => $anime,
    'imageUrl' => $anime['cover_image'] ?? '',
    'watchEntry' => $watchEntry,
    'watchSaved' => $watchSaved,
]);
