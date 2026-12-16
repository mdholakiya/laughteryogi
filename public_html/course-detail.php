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

// SEO: course details Google can show in search (Course, breadcrumb and FAQ schema).
$courseUrl = 'https://laughteryogi.in/course-detail?id='.$id;
$coursePrice = (float)($course['price_inr'] ?? $course['price'] ?? 0);
$courseImage = !empty($course['thumbnail']) ? 'https://laughteryogi.in/course-image?file='.rawurlencode((string)$course['thumbnail']) : 'https://laughteryogi.in/images/Logo.png';
$faqItems = ly_faq_items((string)($course['faq'] ?? ''));
$reviews = ly_course_reviews($id);
$rating = ly_course_rating($id);
$seoExtra = [
    ['@type' => 'Course', '@id' => $courseUrl.'#course', 'name' => (string)$course['title'], 'description' => mb_substr($pageDescription, 0, 300), 'url' => $courseUrl, 'image' => $courseImage, 'inLanguage' => 'en',
     'provider' => ['@id' => 'https://laughteryogi.in/#organization'],
     'offers' => ['@type' => 'Offer', 'category' => $coursePrice > 0 ? 'Paid' : 'Free', 'price' => $coursePrice, 'priceCurrency' => 'INR', 'availability' => 'https://schema.org/InStock', 'url' => $courseUrl],
     'hasCourseInstance' => ['@type' => 'CourseInstance', 'courseMode' => 'Online', 'instructor' => ['@id' => 'https://laughteryogi.in/#founder']]],
    ['@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => 'https://laughteryogi.in/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Programs', 'item' => 'https://laughteryogi.in/course'],
        ['@type' => 'ListItem', 'position' => 3, 'name' => (string)$course['title'], 'item' => $courseUrl]]],
];
// Star rating for Google, from approved student reviews.
if ($rating['count'] > 0) {
    $seoExtra[0]['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $rating['average'], 'bestRating' => 5, 'worstRating' => 1, 'ratingCount' => $rating['count'], 'reviewCount' => $rating['count']];
    $seoExtra[0]['review'] = array_map(fn($r) => ['@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => ly_review_name((string)$r['full_name'])], 'datePublished' => date('Y-m-d', strtotime((string)$r['updated_at'])),
        'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int)$r['rating'], 'bestRating' => 5, 'worstRating' => 1], 'reviewBody' => mb_substr((string)$r['comment'], 0, 500)], array_slice($reviews, 0, 5));
}
if ($faqItems) $seoExtra[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqItems)];

ly_render('public/course-detail', [
    'pageTitle' => trim((string)$course['title']).(stripos((string)$course['title'], 'laughter yoga') === false ? ' - Laughter Yoga Course' : ' - Online Course'),
    'seoExtra' => $seoExtra,
    'ogImage' => $courseImage,
    'pageCss' => 'course-detail',
    'pageDescription' => mb_substr($pageDescription, 0, 155),
    'id' => $id,
    'course' => $course,
    'price' => (float)($course['price_inr'] ?? $course['price'] ?? 0),
    'offer' => (float)($course['preview_offer_price'] ?? 0),
    'original' => (float)($course['original_price'] ?? 0),
    'faqs' => $faqItems,
    'reviews' => $reviews,
    'rating' => $rating,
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
