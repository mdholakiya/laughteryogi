<?php
// Public landing page for a course or live class: marketing?slug=...
require_once dirname(__DIR__).'/backend/bootstrap.php';
ly_session_start();

$slug = preg_replace('/[^a-z0-9-]/', '', strtolower($_GET['slug'] ?? ''));
$m = ly_find_marketing_page_by_slug($slug);
if (!$m) { http_response_code(404); exit('Marketing page not found'); }

$isLive = $m['page_type'] === 'live';
$offerActive = ly_marketing_offer_active($m);
$normalPrice = (float)($m['base_price'] ?? 0);

$benefits = json_decode((string)($m['benefits_json'] ?? ''), true);
if (!is_array($benefits) || !$benefits) $benefits = [
    ['title' => 'Easy to follow', 'text' => 'Simple guided practices created for everyday life.', 'image' => ''],
    ['title' => 'Learn anywhere', 'text' => 'Comfortable access from your phone or computer.', 'image' => ''],
    ['title' => 'At your pace', 'text' => 'Return to the lessons and continue when convenient.', 'image' => ''],
    ['title' => 'Joyful support', 'text' => 'A warm learning experience from Laughter Yogi.', 'image' => ''],
];

$saved = $_SESSION['marketing_offers'][(int)$m['id']] ?? null;
ly_render('marketing/page', [
    'pageTitle' => $m['title'],
    'pageCss' => 'marketing',
    'm' => $m,
    'isLive' => $isLive,
    'isFreeLive' => $isLive && ($m['booking_mode'] ?? 'paid') === 'free',
    'liveReady' => !$isLive || ly_live_page_ready($m),
    'normalPrice' => $normalPrice,
    'offerActive' => $offerActive,
    'offerExpires' => is_array($saved) ? (int)($saved['expires'] ?? 0) : 0,
    'displayPrice' => $offerActive ? (float)$m['offer_price'] : $normalPrice,
    'paymentUrl' => 'payment?marketing_id='.(int)$m['id'],
    'benefits' => $benefits,
    'waLink' => $isLive && ($m['booking_mode'] ?? 'paid') === 'free' ? ly_whatsapp_group_link() : '',
    'benefitsHeading' => trim((string)($m['benefits_heading'] ?? '')) ?: 'Everything you need to begin.',
    'benefitsSubheading' => trim((string)($m['benefits_subheading'] ?? '')) ?: 'Clear guidance, flexible learning and support wherever you are.',
], 'public');
