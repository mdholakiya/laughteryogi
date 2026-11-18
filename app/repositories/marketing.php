<?php
// marketing_pages: landing pages for courses ("course") and live classes ("live").
// Live pages are either paid or free (booking_mode); paid pages can have a timed offer price.

function ly_marketing_fetch_one(string $sql, string $types, ...$params): ?array {
    $query = mysqli_prepare(ly_db(), $sql);
    if (!$query) return null;
    mysqli_stmt_bind_param($query, $types, ...$params);
    if (!mysqli_stmt_execute($query)) return null;
    $result = mysqli_stmt_get_result($query);
    return ($result ? mysqli_fetch_assoc($result) : null) ?: null;
}

// Free live class that visitors can book without paying.
// Throws RuntimeException with a user-facing message if the table is not ready.
function ly_find_free_live_page(int $id): ?array {
    $query = mysqli_prepare(ly_db(), "SELECT title,session_starts_at FROM marketing_pages WHERE id=? AND page_type='live' AND booking_mode='free' LIMIT 1");
    if (!$query) throw new RuntimeException('Live booking setup is incomplete. Open and save this page once from Admin.');
    mysqli_stmt_bind_param($query, 'i', $id);
    if (!mysqli_stmt_execute($query)) throw new RuntimeException('Live class could not be checked.');
    $result = mysqli_stmt_get_result($query);
    return ($result ? mysqli_fetch_assoc($result) : null) ?: null;
}

function ly_find_marketing_page(int $id): ?array {
    return ly_marketing_fetch_one('SELECT * FROM marketing_pages WHERE id=? LIMIT 1', 'i', $id);
}

// Public landing page, with the connected course's title and thumbnail.
function ly_find_marketing_page_by_slug(string $slug): ?array {
    return ly_marketing_fetch_one('SELECT m.*,c.title course_title,c.thumbnail FROM marketing_pages m LEFT JOIN courses c ON c.id=m.course_id WHERE m.slug=? LIMIT 1', 's', $slug);
}

// For checkout: the page plus the connected course's title and price.
function ly_find_marketing_checkout(int $id): ?array {
    return ly_marketing_fetch_one('SELECT m.*,c.title course_title,c.price_inr FROM marketing_pages m LEFT JOIN courses c ON c.id=m.course_id WHERE m.id=? LIMIT 1', 'i', $id);
}

// A live page can be booked only with a future session time and a secure joining link.
function ly_live_page_ready(array $page): bool {
    $sessionAt = !empty($page['session_starts_at']) ? strtotime((string)$page['session_starts_at']) : false;
    $joinUrl = (string)($page['join_url'] ?? '');
    return $sessionAt !== false && $sessionAt > time() && filter_var($joinUrl, FILTER_VALIDATE_URL) && stripos($joinUrl, 'https://') === 0;
}

// Course pages newest first (with course title), or live pages newest first.
function ly_marketing_pages(string $type): array {
    $sql = $type === 'live'
        ? "SELECT * FROM marketing_pages WHERE page_type='live' ORDER BY id DESC"
        : "SELECT m.*,c.title course_title FROM marketing_pages m LEFT JOIN courses c ON c.id=m.course_id WHERE m.page_type='course' ORDER BY m.id DESC";
    $rows = [];
    $q = @mysqli_query(ly_db(), $sql);
    if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
    return $rows;
}

// Insert ($id = 0) or update a page. $p keys match the table columns.
function ly_save_marketing_page(array $p, int $id = 0): bool {
    $columns = 'slug=?,title=?,description=?,video_path=?,course_id=?,page_type=?,base_price=?,offer_price=?,offer_minutes=?,session_starts_at=?,join_url=?,booking_mode=?,benefits_heading=?,benefits_subheading=?,benefits_json=?';
    $sql = $id ? "UPDATE marketing_pages SET $columns WHERE id=?" : "INSERT INTO marketing_pages SET $columns";
    $query = mysqli_prepare(ly_db(), $sql);
    if (!$query) return false;
    $values = [$p['slug'], $p['title'], $p['description'], $p['video_path'], $p['course_id'], $p['page_type'], $p['base_price'], $p['offer_price'], $p['offer_minutes'], $p['session_starts_at'], $p['join_url'], $p['booking_mode'], $p['benefits_heading'], $p['benefits_subheading'], $p['benefits_json']];
    $types = 'ssssisddissssss';
    if ($id) { $values[] = $id; $types .= 'i'; }
    mysqli_stmt_bind_param($query, $types, ...$values);
    return mysqli_stmt_execute($query);
}

// Deletes the page, its payments and orders, and course access that only this page granted.
// Files are removed after the database commit. Returns false if nothing was removed.
function ly_delete_marketing_page(int $id, array $page): bool {
    $db = ly_db();
    $affected = [];
    $paid = mysqli_prepare($db, "SELECT DISTINCT user_id,course_id FROM payments WHERE marketing_page_id=? AND status='paid' AND user_id IS NOT NULL AND course_id IS NOT NULL");
    if ($paid) {
        mysqli_stmt_bind_param($paid, 'i', $id);
        mysqli_stmt_execute($paid);
        $result = mysqli_stmt_get_result($paid);
        while ($row = mysqli_fetch_assoc($result)) $affected[] = [(int)$row['user_id'], (int)$row['course_id']];
    }

    mysqli_begin_transaction($db);
    $ok = true;
    foreach (['DELETE FROM payments WHERE marketing_page_id=?', 'DELETE FROM razorpay_orders WHERE marketing_page_id=?'] as $sql) {
        $delete = $ok ? mysqli_prepare($db, $sql) : false;
        if ($delete) { mysqli_stmt_bind_param($delete, 'i', $id); $ok = mysqli_stmt_execute($delete); }
    }
    $deletePage = $ok ? mysqli_prepare($db, 'DELETE FROM marketing_pages WHERE id=?') : false;
    if ($deletePage) { mysqli_stmt_bind_param($deletePage, 'i', $id); $ok = mysqli_stmt_execute($deletePage) && mysqli_stmt_affected_rows($deletePage) === 1; }
    else $ok = false;

    if ($ok) foreach ($affected as [$userId, $courseId]) {
        if (ly_has_paid_for_course($userId, $courseId)) continue;
        if (!($ok = ly_revoke_course_access($userId, $courseId))) break;
    }
    if (!$ok) { mysqli_rollback($db); return false; }
    mysqli_commit($db);

    if (!empty($page['video_path'])) ly_delete_marketing_file($page['video_path']);
    $benefits = json_decode((string)($page['benefits_json'] ?? ''), true);
    if (is_array($benefits)) foreach ($benefits as $benefit) {
        if (!empty($benefit['image'])) ly_delete_marketing_file($benefit['image']);
    }
    return true;
}
