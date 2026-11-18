<?php
$courseId = (int)($_GET['id'] ?? 0);
if ($courseId < 1) {
    header('Location: ../course');
    exit;
}
header('Location: ../payment?course_id='.$courseId);
exit;
