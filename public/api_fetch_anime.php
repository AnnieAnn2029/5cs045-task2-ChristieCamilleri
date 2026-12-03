<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$input = trim($_GET['q'] ?? '');
if ($input === '') {
    echo json_encode(['error' => 'Paste a MyAnimeList/AniList URL or enter a title first.']);
    exit;
}

$searchTerm = $input;
if (preg_match('~(?:anilist\.co|myanimelist\.net)/anime/\d+/([^/?#]+)~i', $input, $m)) {
    $searchTerm = str_replace(['-', '_'], ' ', urldecode($m[1]));
}

$query = 'query ($search: String) {
  Page(page: 1, perPage: 1) {
    media(search: $search, type: ANIME) {
      idMal
      title { english romaji }
      description(asHtml: false)
      genres
      seasonYear
      episodes
      status
      coverImage { large }
    }
  }
}';

$payload = json_encode([
    'query' => $query,
    'variables' => ['search' => $searchTerm],
]);

$ch = curl_init('https://anilist.co');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json',
        'Content-Length: ' . strlen($payload),
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
    ],
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
]);

$res = curl_exec($ch);
curl_close($ch);

if (!$res) {
    echo json_encode(['error' => 'Could not connect to API.']);
    exit;
}

$data = json_decode($res, true);
$media = $data['data']['Page']['media'][0] ?? null;

if (!$media) {
    echo json_encode(['error' => 'Anime not found.']);
    exit;
}

$statusMap = [
    'RELEASING' => 'Ongoing',
    'FINISHED' => 'Completed',
    'NOT_YET_RELEASED' => 'Upcoming',
];

$englishTitle = $media['title']['english'] ?? '';
$romajiTitle = $media['title']['romaji'] ?? '';
$statusKey = $media['status'] ?? '';

echo json_encode([
    'mal_id' => $media['idMal'] ?? null,
    'title' => $englishTitle !== '' ? $englishTitle : $romajiTitle,
    'description' => trim(strip_tags($media['description'] ?? '')),
    'genre' => isset($media['genres']) ? implode(', ', array_slice($media['genres'], 0, 3)) : '',
    'release_year' => $media['seasonYear'] ?? null,
    'total_episodes' => $media['episodes'] ?? null,
    'status' => $statusMap[$statusKey] ?? 'Ongoing',
    'cover_image' => $media['coverImage']['large'] ?? null,
]);
