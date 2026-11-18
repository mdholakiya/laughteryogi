<?php
// Course queries used by the public pages.

const LY_PUBLIC_COURSE_STATUSES = "('Active','active','published')";

function ly_published_courses(): array {
    $courses = [];
    $q = @mysqli_query(ly_db(), "SELECT * FROM courses WHERE status IN ".LY_PUBLIC_COURSE_STATUSES." ORDER BY id DESC");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $courses[] = $row;
    return $courses;
}

function ly_published_course_ids(): array {
    $ids = [];
    $q = @mysqli_query(ly_db(), "SELECT id FROM courses WHERE status IN ".LY_PUBLIC_COURSE_STATUSES." ORDER BY id DESC");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $ids[] = (int) $row['id'];
    return $ids;
}
