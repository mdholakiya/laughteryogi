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

// Programs page video. Uploaded from Admin > Program video offer; 'off' = removed by admin.
// If nothing was uploaded yet, an old manually added file in uploads/ is still used.
function ly_program_video(): string {
    $saved = (string)(ly_settings(['program_video'])['program_video'] ?? '');
    if ($saved === 'off') return '';
    if ($saved !== '' && is_file(LY_PUBLIC_DIR.'/'.$saved)) return $saved;
    foreach (['uploads/program uplod.mp4', 'uploads/program video.mp4', 'uploads/program-video.mp4', 'uploads/program_video.mp4'] as $video) {
        if (is_file(LY_PUBLIC_DIR.'/'.$video)) return $video;
    }
    return '';
}

function ly_save_settings(array $values): void {
    $query = mysqli_prepare(ly_db(), 'INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    foreach ($values as $key => $value) {
        mysqli_stmt_bind_param($query, 'ss', $key, $value);
        mysqli_stmt_execute($query);
    }
}

function ly_admin_dashboard_counts(): array {
    $count = function (string $sql): int {
        $q = @mysqli_query(ly_db(), $sql);
        if (!$q) return 0;
        return (int)(mysqli_fetch_assoc($q)['total'] ?? 0);
    };
    return [
        'courses' => $count("SELECT COUNT(*) total FROM courses"),
        'students' => $count("SELECT COUNT(*) total FROM users WHERE role='student'"),
        'payments' => $count("SELECT COUNT(*) total FROM payments WHERE status='paid'"),
        'leads' => $count("SELECT COUNT(*) total FROM contact_leads WHERE status='new'"),
    ];
}
