<?php
// Home page joy features: laughs counter and mood check.
// Tables come from database/migrations/2026-11-18-joy-features.sql; if they are missing, everything returns 0 quietly.

const LY_LAUGH_KINDS = ['hold', 'streak'];

function ly_record_laugh(string $kind): bool {
    if (!in_array($kind, LY_LAUGH_KINDS, true)) return false;
    $query = @mysqli_prepare(ly_db(), 'INSERT INTO laugh_events(kind) VALUES(?)');
    if (!$query) return false;
    mysqli_stmt_bind_param($query, 's', $kind);
    return mysqli_stmt_execute($query);
}

// Real laughs in the last 7 days, plus the Sunday class attendance entered in Admin > Homepage settings.
function ly_laughs_this_week(): int {
    $q = @mysqli_query(ly_db(), 'SELECT COUNT(*) total FROM laugh_events WHERE created_at >= NOW() - INTERVAL 7 DAY');
    $online = $q ? (int)(mysqli_fetch_assoc($q)['total'] ?? 0) : 0;
    $attendance = (int)(ly_settings(['sunday_attendance'])['sunday_attendance'] ?? 0);
    return $online + max(0, $attendance);
}

function ly_record_mood(int $before, int $after): bool {
    if ($before < 1 || $before > 5 || $after < 1 || $after > 5) return false;
    $query = @mysqli_prepare(ly_db(), 'INSERT INTO mood_checks(mood_before,mood_after) VALUES(?,?)');
    if (!$query) return false;
    mysqli_stmt_bind_param($query, 'ii', $before, $after);
    return mysqli_stmt_execute($query);
}

// Average mood lift, only once there are enough answers to be meaningful.
function ly_mood_average(int $minimumAnswers = 20): ?array {
    $q = @mysqli_query(ly_db(), 'SELECT COUNT(*) answers, AVG(mood_after - mood_before) lift FROM mood_checks');
    $row = $q ? mysqli_fetch_assoc($q) : null;
    if (!$row || (int)$row['answers'] < $minimumAnswers) return null;
    return ['answers' => (int)$row['answers'], 'lift' => round((float)$row['lift'], 1)];
}
