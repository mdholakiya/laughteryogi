<?php
// contact_leads: every public form (contact, newsletter, free camp, free live class) lands here.

// Returns the new lead id, or 0 if it could not be saved.
function ly_save_lead(string $name, string $email, string $phone, string $subject, string $message): int {
    $db = ly_db();
    $query = mysqli_prepare($db, 'INSERT INTO contact_leads(name,email,phone,subject,message) VALUES(?,?,?,?,?)');
    if (!$query) return 0;
    mysqli_stmt_bind_param($query, 'sssss', $name, $email, $phone, $subject, $message);
    if (!mysqli_stmt_execute($query)) return 0;
    return (int) mysqli_insert_id($db);
}

// ---- Admin ----

function ly_find_lead(int $id): ?array {
    $query = mysqli_prepare(ly_db(), 'SELECT * FROM contact_leads WHERE id=? LIMIT 1');
    mysqli_stmt_bind_param($query, 'i', $id);
    mysqli_stmt_execute($query);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($query)) ?: null;
}

function ly_update_lead(int $id, string $name, string $email, string $phone, string $subject, string $message): bool {
    $query = mysqli_prepare(ly_db(), 'UPDATE contact_leads SET name=?,email=?,phone=?,subject=?,message=? WHERE id=?');
    mysqli_stmt_bind_param($query, 'sssssi', $name, $email, $phone, $subject, $message, $id);
    return mysqli_stmt_execute($query);
}

function ly_delete_lead(int $id): void {
    $query = mysqli_prepare(ly_db(), 'DELETE FROM contact_leads WHERE id=?');
    mysqli_stmt_bind_param($query, 'i', $id);
    mysqli_stmt_execute($query);
}

// Leads newest first, optionally only the given ids, sorted into the admin groups by subject.
function ly_grouped_leads(string $columns = '*', array $onlyIds = []): array {
    $groups = [
        'live' => ['title' => 'Live Class Leads', 'rows' => []],
        'event' => ['title' => 'Next Calendar Event Leads', 'rows' => []],
        'free' => ['title' => 'Sunday Free Camp Leads', 'rows' => []],
        'contact' => ['title' => 'Website Contact Enquiries', 'rows' => []],
        'newsletter' => ['title' => 'Newsletter Subscribers', 'rows' => []],
    ];
    $where = $onlyIds ? 'id IN ('.implode(',', array_map('intval', $onlyIds)).')' : '1=1';
    $q = @mysqli_query(ly_db(), "SELECT $columns FROM contact_leads WHERE $where ORDER BY id DESC");
    if ($q) while ($row = mysqli_fetch_assoc($q)) {
        $subject = strtolower((string)($row['subject'] ?? ''));
        $isLive = strpos($subject, 'live class') !== false;
        $isSunday = strpos($subject, 'sunday free camp') !== false;
        $isEvent = !$isSunday && strpos($subject, 'event registration') !== false; // booked from the "Next calendar event" card
        $key = strpos($subject, 'newsletter') !== false ? 'newsletter' : ($isLive ? 'live' : ($isEvent ? 'event' : ($isSunday ? 'free' : 'contact')));
        $groups[$key]['rows'][] = $row;
    }
    return $groups;
}
