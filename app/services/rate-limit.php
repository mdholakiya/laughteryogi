<?php
// Counts repeated actions (failed logins, form sends) in the database, so a limit
// still holds when the visitor clears cookies. Emails/IPs are stored only as hashes.
// Example: $keys = ['ip:'.ly_client_ip() => 20, 'email:'.$email => 5];
//          if (ly_rate_limited('student_login', $keys, 900)) ...; ly_rate_hit('student_login', $keys);

function ly_rate_bootstrap(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    @mysqli_query(ly_db(), 'CREATE TABLE IF NOT EXISTS rate_limits(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,bucket VARCHAR(40) NOT NULL,subject CHAR(64) NOT NULL,created_at INT UNSIGNED NOT NULL,KEY bucket_subject (bucket,subject,created_at))');
}

function ly_client_ip(): string {
    return (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

function ly_rate_subject(string $key): string {
    return hash('sha256', strtolower(trim($key)));
}

// True if any key reached its limit within the last $window seconds. $keys = [key => max].
function ly_rate_limited(string $bucket, array $keys, int $window): bool {
    ly_rate_bootstrap();
    $query = mysqli_prepare(ly_db(), 'SELECT COUNT(*) FROM rate_limits WHERE bucket=? AND subject=? AND created_at>?');
    if (!$query) return false;
    $since = time() - $window;
    foreach ($keys as $key => $max) {
        $subject = ly_rate_subject((string) $key);
        mysqli_stmt_bind_param($query, 'ssi', $bucket, $subject, $since);
        mysqli_stmt_execute($query);
        $count = (int)(mysqli_fetch_row(mysqli_stmt_get_result($query))[0] ?? 0);
        if ($count >= (int) $max) return true;
    }
    return false;
}

// Records one attempt for every key (accepts the same [key => max] array).
function ly_rate_hit(string $bucket, array $keys): void {
    ly_rate_bootstrap();
    $db = ly_db();
    $insert = mysqli_prepare($db, 'INSERT INTO rate_limits(bucket,subject,created_at) VALUES(?,?,?)');
    if (!$insert) return;
    $now = time();
    foreach (array_keys($keys) as $key) {
        $subject = ly_rate_subject((string) $key);
        mysqli_stmt_bind_param($insert, 'ssi', $bucket, $subject, $now);
        mysqli_stmt_execute($insert);
    }
    if (random_int(1, 50) === 1) @mysqli_query($db, 'DELETE FROM rate_limits WHERE created_at<'.($now - 86400));
}

// Forgets the attempts of the given keys, e.g. the email after a successful login.
function ly_rate_clear(string $bucket, array $keys): void {
    ly_rate_bootstrap();
    $delete = mysqli_prepare(ly_db(), 'DELETE FROM rate_limits WHERE bucket=? AND subject=?');
    if (!$delete) return;
    foreach ($keys as $key) {
        $subject = ly_rate_subject((string) $key);
        mysqli_stmt_bind_param($delete, 'ss', $bucket, $subject);
        mysqli_stmt_execute($delete);
    }
}
