<?php
// Home page video reels: admin uploads a vertical video (or pastes a YouTube link) and chooses
// which ones show in the "Student stories" slider on the home page, and in what order.

const LY_REEL_TITLE_MAX = 120;

function ly_ensure_reels_table(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    @mysqli_query(ly_db(), "CREATE TABLE IF NOT EXISTS home_reels(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(160) NOT NULL DEFAULT '',video_file VARCHAR(120) NOT NULL DEFAULT '',youtube_id VARCHAR(20) NOT NULL DEFAULT '',cover_image VARCHAR(120) NOT NULL DEFAULT '',is_shown TINYINT(1) NOT NULL DEFAULT 1,position INT NOT NULL DEFAULT 0,created_at DATETIME NOT NULL,KEY shown_position(is_shown,position))");
}

// YouTube video id from a link (watch, youtu.be, shorts, embed, live) or a bare 11-character id; '' if not valid.
function ly_youtube_id(string $link): string {
    $link = trim($link);
    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $link)) return $link;
    if (!preg_match('~^https?://~i', $link)) $link = 'https://'.$link;
    $parts = parse_url($link);
    $host = strtolower((string)($parts['host'] ?? ''));
    $host = preg_replace('/^(www\.|m\.)/', '', $host);
    $path = (string)($parts['path'] ?? '');
    $id = '';
    if ($host === 'youtu.be') $id = explode('/', trim($path, '/'))[0] ?? '';
    elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'music.youtube.com'], true)) {
        if (preg_match('~^/(shorts|embed|live|v)/([^/?#]+)~', $path, $m)) $id = $m[2];
        elseif ($path === '/watch') { parse_str((string)($parts['query'] ?? ''), $query); $id = (string)($query['v'] ?? ''); }
    }
    return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : '';
}

function ly_add_reel(string $title, string $videoFile, string $youtubeId, string $cover): bool {
    ly_ensure_reels_table();
    $db = ly_db();
    $next = (int)(mysqli_fetch_row(mysqli_query($db, 'SELECT COALESCE(MAX(position),0)+1 FROM home_reels'))[0] ?? 1);
    $now = date('Y-m-d H:i:s');
    $q = mysqli_prepare($db, 'INSERT INTO home_reels(title,video_file,youtube_id,cover_image,is_shown,position,created_at) VALUES(?,?,?,?,1,?,?)');
    mysqli_stmt_bind_param($q, 'ssssis', $title, $videoFile, $youtubeId, $cover, $next, $now);
    return mysqli_stmt_execute($q);
}

function ly_find_reel(int $id): ?array {
    ly_ensure_reels_table();
    $q = mysqli_prepare(ly_db(), 'SELECT * FROM home_reels WHERE id=? LIMIT 1');
    mysqli_stmt_bind_param($q, 'i', $id);
    mysqli_stmt_execute($q);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($q)) ?: null;
}

// All reels for admin, in home page order.
function ly_admin_reels(): array {
    ly_ensure_reels_table();
    $q = mysqli_query(ly_db(), 'SELECT * FROM home_reels ORDER BY position, id');
    return $q ? mysqli_fetch_all($q, MYSQLI_ASSOC) : [];
}

// Reels shown on the home page, in admin's order.
function ly_home_reels(int $limit = 20): array {
    ly_ensure_reels_table();
    $q = mysqli_query(ly_db(), 'SELECT id,title,video_file,youtube_id,cover_image FROM home_reels WHERE is_shown=1 ORDER BY position, id LIMIT '.max(1, $limit));
    return $q ? mysqli_fetch_all($q, MYSQLI_ASSOC) : [];
}

function ly_set_reel_shown(int $id, bool $shown): bool {
    ly_ensure_reels_table();
    $value = $shown ? 1 : 0;
    $q = mysqli_prepare(ly_db(), 'UPDATE home_reels SET is_shown=? WHERE id=?');
    mysqli_stmt_bind_param($q, 'ii', $value, $id);
    return mysqli_stmt_execute($q) && mysqli_stmt_affected_rows($q) >= 0;
}

// Moves a reel one place up (-1) or down (+1) by swapping with its neighbour.
function ly_move_reel(int $id, int $direction): bool {
    $reels = ly_admin_reels();
    $ids = array_map(fn($r) => (int)$r['id'], $reels);
    $index = array_search($id, $ids, true);
    if ($index === false) return false;
    $swap = $index + ($direction < 0 ? -1 : 1);
    if (!isset($ids[$swap])) return true; // already first / last
    [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
    $db = ly_db();
    $q = mysqli_prepare($db, 'UPDATE home_reels SET position=? WHERE id=?');
    foreach ($ids as $position => $reelId) {
        $pos = $position + 1;
        mysqli_stmt_bind_param($q, 'ii', $pos, $reelId);
        if (!mysqli_stmt_execute($q)) return false;
    }
    return true;
}

// Deletes the reel and its uploaded files.
function ly_delete_reel(int $id): bool {
    $reel = ly_find_reel($id);
    if (!$reel) return false;
    $q = mysqli_prepare(ly_db(), 'DELETE FROM home_reels WHERE id=?');
    mysqli_stmt_bind_param($q, 'i', $id);
    if (!mysqli_stmt_execute($q)) return false;
    if ($reel['video_file'] !== '') ly_delete_upload('reels', $reel['video_file']);
    if ($reel['cover_image'] !== '') ly_delete_upload('reel-covers', $reel['cover_image']);
    return true;
}
