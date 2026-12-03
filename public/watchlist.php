<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/twig.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $watchId = filter_input(INPUT_POST, 'watch_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';

    if ($watchId && $action === 'increment') {
        $pdo->prepare(
            'UPDATE watchlist w
             JOIN anime a ON w.anime_id = a.id
             SET w.current_episode = LEAST(w.current_episode + 1, COALESCE(a.total_episodes, 9999)),
                 w.watch_status = IF(a.total_episodes IS NOT NULL AND w.current_episode + 1 >= a.total_episodes, "Completed", w.watch_status)
             WHERE w.id = ? AND w.user_id = ?'
        )->execute([$watchId, $userId]);
    } elseif ($watchId && $action === 'remove') {
        $pdo->prepare('DELETE FROM watchlist WHERE id = ? AND user_id = ?')->execute([$watchId, $userId]);
    }

    header('Location: watchlist.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT w.id AS watch_id, w.watch_status, w.current_episode, w.rating, w.added_at,
            a.id AS anime_id, a.title, a.cover_image, a.total_episodes, a.genre
     FROM watchlist w
     JOIN anime a ON w.anime_id = a.id
     WHERE w.user_id = ?
     ORDER BY w.added_at DESC'
);
$stmt->execute([$userId]);
$watchlist = $stmt->fetchAll();

echo $twig->render('watchlist.html.twig', [
    'watchlist' => $watchlist,
]);
