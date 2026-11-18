<?php
// marketing_pages: landing pages for courses and live classes.

// Free live class that visitors can book without paying.
// Throws RuntimeException with a user-facing message if the table is not ready.
function ly_find_free_live_page(int $id): ?array {
    if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
    $query = mysqli_prepare(ly_db(), "SELECT title,session_starts_at FROM marketing_pages WHERE id=? AND page_type='live' AND booking_mode='free' LIMIT 1");
    if (!$query) throw new RuntimeException('Live booking setup is incomplete. Open and save this page once from Admin.');
    mysqli_stmt_bind_param($query, 'i', $id);
    if (!mysqli_stmt_execute($query)) throw new RuntimeException('Live class could not be checked.');
    $result = mysqli_stmt_get_result($query);
    return ($result ? mysqli_fetch_assoc($result) : null) ?: null;
}
