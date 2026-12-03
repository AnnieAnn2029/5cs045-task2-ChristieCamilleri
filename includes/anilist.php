<?php
function fetchAnimeDetails(string $input): ?array {
    $input = trim($input);
    if ($input === '') return null;

    if (preg_match('#myanimelist\.net/anime/(\d+)#i', $input, $m)) {
        $varDef = '$idMal: Int';
        $arg = 'idMal: $idMal, type: ANIME';
        $variables = ['idMal' => (int) $m[1]];
    } elseif (preg_match('#anilist\.co/anime/(\d+)#i', $input, $m)) {
        $varDef = '$id: Int';
        $arg = 'id: $id, type: ANIME';
        $variables = ['id' => (int) $m[1]];
    } else {
        $varDef = '$search: String';
        $arg = 'search: $search, type: ANIME';
        $variables = ['search' => $input];
    }

    $query = "query ($varDef) {
      Media($arg) {
        idMal
        title { english romaji }
        description(asHtml: false)
        genres
        seasonYear
        episodes
        status
        coverImage { large }
      }
    }";

    $payload = json_encode(['query' => $query, 'variables' => $variables]);

    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\nUser-Agent: Mozilla/5.0\r\n",
            'content' => $payload,
            'timeout' => 10,
            'ignore_errors' => true,
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ],
    ]);

    $response = @file_get_contents('https://anilist.co', false, $ctx);
    if (!$response) return null;

    $data = json_decode($response, true);
    $media = $data['data']['Media'] ?? null;
    if (!$media) return null;

    $statusMap = [
        'RELEASING' => 'Ongoing',
        'FINISHED' => 'Completed',
        'NOT_YET_RELEASED' => 'Upcoming',
    ];

    return [
        'mal_id' => $media['idMal'] ?? null,
        'title' => $media['title']['english'] ?: ($media['title']['romaji'] ?? ''),
        'description' => trim(strip_tags($media['description'] ?? '')),
        'genre' => isset($media['genres']) ? implode(', ', array_slice($media['genres'], 0, 3)) : '',
        'release_year' => $media['seasonYear'] ?? null,
        'total_episodes' => $media['episodes'] ?? null,
        'status' => $statusMap[$media['status'] ?? ''] ?? 'Ongoing',
        'cover_image' => $media['coverImage']['large'] ?? null,
    ];
}
