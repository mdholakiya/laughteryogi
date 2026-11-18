<?php
// users table: student accounts.

function ly_users_fetch_one(string $sql, string $types, ...$params): ?array {
    $query = mysqli_prepare(ly_db(), $sql);
    if (!$query) return null;
    mysqli_stmt_bind_param($query, $types, ...$params);
    if (!mysqli_stmt_execute($query)) return null;
    return mysqli_fetch_assoc(mysqli_stmt_get_result($query)) ?: null;
}

function ly_find_student_login(string $email): ?array {
    return ly_users_fetch_one("SELECT id,full_name,email,password_hash,first_login_at FROM users WHERE email=? AND role='student' LIMIT 1", 's', $email);
}

function ly_find_student_profile(int $id): ?array {
    return ly_users_fetch_one("SELECT full_name,email,phone FROM users WHERE id=? AND role='student' LIMIT 1", 'i', $id);
}

function ly_student_exists(int $id, string $email): bool {
    return ly_users_fetch_one("SELECT id FROM users WHERE id=? AND email=? AND role='student' LIMIT 1", 'is', $id, $email) !== null;
}

function ly_student_email_registered(string $email): bool {
    return ly_users_fetch_one("SELECT id FROM users WHERE email=? AND role='student' LIMIT 1", 's', $email) !== null;
}

// Any role; used to block duplicate accounts.
function ly_email_taken(string $email, int $exceptUserId = 0): bool {
    return ly_users_fetch_one("SELECT id FROM users WHERE email=? AND id<>? LIMIT 1", 'si', $email, $exceptUserId) !== null;
}

function ly_student_password_hash(int $id): ?string {
    $row = ly_users_fetch_one("SELECT password_hash FROM users WHERE id=? AND role='student' LIMIT 1", 'i', $id);
    return $row ? (string) $row['password_hash'] : null;
}

// Returns the new user id, or 0 on failure.
function ly_create_student(string $name, string $email, string $phone, string $password): int {
    $db = ly_db();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $role = 'student';
    $query = mysqli_prepare($db, 'INSERT INTO users(role,full_name,email,phone,password_hash) VALUES(?,?,?,?,?)');
    mysqli_stmt_bind_param($query, 'sssss', $role, $name, $email, $phone, $hash);
    return mysqli_stmt_execute($query) ? (int) mysqli_insert_id($db) : 0;
}

function ly_update_student_profile(int $id, string $name, string $email, string $phone): bool {
    $query = mysqli_prepare(ly_db(), "UPDATE users SET full_name=?,email=?,phone=? WHERE id=? AND role='student'");
    mysqli_stmt_bind_param($query, 'sssi', $name, $email, $phone, $id);
    return mysqli_stmt_execute($query);
}

function ly_set_student_password(int $id, string $password): bool {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $query = mysqli_prepare(ly_db(), "UPDATE users SET password_hash=? WHERE id=? AND role='student'");
    mysqli_stmt_bind_param($query, 'si', $hash, $id);
    return mysqli_stmt_execute($query);
}

function ly_set_student_password_by_email(string $email, string $password): bool {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $query = mysqli_prepare(ly_db(), "UPDATE users SET password_hash=? WHERE email=? AND role='student'");
    mysqli_stmt_bind_param($query, 'ss', $hash, $email);
    mysqli_stmt_execute($query);
    return mysqli_stmt_affected_rows($query) >= 0;
}

function ly_mark_first_login(int $id): void {
    @mysqli_query(ly_db(), 'UPDATE users SET first_login_at=COALESCE(first_login_at,NOW()) WHERE id='.$id);
}
