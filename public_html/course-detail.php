<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';

$id = (int)($_GET['id'] ?? 0);
$course = ly_find_course_page($id);
if (!$course) {
    http_response_code(404);
    ly_render('public/course-not-found', ['pageTitle' => 'Course not found']);
    exit;
}

$pageDescription = trim(strip_tags((string)($course['about_text'] ?: $course['description'])));
if ($pageDescription === '') $pageDescription = 'Explore '.(string)$course['title'].' from Laughter Yogi and get secure access to guided online lessons.';

// One item per line; a leading "*", "-" or "•" typed in admin is dropped.
$lines = function (string $text): array {
    $items = array_map(fn($line) => trim(preg_replace('/^\s*[\*\-•]+\s*/u', '', $line)), preg_split('/\R/', $text));
    return array_values(array_filter($items, 'strlen'));
};
ly_session_start();
$studentId = ly_student_id();

$includeImages = json_decode((string)($course['includes_images'] ?? ''), true);
if (!is_array($includeImages)) $includeImages = [];

// Curriculum is stored as lines of "Section | Lesson title | Type".
$groups = [];
foreach (preg_split('/\R/', (string)($course['curriculum'] ?? '')) as $line) {
    $parts = array_map('trim', explode('|', $line));
    if (empty($parts[0]) || empty($parts[1])) continue;
    $groups[$parts[0]][] = [$parts[1], $parts[2] ?? 'Lesson'];
}

$preview = str_replace('\\', '/', trim((string)($course['video_url'] ?? '')));
if ($preview && strpos($preview, 'uploads/') !== 0) $preview = 'uploads/'.$preview;

ly_render('public/course-detail', [
    'pageTitle' => $course['title'],
    'pageCss' => 'course-detail',
    'pageDescription' => substr($pageDescription, 0, 155),
    'id' => $id,
    'course' => $course,
    'price' => (float)($course['price_inr'] ?? $course['price'] ?? 0),
    'offer' => (float)($course['preview_offer_price'] ?? 0),
    'original' => (float)($course['original_price'] ?? 0),
    'faqs' => ly_faq_items((string)($course['faq'] ?? '')),
    'points' => $lines((string)($course['practice_points'] ?? '')),
    'includes' => $lines((string)($course['includes_text'] ?? '')),
    'includeImages' => $includeImages,
    'groups' => $groups,
    'lessons' => ly_course_lesson_titles($id),
    'owned' => $studentId && ly_is_enrolled($studentId, $id),
    'preview' => $preview,
    'thumb' => 'course-image?file='.urlencode((string)($course['thumbnail'] ?? '')),
    // "You may also like": other published courses.
    'related' => array_slice(array_values(array_filter(ly_published_courses(), fn($c) => (int)$c['id'] !== $id)), 0, 8),
]);
