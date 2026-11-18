<?php
// Reads key/value rows from the site_settings table.

function ly_settings(array $keys): array {
    $settings = [];
    if (!$keys) return $settings;
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $query = @mysqli_prepare(ly_db(), "SELECT setting_key,setting_value FROM site_settings WHERE setting_key IN ($placeholders)");
    if (!$query) return $settings;
    mysqli_stmt_bind_param($query, str_repeat('s', count($keys)), ...$keys);
    if (!mysqli_stmt_execute($query)) return $settings;
    $result = mysqli_stmt_get_result($query);
    while ($row = mysqli_fetch_assoc($result)) $settings[$row['setting_key']] = $row['setting_value'];
    return $settings;
}

// Homepage "next program" banner, shown when enabled and not older than 6 hours.
function ly_next_program(): ?array {
    $settings = ly_settings(['event_starts_at', 'event_title', 'event_details', 'event_enabled']);
    $starts = strtotime((string)($settings['event_starts_at'] ?? ''));
    $enabled = ($settings['event_enabled'] ?? '0') === '1' && $starts !== false && $starts > time() - 21600;
    if (!$enabled) return null;
    return [
        'date' => date('d', $starts),
        'month' => date('F · D', $starts),
        'title' => (string)($settings['event_title'] ?? ''),
        'details' => (string)($settings['event_details'] ?? ''),
    ];
}
