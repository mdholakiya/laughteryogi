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
