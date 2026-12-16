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

// ---- Admin: student management ----

function ly_admin_students(): array {
    $rows = [];
    ly_ensure_last_login_column();
    $q = @mysqli_query(ly_db(), "SELECT id,full_name,email,phone,created_at,first_login_at,last_login_at,(SELECT COUNT(*) FROM enrollments e WHERE e.user_id=users.id) AS courses FROM users WHERE role='student' ORDER BY id DESC");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
    return $rows;
}

function ly_find_student(int $id): ?array {
    return ly_users_fetch_one("SELECT * FROM users WHERE id=? AND role='student' LIMIT 1", 'i', $id);
}

// Empty $password keeps the current one.
function ly_admin_save_student(int $id, string $name, string $email, string $phone, string $password): bool {
    $db = ly_db();
    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $query = mysqli_prepare($db, "UPDATE users SET full_name=?,email=?,phone=?,password_hash=? WHERE id=? AND role='student'");
        mysqli_stmt_bind_param($query, 'ssssi', $name, $email, $phone, $hash, $id);
    } else {
        $query = mysqli_prepare($db, "UPDATE users SET full_name=?,email=?,phone=? WHERE id=? AND role='student'");
        mysqli_stmt_bind_param($query, 'sssi', $name, $email, $phone, $id);
    }
    return mysqli_stmt_execute($query);
}

// Removes the student with progress, access, payments, certificates and reviews (all or nothing).
function ly_delete_student(int $id): void {
    $db = ly_db();
    $student = mysqli_query($db, "SELECT id FROM users WHERE id=$id AND role='student' LIMIT 1");
    if (!$student || !mysqli_num_rows($student)) return;
    mysqli_begin_transaction($db);
    $ok = true;
    foreach (['course_completions', 'certificates', 'course_reviews'] as $table) {
        $exists = mysqli_query($db, "SHOW TABLES LIKE '$table'");
        if ($exists && mysqli_num_rows($exists)) $ok = $ok && (bool) mysqli_query($db, "DELETE FROM $table WHERE user_id=$id");
    }
    $ok = $ok && (bool) mysqli_query($db, "DELETE FROM lesson_progress WHERE user_id=$id");
    $ok = $ok && (bool) mysqli_query($db, "DELETE FROM enrollments WHERE user_id=$id");
    $ok = $ok && (bool) mysqli_query($db, "DELETE FROM payments WHERE user_id=$id");
    $ok = $ok && (bool) mysqli_query($db, "DELETE FROM users WHERE id=$id AND role='student'");
    $ok ? mysqli_commit($db) : mysqli_rollback($db);
}

function ly_find_admin_login(string $email): ?array {
    return ly_users_fetch_one('SELECT id,password_hash FROM admins WHERE email=? LIMIT 1', 's', $email);
}

// ---- Last login (column is added automatically on first use) ----

function ly_ensure_last_login_column(): void {
    static $done = false; if ($done) return; $done = true;
    $col = @mysqli_query(ly_db(), "SHOW COLUMNS FROM users LIKE 'last_login_at'");
    if ($col && !mysqli_num_rows($col)) @mysqli_query(ly_db(), 'ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL AFTER first_login_at');
}

function ly_mark_last_login(int $id): void {
    ly_ensure_last_login_column();
    @mysqli_query(ly_db(), 'UPDATE users SET last_login_at=NOW() WHERE id='.(int)$id);
}

// ---- Admin: one student's full picture ----

function ly_admin_student_courses(int $id): array {
    $rows = [];
    $sql = 'SELECT c.id, c.title, e.enrolled_at,
              (SELECT COUNT(*) FROM lessons l WHERE l.course_id=c.id) AS total_lessons,
              (SELECT COUNT(*) FROM lesson_progress p JOIN lessons l ON l.id=p.lesson_id WHERE p.user_id=e.user_id AND l.course_id=c.id AND p.completed_at IS NOT NULL) AS done_lessons,
              (SELECT MAX(cc.completed_at) FROM course_completions cc WHERE cc.user_id=e.user_id AND cc.course_id=c.id) AS completed_at
            FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id='.(int)$id.' ORDER BY e.enrolled_at DESC';
    $q = @mysqli_query(ly_db(), $sql);
    if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
    return $rows;
}

function ly_admin_student_payments(int $id): array {
    $rows = [];
    $sql = "SELECT p.id, p.purchase_type, p.amount, p.currency, p.status, p.gateway_payment_id, p.created_at,
              COALESCE(m.title, c.title, p.snapshot_title, 'Program') AS title
            FROM payments p LEFT JOIN courses c ON c.id=p.course_id LEFT JOIN marketing_pages m ON m.id=p.marketing_page_id
            WHERE p.user_id=".(int)$id.' ORDER BY p.created_at DESC';
    $q = @mysqli_query(ly_db(), $sql);
    if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
    return $rows;
}

// Forms the student filled with the same email (free class, camp, contact, newsletter).
function ly_admin_student_leads(string $email): array {
    $rows = [];
    $query = @mysqli_prepare(ly_db(), 'SELECT id, subject, message, status, created_at FROM contact_leads WHERE LOWER(email)=LOWER(?) ORDER BY created_at DESC');
    if (!$query) return $rows;
    mysqli_stmt_bind_param($query, 's', $email);
    mysqli_stmt_execute($query);
    $result = mysqli_stmt_get_result($query);
    if ($result) while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
    return $rows;
}

// One row per student for the CSV export.
function ly_admin_students_export(): array {
    ly_ensure_last_login_column();
    $rows = [];
    $sql = "SELECT u.id, u.full_name, u.email, u.phone, u.created_at, u.first_login_at, u.last_login_at,
              (SELECT GROUP_CONCAT(c.title ORDER BY e.enrolled_at SEPARATOR '; ') FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=u.id) AS courses,
              (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.user_id=u.id AND p.status='paid') AS total_paid
            FROM users u WHERE u.role='student' ORDER BY u.id DESC";
    $q = @mysqli_query(ly_db(), $sql);
    if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
    return $rows;
}

// Student profile "My purchases": the student's successful payments, newest first.
function ly_student_purchases(int $userId): array {
    $rows = [];
    $st = mysqli_prepare(ly_db(), "SELECT p.purchase_type, p.amount, p.gateway_payment_id, p.created_at,
              COALESCE(NULLIF(TRIM(p.snapshot_title),''), m.title, c.title, 'Laughter Yogi program') AS title
            FROM payments p LEFT JOIN courses c ON c.id=p.course_id LEFT JOIN marketing_pages m ON m.id=p.marketing_page_id
            WHERE p.user_id=? AND p.status='paid' ORDER BY p.created_at DESC, p.id DESC");
    if (!$st) return $rows;
    mysqli_stmt_bind_param($st, 'i', $userId);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($res && ($row = mysqli_fetch_assoc($res))) $rows[] = $row;
    return $rows;
}
